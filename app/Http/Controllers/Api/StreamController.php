<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowRun;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StreamController extends Controller
{
    public function workflowRuns(Request $request): StreamedResponse
    {
        $tenantId = auth('api')->user()->tenant_id;

        return new StreamedResponse(function () use ($tenantId) {
            // Keep connection alive
            set_time_limit(0);
            ini_set('output_buffering', 'off');
            ini_set('zlib.output_compression', false);

            $lastEventId = 0;

            while (true) {
                // Cek apakah client masih terhubung
                if (connection_aborted()) break;

                // Ambil run terbaru sejak last event
                $runs = WorkflowRun::where('tenant_id', $tenantId)
                    ->where('id', '>', $lastEventId)
                    ->with('workflow:id,name')
                    ->orderBy('updated_at', 'desc')
                    ->limit(10)
                    ->get();

                if ($runs->isNotEmpty()) {
                    $data = json_encode($runs->toArray());
                    echo "data: {$data}\n\n";
                    ob_flush();
                    flush();
                }

                // Heartbeat setiap 30 detik agar koneksi tidak putus
                echo ": heartbeat\n\n";
                ob_flush();
                flush();

                sleep(3); // Poll setiap 3 detik
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }

    public function runStatus(Request $request, string $runId): StreamedResponse
    {
        $tenantId = auth('api')->user()->tenant_id;

        return new StreamedResponse(function () use ($tenantId, $runId) {
            set_time_limit(0);
            ini_set('output_buffering', 'off');
            ini_set('zlib.output_compression', false);

            while (true) {
                if (connection_aborted()) break;

                $run = WorkflowRun::where('tenant_id', $tenantId)
                    ->where('id', $runId)
                    ->with('logs')
                    ->first();

                if ($run) {
                    $data = json_encode($run->toArray());
                    echo "data: {$data}\n\n";
                    ob_flush();
                    flush();

                    // Stop streaming kalau run sudah selesai
                    if (in_array($run->status, ['success', 'failed', 'timeout'])) {
                        break;
                    }
                }

                echo ": heartbeat\n\n";
                ob_flush();
                flush();

                sleep(2);
            }
        }, 200, [
            'Content-Type'      => 'text/event-stream',
            'Cache-Control'     => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection'        => 'keep-alive',
        ]);
    }
}
