<?php

namespace App\Services\Automation;

class ConditionEvaluator
{
    public function evaluate(array $groups, array $context): bool
    {
        if (empty($groups)) return true;
        // top-level AND groups; OR inside group. No eval().
        foreach ($groups as $group) {
            if ($this->evaluateGroup($group, $context) === false) return false;
        }
        return true;
    }

    public function evaluateNode(array $node, array $context): bool
    {
        return $this->evaluateGroup($node, $context);
    }

    protected function evaluateGroup(array $group, array $context): bool
    {
        $logic = strtolower($group['group'] ?? $group['logic'] ?? 'and');
        $conditions = $group['conditions'] ?? [$group];
        if (empty($conditions)) return true;

        if ($logic === 'or') {
            foreach ($conditions as $condition) if ($this->evaluateOne($condition, $context)) return true;
            return false;
        }
        foreach ($conditions as $condition) if (! $this->evaluateOne($condition, $context)) return false;
        return true;
    }

    protected function evaluateOne(array $condition, array $context): bool
    {
        $field = $condition['field'] ?? '';
        $operator = $condition['operator'] ?? 'equals';
        $actual = data_get($context, $field);
        $expected = $condition['value'] ?? null;

        return match ($operator) {
            'equals' => $this->looseEquals($actual, $expected),
            'not_equals' => ! $this->looseEquals($actual, $expected),
            'gt' => (float) $actual > (float) $expected,
            'gte' => (float) $actual >= (float) $expected,
            'lt' => (float) $actual < (float) $expected,
            'lte' => (float) $actual <= (float) $expected,
            'contains' => is_string($actual) ? str_contains($actual, (string) $expected) : (is_array($actual) && in_array($expected, $actual)),
            'not_contains' => ! (is_string($actual) ? str_contains($actual, (string) $expected) : (is_array($actual) && in_array($expected, $actual))),
            'in' => in_array($actual, (array) $expected, false),
            'not_in' => ! in_array($actual, (array) $expected, false),
            'exists' => ! is_null($actual),
            'days_before' => $this->dateCompare($actual, $expected, 'days_before'),
            'days_after' => $this->dateCompare($actual, $expected, 'days_after'),
            default => false,
        };
    }

    protected function looseEquals(mixed $a, mixed $b): bool
    {
        if (is_bool($b)) return filter_var($a, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) === $b;
        return (string) $a === (string) $b;
    }

    protected function dateCompare(mixed $actual, mixed $expected, string $mode): bool
    {
        try {
            $date = \Carbon\Carbon::parse($actual);
            $days = (int) $expected;
            return $mode === 'days_before' ? $date->isSameDay(now()->addDays($days)) : $date->isSameDay(now()->subDays($days));
        } catch (\Throwable) { return false; }
    }
}
