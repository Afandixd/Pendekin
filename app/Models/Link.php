<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Link extends Model
{
    protected $fillable = ['code', 'owner_token', 'target_url', 'is_active', 'expires_at'];

    public function clicks(): HasMany
    {
        return $this->hasMany(Click::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }
}