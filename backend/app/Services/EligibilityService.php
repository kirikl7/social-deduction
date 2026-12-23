<?php

namespace App\Services;

use App\Models\DeductionRule;
use App\Support\ConditionMatcher;

class EligibilityService
{
    public function __construct(private ConditionMatcher $matcher)
    {
    }
    public function check(array $profile, array $expense, ?DeductionRule $rule): array
    {
        if ($profile['resident'] === 'no') {
            return $this->result('ineligible', ['Для социального вычета необходимо налоговое резидентство РФ.']);
        }
        if ($profile['resident'] !== 'yes') {
            return $this->result('insufficient_data', ['Уточните налоговое резидентство за выбранный период.']);
        }
        if (($expense['params']['special_case'] ?? false) === true) {
            return $this->result('needs_review', ['Особые обстоятельства требуют проверки документов и редакции закона.']);
        }
        if (!$rule) {
            return $this->result('ineligible', ['Для этого получателя и периода в поддерживаемых правилах вычет не предусмотрен. Если есть исключение, отметьте особые обстоятельства.']);
        }
        if (!$rule->limitGroup->active || !$rule->source->active) {
            return $this->result('needs_review', ['Группа лимита или нормативный источник отключены. Необходимо проверить справочник правил.']);
        }
        $missing = [];
        $failed = [];
        foreach ($rule->conditions as $condition) {
            if (!$this->matcher->matches($expense, $condition['when'] ?? [])) {
                continue;
            }
            $actual = data_get($expense, $condition['path']);
            if ($actual === null || $actual === '') {
                $missing[] = $condition['message'];
                continue;
            }
            $expected = $condition['value'];
            $ok = match ($condition['operator']) {
                'eq' => $actual === $expected,
                'in' => in_array($actual, $expected, true),
                'lt' => is_numeric($actual) && $actual < $expected,
                'gte' => is_numeric($actual) && $actual >= $expected,
                default => false,
            };
            if (!$ok) {
                $failed[] = $condition['message'];
            }
        }
        if ($failed) {
            return $this->result('ineligible', $failed);
        }
        if ($missing) {
            return $this->result('insufficient_data', array_merge(['Не хватает ответов для проверки:'], $missing));
        }
        if ($rule->review_message) {
            return $this->result('needs_review', [$rule->review_message]);
        }
        return $this->result('eligible', ['По указанным сведениям расход предварительно соответствует условиям.']);
    }
    private function result(string $status, array $reasons): array
    {
        return compact('status', 'reasons');
    }
}
