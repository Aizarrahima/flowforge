<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowRun;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function health(): JsonResponse
    {
        $tenantId = auth('api')->user()->tenant_id;
        $since = now()->subHours(24);

        $health = [
            'active_runs' => WorkflowRun::where('tenant_id', $tenantId)
                ->where('status', 'running')
                ->count(),

            'success_count' => WorkflowRun::where('tenant_id', $tenantId)
                ->where('status', 'success')
                ->where('created_at', '>=', $since)
                ->count(),

            'failed_count' => WorkflowRun::where('tenant_id', $tenantId)
                ->where('status', 'failed')
                ->where('created_at', '>=', $since)
                ->count(),

            'avg_duration_ms' => (int) WorkflowRun::where('tenant_id', $tenantId)
                ->where('created_at', '>=', $since)
                ->whereNotNull('duration_ms')
                ->avg('duration_ms'),

            'total_runs' => WorkflowRun::where('tenant_id', $tenantId)
                ->where('created_at', '>=', $since)
                ->count(),
        ];

        $recentRuns = WorkflowRun::where('tenant_id', $tenantId)
            ->with('workflow:id,name')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return response()->json([
            'health' => $health,
            'recent_runs' => $recentRuns,
        ]);
    }
}
