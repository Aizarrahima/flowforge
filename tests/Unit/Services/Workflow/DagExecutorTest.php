<?php

namespace Tests\Unit\Services\Workflow;

use App\Services\Workflow\DagExecutor;
use Tests\TestCase;

class DagExecutorTest extends TestCase
{
    private DagExecutor $executor;

    protected function setUp(): void
    {
        $this->executor = new DagExecutor();
    }

    public function test_valid_workflow_executes_successfully(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
            ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
        ];

        $result = $this->executor->execute($steps);

        $this->assertEquals('success', $result['status']);
        $this->assertCount(2, $result['results']);
    }

    public function test_invalid_workflow_returns_failed(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => ['Z'], 'config' => ['seconds' => 0]],
        ];

        $result = $this->executor->execute($steps);

        $this->assertEquals('failed', $result['status']);
        $this->assertNotEmpty($result['errors']);
    }

    public function test_unknown_step_type_returns_failed(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'unknown_type', 'depends_on' => [], 'config' => []],
        ];

        $result = $this->executor->execute($steps, ['max_retries' => 1]);

        $this->assertEquals('failed', $result['status']);
    }

    public function test_condition_step_executes_on_true_branch(): void
    {
        $steps = [
            [
                'id' => 'check',
                'type' => 'condition',
                'depends_on' => [],
                'config' => [
                    'expression' => 'true',
                    'on_true' => 'step-a',
                    'on_false' => 'step-b',
                ]
            ],
            ['id' => 'step-a', 'type' => 'delay', 'depends_on' => ['check'], 'config' => ['seconds' => 0]],
            ['id' => 'step-b', 'type' => 'delay', 'depends_on' => ['check'], 'config' => ['seconds' => 0]],
        ];

        $result = $this->executor->execute($steps, ['max_retries' => 1]);

        $this->assertEquals('success', $result['status']);

        // step-a harus jalan
        $stepAResult = collect($result['results'])->firstWhere('step_id', 'step-a');
        $this->assertEquals('success', $stepAResult['status']);

        // step-b harus di-skip
        $stepBResult = collect($result['results'])->firstWhere('step_id', 'step-b');
        $this->assertNull($stepBResult);
    }
}
