<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\WorkflowRun;
use App\Services\Workflow\DagExecutor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkflowRunController extends Controller
{
    private DagExecutor $executor;

    public function __construct()
    {
        $this->executor = new DagExecutor();
    }

    // GET /api/workflows/{workflowId}/runs
    public function index(Request $request, string $workflowId): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($workflowId);

        $runs = WorkflowRun::where('workflow_id', $workflow->id)
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($runs);
    }

    // GET /api/workflows/{workflowId}/runs/{id}
    public function show(string $workflowId, string $id): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($workflowId);

        $run = WorkflowRun::where('workflow_id', $workflow->id)
            ->with('logs')
            ->findOrFail($id);

        return response()->json($run);
    }

    // POST /api/workflows/{workflowId}/trigger
    public function trigger(Request $request, string $workflowId): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($workflowId);

        $version = $workflow->currentVersion();

        if (!$version) {
            return response()->json(['message' => 'No workflow definition found.'], 422);
        }

        // Buat run record
        $run = WorkflowRun::create([
            'workflow_id'    => $workflow->id,
            'tenant_id'      => $workflow->tenant_id,
            'version_number' => $version->version_number,
            'status'         => 'running',
            'trigger_type'   => 'manual',
            'triggered_by'   => auth('api')->user()->id,
            'input'          => $request->input('input', []),
            'started_at'     => now(),
        ]);

        // Eksekusi DAG
        $startTime = microtime(true);
        $result = $this->executor->execute(
            $version->definition['steps'],
            ['max_retries' => 3, 'timeout' => 300]
        );
        $durationMs = (int) ((microtime(true) - $startTime) * 1000);

        // Update run record dengan hasil
        $run->update([
            'status'      => $result['status'],
            'output'      => $result['results'],
            'error_message' => !empty($result['errors']) ? implode(', ', $result['errors']) : null,
            'finished_at' => now(),
            'duration_ms' => $durationMs,
        ]);

        return response()->json([
            'message' => 'Workflow triggered successfully.',
            'run'     => $run->fresh('logs'),
        ], 201);
    }
}
