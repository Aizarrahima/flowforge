<?php

namespace App\Services\Workflow;

use Illuminate\Support\Facades\Log;

class DagExecutor
{
    private DagValidator $validator;
    private DagSorter $sorter;

    public function __construct()
    {
        $this->validator = new DagValidator();
        $this->sorter = new DagSorter();
    }

    /**
     * Entry point utama untuk eksekusi workflow
     */
    public function execute(array $steps, array $options = []): array
    {
        $maxRetries = $options['max_retries'] ?? 3;
        $timeout = $options['timeout'] ?? 300; // detik

        // 1. Validasi dulu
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

            // Jalankan semua step dalam group ini
            $groupResults = $this->executeGroup($group, $stepMap, $maxRetries);
            $results = array_merge($results, $groupResults);

            // Kalau ada yang gagal, stop eksekusi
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

    /**
     * Eksekusi satu group (step-step yang bisa paralel)
     * Di PHP sync, implement loop
     */
    private function executeGroup(array $group, array $stepMap, int $maxRetries): array
    {
        $results = [];

        foreach ($group as $stepId) {
            $step = $stepMap[$stepId];
            $results[] = $this->executeStep($step, $maxRetries);
        }

        return $results;
    }

    /**
     * Eksekusi satu step dengan retry logic
     */
    private function executeStep(array $step, int $maxRetries): array
    {
        $attempt = 0;
        $lastError = null;

        while ($attempt < $maxRetries) {
            try {
                $attempt++;
                Log::info("Executing step '{$step['id']}', attempt {$attempt}");

                $output = $this->runStep($step);

                return [
                    'step_id' => $step['id'],
                    'status' => 'success',
                    'attempts' => $attempt,
                    'output' => $output,
                    'error' => null,
                ];
            } catch (\Exception $e) {
                $lastError = $e->getMessage();
                Log::warning("Step '{$step['id']}' failed on attempt {$attempt}: {$lastError}");

                // Exponential backoff: tunggu sebelum retry
                if ($attempt < $maxRetries) {
                    $waitSeconds = pow(2, $attempt); // 2, 4, 8 detik
                    Log::info("Retrying step '{$step['id']}' in {$waitSeconds}s...");
                    sleep($waitSeconds);
                }
            }
        }

        return [
            'step_id' => $step['id'],
            'status' => 'failed',
            'attempts' => $attempt,
            'output' => null,
            'error' => $lastError,
        ];
    }

    /**
     * Jalankan step berdasarkan tipenya
     */
    private function runStep(array $step): mixed
    {
        return match($step['type']) {
            'http'   => $this->runHttpStep($step),
            'script' => $this->runScriptStep($step),
            'delay'  => $this->runDelayStep($step),
            default  => throw new \Exception("Unknown step type: {$step['type']}"),
        };
    }

    private function runHttpStep(array $step): array
    {
        // Placeholder — implement dengan Guzzle/Http facade
        Log::info("HTTP step '{$step['id']}': {$step['config']['method']} {$step['config']['url']}");
        return ['message' => 'HTTP step executed'];
    }

    private function runScriptStep(array $step): array
    {
        // Placeholder — implement eksekusi script
        Log::info("Script step '{$step['id']}': {$step['config']['command']}");
        return ['message' => 'Script step executed'];
    }

    private function runDelayStep(array $step): array
    {
        $seconds = $step['config']['seconds'] ?? 1;
        Log::info("Delay step '{$step['id']}': waiting {$seconds}s");
        sleep($seconds);
        return ['message' => "Delayed {$seconds} seconds"];
    }
}