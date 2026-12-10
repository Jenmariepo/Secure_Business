<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetMonitoring extends Model
{
    protected $fillable = [
        'asset_id', 'token_hash', 'installer_token_hash', 'installer_token_expires_at', 'token_prefix', 'enabled', 'last_seen', 'last_ip', 'agent_version', 'metrics',
    ];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'last_seen' => 'datetime', 'installer_token_expires_at' => 'datetime', 'metrics' => 'array'];
    }

    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }
}
