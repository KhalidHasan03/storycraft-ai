<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $database = 'ok';
        try {
            DB::select('select 1');
        } catch (\Throwable) {
            $database = 'unavailable';
        }

        return $this->success([
            'status' => $database === 'ok' ? 'ok' : 'degraded',
            'dependencies' => [
                'database' => $database,
            ],
        ]);
    }
}
