<?php

namespace App\Services;

use App\Models\{TaxCase, TaxPeriod, User};
use Illuminate\Support\Facades\DB;

class CaseService
{
    public function __construct(private TaxDeductionCalculator $calculator)
    {
    }
    public function create(User $user, array $input): TaxCase
    {
        return DB::transaction(function () use ($user, $input): TaxCase {
            $result = $this->calculator->calculate($input);
            $case = TaxCase::create(['user_id' => $user->id, 'tax_period_id' => TaxPeriod::where('year', $input['year'])->value('id'),
                'year' => $input['year'], 'title' => $input['title'] ?? 'Расчёт за '.$input['year'].' год', 'profile' => $input['profile']]);
            foreach ($result['expenses'] as $expense) {
                $case->expenses()->create(['deduction_type_id' => $expense['type_id'], 'amount' => $expense['amount'],
                    'expense_date' => $expense['expense_date'] ?? null, 'recipient' => $expense['recipient'], 'recipient_key' => $expense['recipient_key'] ?? null, 'params' => $expense['params']]);
            }
            $case->result()->create(['snapshot' => $result]);
            foreach ($result['documents'] as $document) {
                $case->checklist()->create(['required_document_id' => $document['id'], 'snapshot' => $document, 'completed' => in_array($document['id'], $input['prepared_document_ids'] ?? [], true)]);
            }
            return $case->load(['result', 'checklist']);
        });
    }
    public function snapshot(TaxCase $case): array
    {
        $result = $case->result->snapshot;
        $result['documents'] = $case->checklist->map(fn ($item) => array_merge($item->snapshot, ['checklist_id' => $item->id, 'completed' => $item->completed]))->all();
        return $result;
    }
}
