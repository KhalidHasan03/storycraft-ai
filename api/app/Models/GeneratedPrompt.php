<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GeneratedPrompt extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'generated_prompts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'meta_json' => 'array',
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

    public function scene()
    {
        return $this->belongsTo(Scene::class);
    }

    public function character()
    {
        return $this->belongsTo(Character::class);
    }

    public function sourceRun()
    {
        return $this->belongsTo(AgentRun::class, 'source_run_id');
    }
}
