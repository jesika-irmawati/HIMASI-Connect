<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use HasFactory;

    /**
     * Suggested document types shown in forms and filters.
     *
     * @var array<int, string>
     */
    public const TYPES = ['Umum', 'Proposal', 'LPJ', 'Laporan', 'Keputusan'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'activity_id',
        'title',
        'type',
        'description',
        'file_path',
        'file_name',
        'file_mime',
        'file_size',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'Umum',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'file_size' => 'integer',
    ];

    /**
     * Get a human-readable label for the stored file size.
     */
    public function fileSizeLabel(): string
    {
        if ($this->file_size === null) {
            return 'Tidak diketahui';
        }

        $size = max(0, (int) $this->file_size);
        $units = ['B', 'KB', 'MB', 'GB'];
        $power = $size > 0 ? (int) floor(log($size, 1024)) : 0;
        $power = min($power, count($units) - 1);

        $value = number_format($size / (1024 ** $power), $power === 0 ? 0 : 1, ',', '.');

        if ($power > 0) {
            $value = rtrim(rtrim($value, '0'), ',');
        }

        return $value.' '.$units[$power];
    }

    /**
     * Get the user who uploaded the document.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the activity related to the document.
     */
    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Scope a query to only include documents of the given type.
     */
    public function scopeType(Builder $query, ?string $type): Builder
    {
        if ($type === null || trim($type) === '') {
            return $query;
        }

        return $query->where('type', $type);
    }

    /**
     * Scope a query to search documents by title, description, or file name.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term) {
            $query->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('file_name', 'like', "%{$term}%");
        });
    }
}
