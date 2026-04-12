<?php

namespace App\Services\Workflow;

class DagValidator
{
    private array $validTypes = ['http', 'script', 'delay', 'condition'];

    public function validate(array $steps): array
    {
        $errors = [];
        $ids = array_column($steps, 'id');

        // Cek duplikat ID
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = 'Duplicate step IDs found.';
        }

        // Cek step type valid
        foreach ($steps as $step) {
            if (!in_array($step['type'] ?? '', $this->validTypes)) {
                $errors[] = "Step '{$step['id']}' has invalid type '{$step['type']}'. Valid types: " . implode(', ', $this->validTypes);
            }
        }

        // Cek dependency valid
        foreach ($steps as $step) {
            foreach ($step['depends_on'] ?? [] as $dep) {
                if (!in_array($dep, $ids)) {
                    $errors[] = "Step '{$step['id']}' depends on unknown step '{$dep}'.";
                }
            }
        }

        // Validasi khusus conditional step
        foreach ($steps as $step) {
            if (($step['type'] ?? '') === 'condition') {
                $errors = array_merge($errors, $this->validateConditionStep($step, $ids));
            }
        }

        // Cek circular dependency
        if (empty($errors) && $this->hasCycle($steps)) {
            $errors[] = 'Circular dependency detected in workflow.';
        }

        return $errors;
    }

    private function validateConditionStep(array $step, array $allIds): array
    {
        $errors = [];

        if (empty($step['config']['expression'])) {
            $errors[] = "Condition step '{$step['id']}' must have a 'expression' in config.";
        }

        if (empty($step['config']['on_true'])) {
            $errors[] = "Condition step '{$step['id']}' must have 'on_true' in config.";
        } elseif (!in_array($step['config']['on_true'], $allIds)) {
            $errors[] = "Condition step '{$step['id']}' on_true references unknown step '{$step['config']['on_true']}'.";
        }

        if (empty($step['config']['on_false'])) {
            $errors[] = "Condition step '{$step['id']}' must have 'on_false' in config.";
        } elseif (!in_array($step['config']['on_false'], $allIds)) {
            $errors[] = "Condition step '{$step['id']}' on_false references unknown step '{$step['config']['on_false']}'.";
        }

        return $errors;
    }

    private function hasCycle(array $steps): bool
    {
        $visited = [];
        $recursionStack = [];
        $graph = [];

        foreach ($steps as $step) {
            $graph[$step['id']] = $step['depends_on'] ?? [];
        }

        foreach (array_keys($graph) as $node) {
            if ($this->dfs($node, $graph, $visited, $recursionStack)) {
                return true;
            }
        }

        return false;
    }

    private function dfs(string $node, array $graph, array &$visited, array &$recursionStack): bool
    {
        if (in_array($node, $recursionStack)) return true;
        if (in_array($node, $visited)) return false;

        $visited[] = $node;
        $recursionStack[] = $node;

        foreach ($graph[$node] as $neighbor) {
            if ($this->dfs($neighbor, $graph, $visited, $recursionStack)) {
                return true;
            }
        }

        $recursionStack = array_diff($recursionStack, [$node]);
        return false;
    }
}
