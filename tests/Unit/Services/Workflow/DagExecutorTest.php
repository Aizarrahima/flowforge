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
            ['id' => 'A', 'depends_on' => ['Z']], // Z tidak ada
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
}