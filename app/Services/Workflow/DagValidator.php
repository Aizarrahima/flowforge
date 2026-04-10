<?php

namespace App\Services\Workflow;

class DagValidator
{
    /**
     * Validate the DAG structure.
     * Returns array of error messages, empty if valid.
     */
    public function validate(array $steps): array
    {
        $errors = [];
        $ids = array_column($steps, 'id');

        // Cek duplikat ID
        if (count($ids) !== count(array_unique($ids))) {
            $errors[] = 'Duplicate step IDs found.';
        }

        // Cek dependency valid
        foreach ($steps as $step) {
            foreach ($step['depends_on'] ?? [] as $dep) {
                if (!in_array($dep, $ids)) {
                    $errors[] = "Step '{$step['id']}' depends on unknown step '{$dep}'.";
                }
            }
        }

        // Cek circular dependency (cycle detection)
        if (empty($errors) && $this->hasCycle($steps)) {
            $errors[] = 'Circular dependency detected in workflow.';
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