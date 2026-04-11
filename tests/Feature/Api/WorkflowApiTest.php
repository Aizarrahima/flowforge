<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Tenant $tenant;
    private string $token;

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
    }

    private function authHeaders(): array
    {
        return ['Authorization' => "Bearer {$this->token}"];
    }

    private function validDefinition(): array
    {
        return [
            'steps' => [
                ['id' => 'A', 'type' => 'delay', 'depends_on' => [], 'config' => ['seconds' => 0]],
                ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
            ]
        ];
    }

    public function test_admin_can_create_workflow(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/workflows', [
                'name'         => 'Test Workflow',
                'description'  => 'A test workflow',
                'trigger_type' => 'manual',
                'definition'   => $this->validDefinition(),
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'workflow' => ['id', 'name', 'tenant_id', 'current_version', 'versions'],
            ]);

        $this->assertDatabaseHas('workflows', ['name' => 'Test Workflow']);
    }

    public function test_workflow_creation_validates_dag(): void
    {
        $response = $this->withHeaders($this->authHeaders())
            ->postJson('/api/workflows', [
                'name'         => 'Bad Workflow',
                'trigger_type' => 'manual',
                'definition'   => [
                    'steps' => [
                        ['id' => 'A', 'type' => 'delay', 'depends_on' => ['B'], 'config' => ['seconds' => 0]],
                        ['id' => 'B', 'type' => 'delay', 'depends_on' => ['A'], 'config' => ['seconds' => 0]],
                    ]
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['message' => 'Invalid DAG definition.']);
    }

    public function test_can_list_workflows(): void
    {
        Workflow::create([
            'tenant_id'       => $this->tenant->id,
            'created_by'      => $this->user->id,
            'name'            => 'Workflow 1',
            'trigger_type'    => 'manual',
            'current_version' => 1,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson('/api/workflows');

        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'total', 'per_page']);
    }

    public function test_can_get_workflow_detail(): void
    {
        $workflow = Workflow::create([
            'tenant_id'       => $this->tenant->id,
            'created_by'      => $this->user->id,
            'name'            => 'Workflow 1',
            'trigger_type'    => 'manual',
            'current_version' => 1,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->getJson("/api/workflows/{$workflow->id}");

        $response->assertStatus(200)
            ->assertJsonFragment(['id' => $workflow->id]);
    }

    public function test_viewer_cannot_create_workflow(): void
    {
        $viewer = User::create([
            'tenant_id' => $this->tenant->id,
            'name'      => 'Viewer User',
            'email'     => 'viewer@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'viewer',
        ]);

        $viewerToken = auth('api')->login($viewer);

        $response = $this->withHeaders(['Authorization' => "Bearer {$viewerToken}"])
            ->postJson('/api/workflows', [
                'name'         => 'Test Workflow',
                'trigger_type' => 'manual',
                'definition'   => $this->validDefinition(),
            ]);

        $response->assertStatus(403);
    }

    public function test_cannot_access_other_tenant_workflow(): void
    {
        $otherTenant = Tenant::create([
            'name' => 'Other Corp',
            'slug' => 'other-corp',
        ]);

        $otherUser = User::create([
            'tenant_id' => $otherTenant->id,
            'name'      => 'Other User',
            'email'     => 'other@test.com',
            'password'  => bcrypt('password123'),
            'role'      => 'admin',
        ]);

        $otherWorkflow = Workflow::create([
            'tenant_id'       => $otherTenant->id,
            'created_by'      => $otherUser->id,
            'name'            => 'Other Workflow',
            'trigger_type'    => 'manual',
            'current_version' => 1,
        ]);

        // Try to access other tenant's workflow with our token
        $response = $this->withHeaders($this->authHeaders())
            ->getJson("/api/workflows/{$otherWorkflow->id}");

        $response->assertStatus(404);
    }

    public function test_can_delete_workflow(): void
    {
        $workflow = Workflow::create([
            'tenant_id'       => $this->tenant->id,
            'created_by'      => $this->user->id,
            'name'            => 'To Delete',
            'trigger_type'    => 'manual',
            'current_version' => 1,
        ]);

        $response = $this->withHeaders($this->authHeaders())
            ->deleteJson("/api/workflows/{$workflow->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('workflows', ['id' => $workflow->id]);
    }
}
