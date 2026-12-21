<?php

namespace App\Jobs;

use App\Models\AgentRun;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class ProcessAgentRun implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public function __construct(public string $agentRunId) {}

    public function uniqueId(): string
    {
        return $this->agentRunId;
    }

    public function handle(): void
    {
        DB::transaction(function () {
            $run = AgentRun::query()->whereKey($this->agentRunId)->lockForUpdate()->first();

            if ($run === null || in_array($run->status, ['completed', 'failed', 'cancelled'], true)) {
                return;
            }

            $run->update([
                'status' => 'running',
                'started_at' => $run->started_at ?? now(),
            ]);

            $run->update([
                'status' => 'completed',
                'output_json' => [
                    'status' => 'stub_completed',
                    'stage' => $run->stage,
                    'artifact' => null,
                ],
                'finished_at' => now(),
            ]);
        });
    }
}
