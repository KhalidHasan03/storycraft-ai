<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }

    public function workspace()
    {
        return $this->belongsTo(Workspace::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function currentBriefVersion()
    {
        return $this->belongsTo(CreativeBrief::class, 'current_brief_version_id');
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function creativeBriefs()
    {
        return $this->hasMany(CreativeBrief::class);
    }

    public function storyVersions()
    {
        return $this->hasMany(StoryVersion::class);
    }

    public function scriptVersions()
    {
        return $this->hasMany(ScriptVersion::class);
    }

    public function characters()
    {
        return $this->hasMany(Character::class);
    }

    public function storyboards()
    {
        return $this->hasMany(Storyboard::class);
    }
}
