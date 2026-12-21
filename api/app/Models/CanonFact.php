<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CanonFact extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'canon_facts';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fact_value_json' => 'array',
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
}
