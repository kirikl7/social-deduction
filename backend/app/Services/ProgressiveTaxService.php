<?php

namespace App\Services;

use App\Support\Money;
use LogicException;

class ProgressiveTaxService
{
    public function tax(int $base, iterable $brackets): int
    {
        $numerator = 0;
        $next = 0;
        $hasLast = false;
        foreach ($brackets as $b) {
            $lower = Money::cents($b['lower_bound']);
            $upper = $b['upper_bound'] === null ? null : Money::cents($b['upper_bound']);
            if ($hasLast || $lower !== $next || ($upper !== null && $upper <= $lower)) {
                throw new LogicException('Некорректная налоговая шкала.');
            }
            $portion = max(0, min($base, $upper ?? $base) - $lower);
            $numerator += $portion * $b['rate_bps'];
            $next = $upper;
            $hasLast = $upper === null;
        }
        if (!$hasLast) {
            throw new LogicException('Налоговая шкала не охватывает все доходы.');
        }
        // Копейки × базисные пункты / 1 000 000 = рубли. Округление НДФЛ один раз.
        return intdiv($numerator + 500000, 1000000) * 100;
    }
}
