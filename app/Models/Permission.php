<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'label',
        'group_name',
        'description',
    ];

    /**
     * Get the roles assigned to the permission.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'permission_role');
    }

    /**
     * Scope a query to only include permissions in the given group.
     */
    public function scopeGroup(Builder $query, string $groupName): Builder
    {
        return $query->where('group_name', $groupName);
    }

    /**
     * Get all permissions grouped by their group name.
     */
    public static function grouped(): Collection
    {
        return static::query()
            ->orderBy('group_name')
            ->orderBy('label')
            ->get()
            ->groupBy('group_name');
    }
}
