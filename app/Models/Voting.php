<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Voting extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'discussion_id',
        'title',
        'question',
        'starts_at',
        'ends_at',
        'status',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    /**
     * Get the user who created the voting.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the discussion attached to the voting.
     */
    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    /**
     * Get the options available in the voting.
     */
    public function options(): HasMany
    {
        return $this->hasMany(VotingOption::class);
    }

    /**
     * Get the votes cast in the voting.
     */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /**
     * Get the activity attached to the voting.
     */
    public function activity(): HasOne
    {
        return $this->hasOne(Activity::class);
    }

    /**
     * Scope a query to only include votings with the given status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope a query to only include votings that are currently open.
     */
    public function scopeActive(Builder $query): Builder
    {
        $now = now();

        return $query->where('status', 'active')
            ->where('starts_at', '<=', $now)
            ->where('ends_at', '>=', $now);
    }

    /**
     * Scope a query to only include votings that have not started yet.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', 'active')
            ->where('starts_at', '>', now());
    }

    /**
     * Scope a query to only include closed or ended votings.
     */
    public function scopeClosed(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $query) use ($now) {
            $query->where('status', 'closed')
                ->orWhere('ends_at', '<', $now);
        });
    }

    /**
     * Determine whether the voting is currently open.
     */
    public function isOpen(): bool
    {
        $now = now();

        return $this->status === 'active'
            && $this->starts_at !== null
            && $this->starts_at->lte($now)
            && $this->ends_at !== null
            && $this->ends_at->gte($now);
    }

    /**
     * Determine whether the voting has not started yet.
     */
    public function isUpcoming(): bool
    {
        return $this->status === 'active'
            && $this->starts_at !== null
            && $this->starts_at->gt(now());
    }

    /**
     * Determine whether the voting period has ended.
     */
    public function isEnded(): bool
    {
        return $this->ends_at !== null && $this->ends_at->lt(now());
    }

    /**
     * Determine whether the voting is closed.
     */
    public function isClosed(): bool
    {
        return $this->status === 'closed' || $this->isEnded();
    }

    /**
     * Determine whether the voting was created by the given user.
     */
    public function isCreatedBy(User $user): bool
    {
        return $this->user_id !== null
            && (int) $this->user_id === (int) $user->getKey();
    }

    /**
     * Determine whether the given user has already voted.
     */
    public function hasVotedBy(User $user): bool
    {
        return $this->votes()->where('user_id', $user->id)->exists();
    }

    /**
     * Determine whether the given user is eligible to vote.
     */
    public function canBeVotedBy(User $user): bool
    {
        if ($user->isSuperUser() || $user->role?->name === 'Pembina') {
            return false;
        }

        return $user->isActive()
            && $user->hasPermission('voting.vote')
            && $this->isOpen()
            && ! $this->hasVotedBy($user);
    }
}
