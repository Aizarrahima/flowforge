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
            ['id' => 'A', 'depends_on' => []],
            ['id' => 'B', 'depends_on' => ['A']],
            ['id' => 'C', 'depends_on' => ['A']],
            ['id' => 'D', 'depends_on' => ['B', 'C']],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertEmpty($errors);
    }

    public function test_duplicate_ids_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'depends_on' => []],
            ['id' => 'A', 'depends_on' => []],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertContains('Duplicate step IDs found.', $errors);
    }

    public function test_unknown_dependency_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'depends_on' => ['Z']], // Z tidak ada
        ];

        $errors = $this->validator->validate($steps);
        $this->assertNotEmpty($errors);
    }

    public function test_circular_dependency_returns_error(): void
    {
        $steps = [
            ['id' => 'A', 'depends_on' => ['C']], // A → C → B → A = circular!
            ['id' => 'B', 'depends_on' => ['A']],
            ['id' => 'C', 'depends_on' => ['B']],
        ];

        $errors = $this->validator->validate($steps);
        $this->assertContains('Circular dependency detected in workflow.', $errors);
    }
}