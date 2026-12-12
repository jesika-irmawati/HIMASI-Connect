<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Lang;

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
     * Get the display label for a permission without changing the stored value.
     */
    public function displayLabel(): string
    {
        $key = 'permission_labels.'.$this->name;

        return Lang::has($key, app()->getLocale(), false) ? __($key) : ($this->label ?: $this->name);
    }

    /**
     * Get the display description for a permission without changing the stored value.
     */
    public function displayDescription(): ?string
    {
        if ($this->description === null) {
            return null;
        }

        $key = 'permission_descriptions.'.$this->name;

        return Lang::has($key, app()->getLocale(), false) ? __($key) : $this->description;
    }

    /**
     * Get the display label for a permission group without changing stored values.
     */
    public static function groupLabel(?string $groupName): string
    {
        if ($groupName === null || $groupName === '') {
            return __('Umum');
        }

        $key = 'permission_groups.'.$groupName;

        return Lang::has($key, app()->getLocale(), false) ? __($key) : $groupName;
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
