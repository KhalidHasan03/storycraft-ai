<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Scene extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'scenes';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'content_json' => 'array',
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

    public function storyboard()
    {
        return $this->belongsTo(Storyboard::class);
    }

    public function shots()
    {
        return $this->hasMany(Shot::class);
    }
}
