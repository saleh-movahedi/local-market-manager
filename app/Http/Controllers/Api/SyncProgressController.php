<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class SyncProgressController extends Controller
{
    public function stream(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $referenceStoreId = $request->get('reference_store_id');
        $key = "sync_progress_{$referenceStoreId}";

        $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function () use ($referenceStoreId) {
            $lastEventId = 0;
            $lastLogIndex = 0;

            while (true) {
                $progress = \Illuminate\Support\Facades\Cache::get("sync_progress_{$referenceStoreId}", [
                    'percent' => 0,
                    'current_category' => 'منتظر شروع...',
                    'synced_count' => 0,
                    'failed_count' => 0,
                    'total_categories' => 0,
                    'logs' => [],
                    'is_syncing' => false,
                ]);

                // Check if client disconnected
                if (connection_aborted()) {
                    break;
                }

                $eventId = $lastEventId + 1;
                $data = json_encode($progress, JSON_UNESCAPED_UNICODE);

                echo "id: {$eventId}\n";
                echo "data: {$data}\n\n";

                ob_flush();
                flush();

                if (!$progress['is_syncing'] && $progress['synced_count'] >= $progress['total_categories'] && $progress['total_categories'] > 0) {
                    break;
                }

                sleep(1);
            }
        });

        $response->headers->set('Content-Type', 'text/event-stream');
        $response->headers->set('Cache-Control', 'no-cache');
        $response->headers->set('X-Accel-Buffering', 'no');

        return $response;
    }

    public function getProgress(int $referenceStoreId): JsonResponse
    {
        $progress = \Illuminate\Support\Facades\Cache::get("sync_progress_{$referenceStoreId}", [
            'percent' => 0,
            'current_category' => 'منتظر شروع...',
            'synced_count' => 0,
            'failed_count' => 0,
            'total_categories' => 0,
            'logs' => [],
            'is_syncing' => false,
        ]);

        return response()->json($progress);
    }
}