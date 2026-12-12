<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;
use LogicException;

class Vote extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'voting_id',
        'voting_option_id',
        'user_id',
    ];

    /**
     * Bootstrap the model and its events.
     */
    protected static function booted(): void
    {
        static::creating(function (Vote $vote): void {
            if ($vote->voting_id === null || $vote->voting_option_id === null) {
                return;
            }

            $optionMatchesVoting = VotingOption::query()
                ->whereKey($vote->voting_option_id)
                ->where('voting_id', $vote->voting_id)
                ->exists();

            if (! $optionMatchesVoting) {
                throw new InvalidArgumentException(__('Pilihan voting harus berasal dari voting yang sama.'));
            }
        });

        static::updating(function (): void {
            throw new LogicException(__('Suara yang sudah diberikan tidak dapat diubah.'));
        });

        static::deleting(function (): void {
            throw new LogicException(__('Suara yang sudah diberikan tidak dapat dihapus.'));
        });
    }

    /**
     * Get the voting the vote belongs to.
     */
    public function voting(): BelongsTo
    {
        return $this->belongsTo(Voting::class);
    }

    /**
     * Get the option chosen in the vote.
     */
    public function votingOption(): BelongsTo
    {
        return $this->belongsTo(VotingOption::class);
    }

    /**
     * Get the user who cast the vote.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
