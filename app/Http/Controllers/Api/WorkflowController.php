<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\WorkflowVersion;
use App\Services\Workflow\DagValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WorkflowController extends Controller
{
    private DagValidator $validator;

    public function __construct()
    {
        $this->validator = new DagValidator();
    }

    // GET /api/workflows
    public function index(Request $request): JsonResponse
    {
        $query = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->with(['creator:id,name,email', 'versions']);

        // Filtering
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('trigger_type')) {
            $query->where('trigger_type', $request->trigger_type);
        }

        if ($request->filled('search')) {
            $query->where('name', 'ilike', '%' . $request->search . '%');
        }

        // Pagination
        $workflows = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($workflows);
    }

    // POST /api/workflows
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name'            => 'required|string|max:255',
            'description'     => 'nullable|string',
            'trigger_type'    => 'required|in:manual,schedule,webhook',
            'cron_expression' => 'required_if:trigger_type,schedule|nullable|string',
            'definition'      => 'required|array',
            'definition.steps' => 'required|array|min:1',
            'change_notes'    => 'nullable|string',
        ]);

        // Validasi DAG definition
        $errors = $this->validator->validate($request->definition['steps']);
        if (!empty($errors)) {
            return response()->json(['message' => 'Invalid DAG definition.', 'errors' => $errors], 422);
        }

        $user = auth('api')->user();

        $workflow = Workflow::create([
            'tenant_id'       => $user->tenant_id,
            'created_by'      => $user->id,
            'name'            => $request->name,
            'description'     => $request->description,
            'trigger_type'    => $request->trigger_type,
            'cron_expression' => $request->cron_expression,
            'webhook_secret'  => $request->trigger_type === 'webhook' ? Str::random(32) : null,
            'current_version' => 1,
        ]);

        WorkflowVersion::create([
            'workflow_id'    => $workflow->id,
            'version_number' => 1,
            'definition'     => $request->definition,
            'created_by'     => $user->id,
            'change_notes'   => $request->change_notes ?? 'Initial version',
        ]);

        return response()->json([
            'message'  => 'Workflow created successfully.',
            'workflow' => $workflow->load('versions'),
        ], 201);
    }

    // GET /api/workflows/{id}
    public function show(string $id): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->with(['creator:id,name,email', 'versions'])
            ->findOrFail($id);

        return response()->json($workflow);
    }

    // PUT /api/workflows/{id}
    public function update(Request $request, string $id): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($id);

        $request->validate([
            'name'            => 'sometimes|string|max:255',
            'description'     => 'nullable|string',
            'trigger_type'    => 'sometimes|in:manual,schedule,webhook',
            'cron_expression' => 'required_if:trigger_type,schedule|nullable|string',
            'definition'      => 'sometimes|array',
            'definition.steps' => 'required_with:definition|array|min:1',
            'change_notes'    => 'nullable|string',
        ]);

        // Kalau ada perubahan definition, buat versi baru
        if ($request->has('definition')) {
            $errors = $this->validator->validate($request->definition['steps']);
            if (!empty($errors)) {
                return response()->json(['message' => 'Invalid DAG definition.', 'errors' => $errors], 422);
            }

            $newVersion = $workflow->current_version + 1;

            WorkflowVersion::create([
                'workflow_id'    => $workflow->id,
                'version_number' => $newVersion,
                'definition'     => $request->definition,
                'created_by'     => auth('api')->user()->id,
                'change_notes'   => $request->change_notes ?? "Version {$newVersion}",
            ]);

            $workflow->current_version = $newVersion;
        }

        $workflow->update($request->only(['name', 'description', 'trigger_type', 'cron_expression']));

        return response()->json([
            'message'  => 'Workflow updated successfully.',
            'workflow' => $workflow->load('versions'),
        ]);
    }

    // DELETE /api/workflows/{id}
    public function destroy(string $id): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($id);

        $workflow->delete();

        return response()->json(['message' => 'Workflow deleted successfully.']);
    }

    // POST /api/workflows/{id}/rollback
    public function rollback(Request $request, string $id): JsonResponse
    {
        $workflow = Workflow::where('tenant_id', auth('api')->user()->tenant_id)
            ->findOrFail($id);

        $request->validate([
            'version_number' => 'required|integer',
        ]);

        $version = WorkflowVersion::where('workflow_id', $workflow->id)
            ->where('version_number', $request->version_number)
            ->firstOrFail();

        $workflow->update(['current_version' => $version->version_number]);

        return response()->json([
            'message'  => "Rolled back to version {$version->version_number}.",
            'workflow' => $workflow->load('versions'),
        ]);
    }
}
