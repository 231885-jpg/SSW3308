<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    /** @use HasFactory<\Database\Factories\EventFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PUBLISHED,
        self::STATUS_CANCELLED,
        self::STATUS_COMPLETED,
    ];

    public const CATEGORIES = ['Technology', 'Career', 'Sustainability', 'Arts', 'Sports'];

    /**
     * registered_count is deliberately NOT fillable: only the registration
     * transaction may change it.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'category',
        'starts_at',
        'venue',
        'capacity',
        'status',
    ];

    /**
     * Mirrors the database default so new models are consistent before reload.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'registered_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'capacity' => 'integer',
            'registered_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @param  Builder<Event>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED);
    }

    public function remainingCapacity(): int
    {
        return max(0, $this->capacity - $this->registered_count);
    }

    public function isFull(): bool
    {
        return $this->remainingCapacity() === 0;
    }
}
