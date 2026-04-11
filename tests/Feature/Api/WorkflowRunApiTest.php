<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowRunApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Tenant $tenant;
    private string $token;
    private Workflow $workflow;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Corp',
            'slug' => 'test-corp',
        ]);

        $this->user = User::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'John Doe',
            'email'     => 'john@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'admin',
        ]);

        $this->token = auth('api')->login($this->user);

        $this->workflow = Workflow::create([
            'tenant_id'       => $this->tenant->id,
            'created_by'      => $this->user->id,
            'name'            => 'Test Workflow',
            'trigger_type'    => 'manual',
            'current_version' => 1,
        ]);

        WorkflowVersion::create([
            'workflow_id'    => $this->workflow->id,
            'version_number' => 1,
            'definition'     => [
                'steps' => [
                    ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
                    ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
                    ['id' => 'C', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
                    ['id' => 'D', 'type' => 'delay', 'depends_on' => ['B', 'C'], 'config' => ['seconds' => 0]],
                ]
            ],
            'created_by'  => $this->user->id,
            'change_notes' => 'Initial version',
        ]);
    }

    private function authHeaders(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    // E2E Test — Full workflow run
    public function test_full_workflow_run_end_to_end(): void
    {
        // 1. Trigger workflow
        $response = $this->withHeaders($this->authHeaders())
            ->postJson("/api/workflows/{$this->workflow->id}/trigger");

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'run' => [
                    'id',
                    'workflow_id',
                    'status',
                    'output',
                    'started_at',
                    'finished_at',
                    'duration_ms',
                ],
            ]);

        $run = $response->json('run');

        // 2. Verify run status is success
        $this->assertEquals('success', $run['status']);

        // 3. Verify all 4 steps executed
        $this->assertCount(4, $run['output']);

        // 4. Verify all steps succeeded
        foreach ($run['output'] as $stepResult) {
            $this->assertEquals('success', $stepResult['status']);
        }

        // 5. Verify run is saved in database
        $this->assertDatabaseHas('workflow_runs', [
            'id'          => $run['id'],
            'workflow_id' => $this->workflow->id,
            'status'      => 'success',
        ]);
    }

    public function test_can_get_run_history(): void
    {
        // Trigger first
        $this->withHeaders($this->authHeaders())
            ->postJson("/api/workflows/{$this->workflow->id}/trigger");

        // Get history
        $response = $this->withHeaders($this->authHeaders())
            ->getJson("/api/workflows/{$this->workflow->id}/runs");

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'total']);

        $this->assertGreaterThan(0, $response->json('total'));
    }

    public function test_can_get_run_detail(): void
    {
        // Trigger first
        $triggerResponse = $this->withHeaders($this->authHeaders())
            ->postJson("/api/workflows/{$this->workflow->id}/trigger");

        $runId = $triggerResponse->json('run.id');

        // Get detail
        $response = $this->withHeaders($this->authHeaders())
            ->getJson("/api/workflows/{$this->workflow->id}/runs/{$runId}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $runId]);
    }

    public function test_viewer_cannot_trigger_workflow(): void
    {
        $viewer = User::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Viewer',
            'email'     => 'viewer@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'viewer',
        ]);

        $viewerToken = auth('api')->login($viewer);

        $response = $this->withHeaders(['Authorization' => "Bearer {$viewerToken}"])
            ->postJson("/api/workflows/{$this->workflow->id}/trigger");

        $response->assertStatus(403);
    }
}
