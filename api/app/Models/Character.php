<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Character extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'characters';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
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

    public function currentVersion()
    {
        return $this->belongsTo(CharacterVersion::class, 'current_version_id');
    }

    public function versions()
    {
        return $this->hasMany(CharacterVersion::class);
    }
}
