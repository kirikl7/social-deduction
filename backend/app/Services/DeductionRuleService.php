<?php

namespace App\Services;

use App\Models\{DeductionRule, TaxPeriod};
use Illuminate\Support\Collection;

class DeductionRuleService
{
    public function forYear(int $year): Collection
    {
        return DeductionRule::with(['type', 'limitGroup.source', 'source'])->where('active', true)
            ->where('start_year', '<=', $year)->where('end_year', '>=', $year)
            ->whereHas('type', fn ($q) => $q->where('active', true))->get();
    }
    public function select(Collection $rules, array $expense): Collection
    {
        return $rules->filter(fn ($r) => $r->type->code === $expense['type'] && in_array($expense['recipient'], $r->recipients, true))->values();
    }
    public function period(int $year): TaxPeriod
    {
        return TaxPeriod::with('brackets')->where('year', $year)->where('active', true)->firstOrFail();
    }
}
