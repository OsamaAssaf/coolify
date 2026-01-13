<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permission extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'resource_type',
        'action',
        'description',
    ];

    public function rolePermissions()
    {
        return $this->hasMany(\App\Models\PermissionRole::class);
    }

    public function templates(): BelongsToMany
    {
        return $this->belongsToMany(PermissionTemplate::class, 'permission_template_permission')
            ->withPivot('granted')
            ->withTimestamps();
    }

    public function resourcePermissions(): HasMany
    {
        return $this->hasMany(ResourcePermission::class);
    }
}
