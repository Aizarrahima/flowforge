<?php

namespace Tests\Unit\Services\Workflow;

use App\Services\Workflow\DagValidator;
use PHPUnit\Framework\TestCase;

class DagValidatorTest extends TestCase
{
    private DagValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new DagValidator();
    }

    public function test_valid_dag_returns_no_errors(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
            ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
            ['id' => 'C', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
            ['id' => 'D', 'type' => 'delay', 'depends_on' => ['B', 'C'], 'config' => ['seconds' => 0]],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertEmpty($errors);
    }

    public function test_duplicate_ids_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
            ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertContains('Duplicate step IDs found.', $errors);
    }

    public function test_unknown_dependency_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => ['Z'], 'config' => ['seconds' => 0]],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertNotEmpty($errors);
    }

    public function test_circular_dependency_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'type' => 'delay', 'depends_on' => ['C'], 'config' => ['seconds' => 0]],
            ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
            ['id' => 'C', 'type' => 'delay', 'depends_on' => ['B'], 'config' => ['seconds' => 0]],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertContains('Circular dependency detected in workflow.', $errors);
    }

    public function test_condition_step_without_on_true_returns_error(): void
    {
        $steps = [
            [
                'id' => 'A',
                'type' => 'condition',
                'depends_on' => [],
                'config' => [
                    'expression' => 'true',
                    'on_false' => 'B',
                ]
            ],
            ['id' => 'B', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertNotEmpty($errors);
    }

    public function test_valid_condition_step_passes_validation(): void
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

        $errors = $this->validator->validate($steps);
        $this->assertEmpty($errors);
    }
}
