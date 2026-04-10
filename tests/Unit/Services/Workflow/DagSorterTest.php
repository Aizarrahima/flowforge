<?php

namespace Tests\Unit\Services\Workflow;

use App\Services\Workflow\DagSorter;
use PHPUnit\Framework\TestCase;

class DagSorterTest extends TestCase
{
    private DagSorter $sorter;

    protected function setUp(): void
    {
        $this->sorter = new DagSorter();
    }

    public function test_sort_returns_correct_order(): void
    {
        $steps = [
            ['id' => 'A', 'depends_on' => []],
            ['id' => 'B', 'depends_on' => ['A']],
            ['id' => 'C', 'depends_on' => ['B']],
        ];

        $order = $this->sorter->sort($steps);

        // A harus sebelum B, B harus sebelum C
        $this->assertLessThan(array_search('B', $order), array_search('A', $order));
        $this->assertLessThan(array_search('C', $order), array_search('B', $order));
    }

    public function test_parallel_groups_are_correct(): void
    {
        $steps = [
            ['id' => 'A', 'depends_on' => []],
            ['id' => 'B', 'depends_on' => ['A']],
            ['id' => 'C', 'depends_on' => ['A']],
            ['id' => 'D', 'depends_on' => ['B', 'C']],
        ];

        $groups = $this->sorter->getParallelGroups($steps);

        // Group 1: hanya A
        $this->assertEquals(['A'], $groups[0]);

        // Group 2: B dan C bisa paralel
        $this->assertContains('B', $groups[1]);
        $this->assertContains('C', $groups[1]);

        // Group 3: hanya D
        $this->assertEquals(['D'], $groups[2]);
    }
}