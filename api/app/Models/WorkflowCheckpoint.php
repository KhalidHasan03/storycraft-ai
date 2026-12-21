<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorkflowCheckpoint extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'workflow_checkpoints';

    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'state_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function run()
    {
        return $this->belongsTo(AgentRun::class, 'run_id');
    }
}
