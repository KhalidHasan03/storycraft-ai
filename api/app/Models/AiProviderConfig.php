<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiProviderConfig extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'ai_provider_configs';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'is_enabled' => 'boolean',
            'is_default' => 'boolean',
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
}
