<?php

namespace App\Services;

use App\Models\{DeductionType, LegalSource};
use App\Support\Money;
use Illuminate\Validation\ValidationException;

class TaxDeductionCalculator
{
    public function __construct(
        private DeductionRuleService $rules,
        private EligibilityService $eligibility,
        private ProgressiveTaxService $tax,
        private DocumentRecommendationService $documents
    ) {
    }
    public function calculate(array $input): array
    {
        $year = (int) $input['year'];
        $profile = $input['profile'];
        $period = $this->rules->period($year);
        $rules = $this->rules->forYear($year);
        $types = DeductionType::where('active', true)->get()->keyBy('code');
        $total = 0;
        $accepted = 0;
        $buckets = [];
        $items = [];
        $applied = [];
        $sourceIds = [$period->legal_source_id];
        $warnings = [];
        foreach ($input['expenses'] as $index => $expense) {
            $amount = Money::cents($expense['amount']);
            $total += $amount;
            $candidates = $this->rules->select($rules, $expense);
            if ($candidates->count() > 1) {
                throw ValidationException::withMessages(['rules' => 'Для расхода найдено несколько правил. Администратору нужно устранить пересечение.']);
            }
            $rule = $candidates->first();
            $eligibility = $this->eligibility->check($profile, $expense, $rule);
            $take = 0;
            $limit = null;
            $bucketKey = null;
            if (!$rule && !$rules->contains(fn ($r) => $r->type->code === $expense['type']) && $profile['resident'] === 'yes') {
                $eligibility = ['status' => 'needs_review', 'reasons' => ['В справочнике нет активного правила для категории и года. Требуется проверка администратором.']];
            }
            if ($rule) {
                $applied[$rule->id] = $rule->toArray();
                $sourceIds[] = $rule->legal_source_id;
                $sourceIds[] = $rule->limitGroup->legal_source_id;
            }
            if ($eligibility['status'] === 'eligible') {
                $group = $rule->limitGroup;
                $bucketKey = $group->id;
                if ($group->method === 'per_recipient') {
                    $bucketKey .= ':'.mb_strtolower(trim($expense['recipient_key']));
                }
                $limit = match ($group->method) {
                    'shared' => Money::cents($group->amount),
                    'per_recipient' => max(0, Money::cents($group->amount) - Money::cents($expense['params']['other_parent_amount'])),
                    'income_share' => isset($profile['charity_income']) || isset($profile['income'])
                        ? intdiv(Money::cents($profile['charity_income'] ?? $profile['income']) * $group->percentage_bps, 10000) : null,
                    'unlimited' => null,
                    default => throw ValidationException::withMessages(['rules' => 'Неизвестный способ применения лимита.']),
                };
                if ($group->method === 'income_share' && $limit === null) {
                    $eligibility = ['status' => 'insufficient_data', 'reasons' => ['Для предела благотворительности укажите годовой облагаемый доход.']];
                } else {
                    $buckets[$bucketKey] ??= ['name' => $group->name, 'method' => $group->method, 'recipient_key' => $group->method === 'per_recipient' ? $expense['recipient_key'] : null, 'limit' => $limit, 'used' => 0];
                    $take = $limit === null ? $amount : min($amount, max(0, $limit - $buckets[$bucketKey]['used']));
                    $buckets[$bucketKey]['used'] += $take;
                    if ($take < $amount) {
                        $eligibility['reasons'][] = 'Часть расхода сверх доступного лимита: '.Money::display($amount - $take).'.';
                    }
                }
            }
            if (($expense['params']['regional_increase'] ?? false) === true) {
                $warnings[] = 'Благотворительность рассчитана по федеральному пределу. Возможное региональное увеличение требует отдельной проверки.';
            }
            $accepted += $take;
            $items[] = array_merge($expense, $eligibility, ['number' => $index + 1, 'type_id' => $types[$expense['type']]->id,
                'type_name' => $types[$expense['type']]->name, 'amount' => Money::decimal($amount), 'accepted' => Money::decimal($take),
                'answers' => $this->answers($expense, $types[$expense['type']]->form_schema), 'rule_id' => $rule?->id, 'limit' => $limit === null ? null : Money::decimal($limit)]);
        }
        $financial = $this->financialResult($profile, $accepted, $period->brackets->toArray());
        $statuses = array_column($items, 'status');
        $status = in_array('insufficient_data', $statuses, true) ? 'insufficient_data' : (in_array('needs_review', $statuses, true) ? 'needs_review' : (in_array('eligible', $statuses, true) ? 'eligible' : 'ineligible'));
        if ($status !== 'ineligible' && $financial['refund'] === null) {
            $status = $profile['income_scope'] === 'ordinary' ? 'insufficient_data' : 'needs_review';
        }
        if (in_array('ineligible', $statuses, true) && in_array('eligible', $statuses, true)) {
            $warnings[] = 'Часть расходов не соответствует условиям и исключена из суммы.';
        }
        if (in_array('insufficient_data', $statuses, true) || in_array('needs_review', $statuses, true)) {
            $warnings[] = 'Неуточнённые расходы в сумму не включены. Результат может измениться после проверки.';
        }
        if ($warnings && $status === 'eligible' && collect($input['expenses'])->contains(fn ($e) => ($e['params']['regional_increase'] ?? false))) {
            $status = 'needs_review';
        }
        if ($profile['resident'] === 'yes' && isset($profile['income']) && Money::cents($profile['income']) === 0) {
            $status = 'ineligible';
            $warnings[] = 'Нет основной облагаемой базы за этот период: возврат по введённым данным невозможен.';
        }
        $documents = $this->documents->recommend($year, $items);
        $sourceIds = array_merge($sourceIds, array_column($documents, 'legal_source_id'));
        $sources = LegalSource::whereIn('id', array_unique($sourceIds))->get()->toArray();
        $limits = array_map(fn ($b) => array_merge($b, ['limit' => $b['limit'] === null ? null : Money::decimal($b['limit']), 'used' => Money::decimal($b['used'])]), array_values($buckets));
        return array_merge(['schema_version' => 1, 'generated_at' => now()->toIso8601String(), 'year' => $year, 'profile' => $profile,
            'expenses' => $items, 'total_expenses' => Money::decimal($total), 'accepted_expenses' => Money::decimal($accepted), 'status' => $status,
            'limits' => $limits, 'rules' => array_values($applied), 'tax_brackets' => $period->brackets->toArray(),
            'documents' => $documents, 'actions' => $this->documents->actions($year), 'sources' => $sources,
            'warnings' => array_values(array_unique($warnings)), 'disclaimer' => 'Предварительный информационный расчёт по введённым сведениям. Право и размер вычета подтверждает ФНС России.'], $financial);
    }
    private function answers(array $expense, array $schema): array
    {
        $answers = [];
        $matcher = new \App\Support\ConditionMatcher();
        foreach ($schema['questions'] as $question) {
            if (!$matcher->matches($expense, $question['when'] ?? [])) {
                continue;
            }
            $value = $expense['params'][$question['key']] ?? null;
            $text = $value === null ? 'Не указано' : (is_bool($value) ? ($value ? 'Да' : 'Нет') : ($question['options'][$value] ?? (string) $value));
            $answers[] = ['label' => $question['label'], 'value' => $text];
        }
        if (isset($expense['params']['other_parent_amount'])) {
            $answers[] = ['label' => 'Сумма расходов, заявляемая другим родителем', 'value' => Money::display(Money::cents($expense['params']['other_parent_amount']))];
        }
        return $answers;
    }
    private function financialResult(array $profile, int $accepted, array $brackets): array
    {
        $result = ['deduction' => null, 'additional_deduction' => null, 'refund' => null, 'tax_before' => null, 'tax_after' => null, 'explanation' => []];
        if (!isset($profile['income'])) {
            $result['explanation'][] = 'Сумма расходов в пределах лимитов рассчитана. Для оценки возврата нужен годовой доход основной базы.';
            return $result;
        }
        $income = Money::cents($profile['income']);
        $other = Money::cents($profile['other_deductions'] ?? '0');
        $base = max(0, $income - $other);
        $deduction = min($base, $accepted);
        $used = Money::cents($profile['social_used'] ?? '0');
        if ($used > $deduction) {
            throw ValidationException::withMessages(['profile.social_used' => 'Ранее использованный социальный вычет превышает подтверждённую расчётом сумму. Добавьте все расходы за год и уточните ответы.']);
        }
        $result['deduction'] = Money::decimal($deduction);
        $result['additional_deduction'] = Money::decimal($deduction - $used);
        $result['explanation'][] = 'В пределах лимитов учтено '.Money::display($accepted).'. Доступная основная база после иных вычетов: '.Money::display($base).'.';
        if ($deduction < $accepted) {
            $result['explanation'][] = 'Вычет ограничен доходом. Неиспользованный остаток не переносится на другой год.';
        }
        if ($profile['income_scope'] !== 'ordinary') {
            $result['explanation'][] = 'Для специальных налоговых баз или неопределённого состава доходов требуется отдельная проверка. Оценка возврата не выводится.';
            return $result;
        }
        $before = $this->tax->tax($base - $used, $brackets);
        $after = $this->tax->tax($base - $deduction, $brackets);
        $result['tax_before'] = Money::decimal($before);
        $result['tax_after'] = Money::decimal($after);
        $result['explanation'][] = 'НДФЛ по шкале периода до дополнительного вычета: '.Money::display($before).', после: '.Money::display($after).'.';
        if (!isset($profile['tax_paid'])) {
            $result['explanation'][] = 'Укажите уплаченный НДФЛ: без него нельзя оценить доступный возврат.';
            return $result;
        }
        $available = max(0, Money::cents($profile['tax_paid']) - Money::cents($profile['tax_refunded'] ?? '0'));
        $refund = min(max(0, $before - $after), max(0, $available - $after));
        if ($available < $after) {
            $result['explanation'][] = 'Указанный уплаченный налог меньше НДФЛ после вычета. По этим данным возврата нет; уточните сведения о доходах и удержании.';
        }
        $result['refund'] = Money::decimal($refund);
        $result['explanation'][] = 'Разница налога ограничена доступным уплаченным НДФЛ после других возвратов: '.Money::display($available).'. Дополнительный возврат: '.Money::display($refund).'.';
        return $result;
    }
}
