<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Storyboard extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'storyboards';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
            'approved_at' => 'datetime',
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

    public function scriptVersion()
    {
        return $this->belongsTo(ScriptVersion::class, 'script_version_id');
    }

    public function sourceRun()
    {
        return $this->belongsTo(AgentRun::class, 'source_run_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scenes()
    {
        return $this->hasMany(Scene::class);
    }
}
