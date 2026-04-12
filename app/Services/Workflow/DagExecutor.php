<?php

namespace App\Services\Workflow;

class DagExecutor
{
    private DagValidator $validator;
    private DagSorter $sorter;

    public function __construct()
    {
        $this->validator = new DagValidator();
        $this->sorter = new DagSorter();
    }

    public function execute(array $steps, array $options = []): array
    {
        $maxRetries = $options['max_retries'] ?? 3;
        $timeout = $options['timeout'] ?? 300;

        // 1. Validasi
        $errors = $this->validator->validate($steps);
        if (!empty($errors)) {
            return [
                'status' => 'failed',
                'errors' => $errors,
                'results' => [],
            ];
        }

        // 2. Ambil urutan paralel
        $groups = $this->sorter->getParallelGroups($steps);
        $stepMap = array_column($steps, null, 'id');

        $results = [];
        $startTime = time();
        $skippedSteps = []; // track step yang di-skip karena kondisi

        // 3. Eksekusi per group
        foreach ($groups as $group) {
            // Cek global timeout
            if ((time() - $startTime) >= $timeout) {
                return [
                    'status' => 'timeout',
                    'errors' => ['Workflow exceeded maximum execution time.'],
                    'results' => $results,
                ];
            }

            // Filter skip steps yang di-skip
            $groupToRun = array_filter($group, fn($stepId) => !in_array($stepId, $skippedSteps));

            if (empty($groupToRun)) continue;

            $groupResults = $this->executeGroup($groupToRun, $stepMap, $maxRetries, $skippedSteps);
            $results = array_merge($results, $groupResults);

            // Kalau ada yang gagal, stop
            foreach ($groupResults as $stepResult) {
                if ($stepResult['status'] === 'failed') {
                    return [
                        'status' => 'failed',
                        'errors' => ["Step '{$stepResult['step_id']}' failed after {$maxRetries} retries."],
                        'results' => $results,
                    ];
                }
            }
        }

        return [
            'status' => 'success',
            'errors' => [],
            'results' => $results,
        ];
    }

    private function executeGroup(array $group, array $stepMap, int $maxRetries, array &$skippedSteps): array
    {
        $results = [];

        foreach ($group as $stepId) {
            $step = $stepMap[$stepId];
            $result = $this->executeStep($step, $maxRetries);
            $results[] = $result;

            // conditional step dan sukses, tentukan step mana yang di-skip
            if ($step['type'] === 'condition' && $result['status'] === 'success') {
                $conditionResult = $result['output']['result'] ?? false;

                if ($conditionResult) {
                    // on_true jalan, on_false di-skip
                    $skippedSteps[] = $step['config']['on_false'];
                } else {
                    // on_false jalan, on_true di-skip
                    $skippedSteps[] = $step['config']['on_true'];
                }
            }
        }

        return $results;
    }

    private function executeStep(array $step, int $maxRetries): array
    {
        $attempt = 0;
        $lastError = null;

        while ($attempt < $maxRetries) {
            try {
                $attempt++;
                $output = $this->runStep($step);

                return [
                    'step_id'  => $step['id'],
                    'status'   => 'success',
                    'attempts' => $attempt,
                    'output'   => $output,
                    'error'    => null,
                ];
            } catch (\Exception $e) {
                $lastError = $e->getMessage();

                if ($attempt < $maxRetries) {
                    $waitSeconds = pow(2, $attempt);
                    sleep($waitSeconds);
                }
            }
        }

        return [
            'step_id'  => $step['id'],
            'status'   => 'failed',
            'attempts' => $attempt,
            'output'   => null,
            'error'    => $lastError,
        ];
    }

    private function runStep(array $step): mixed
    {
        return match ($step['type']) {
            'http'      => $this->runHttpStep($step),
            'script'    => $this->runScriptStep($step),
            'delay'     => $this->runDelayStep($step),
            'condition' => $this->runConditionStep($step),
            default     => throw new \Exception("Unknown step type: {$step['type']}"),
        };
    }

    private function runHttpStep(array $step): array
    {
        return ['message' => "HTTP step executed: {$step['config']['method']} {$step['config']['url']}"];
    }

    private function runScriptStep(array $step): array
    {
        return ['message' => "Script step executed: {$step['config']['command']}"];
    }

    private function runDelayStep(array $step): array
    {
        $seconds = $step['config']['seconds'] ?? 1;
        sleep($seconds);
        return ['message' => "Delayed {$seconds} seconds"];
    }

    private function runConditionStep(array $step): array
    {
        $expression = $step['config']['expression'] ?? 'false';

        // Evaluasi expression
        $result = $this->evaluateExpression($expression);

        return [
            'message'    => "Condition evaluated: {$expression}",
            'result'     => $result,
            'branch'     => $result ? $step['config']['on_true'] : $step['config']['on_false'],
        ];
    }

    private function evaluateExpression(string $expression): bool
    {
        // Whitelist operator yang dibolehkan
        $allowed = [
            'true',
            'false',
            '==',
            '!=',
            '>',
            '<',
            '>=',
            '<=',
            '&&',
            '||',
            '!',
            'and',
            'or',
            'not',
        ];

        // Simple evaluator — support expression dasar
        $expression = strtolower(trim($expression));

        // Direct boolean
        if ($expression === 'true') return true;
        if ($expression === 'false') return false;

        // Simple comparisons: "value operator value"
        if (preg_match('/^(\w+)\s*(==|!=|>|<|>=|<=)\s*(\w+)$/', $expression, $matches)) {
            $left = $matches[1];
            $op = $matches[2];
            $right = $matches[3];

            return match ($op) {
                '=='  => $left == $right,
                '!='  => $left != $right,
                '>'   => $left > $right,
                '<'   => $left < $right,
                '>='  => $left >= $right,
                '<='  => $left <= $right,
                default => false,
            };
        }

        // Default false kalau expression tidak dikenali
        return false;
    }
}
