<?php

namespace App\Support;

final class ConditionMatcher
{
    public function matches(array $context, array $conditions): bool
    {
        foreach ($conditions as $path => $expected) {
            $actual = data_get($context, $path);
            if (is_array($expected) && array_key_exists('gte', $expected)) {
                if ($actual === null || !is_numeric($actual) || $actual < $expected['gte']) {
                    return false;
                }
            } elseif (!in_array($actual, is_array($expected) ? $expected : [$expected], true)) {
                return false;
            }
        }
        return true;
    }
}
