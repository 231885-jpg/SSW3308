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

    /**
     * Keep only filter values we understand; anything else is ignored.
     *
     * @param  array<string, mixed>  $input
     * @return array{q: string, category: ?string, availability: ?string}
     */
    public static function sanitizeFilters(array $input): array
    {
        $q = is_string($input['q'] ?? null) ? mb_substr(trim($input['q']), 0, 100) : '';
        $category = in_array($input['category'] ?? null, self::CATEGORIES, true) ? $input['category'] : null;
        $availability = in_array($input['availability'] ?? null, ['available', 'full'], true) ? $input['availability'] : null;

        return ['q' => $q, 'category' => $category, 'availability' => $availability];
    }

    /**
     * Shared by the Blade list and the JSON endpoints.
     *
     * @param  Builder<Event>  $query
     * @param  array{q?: string, category?: ?string, availability?: ?string}  $filters
     */
    public function scopeFilter(Builder $query, array $filters): void
    {
        $search = $filters['q'] ?? '';

        $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, fn (Builder $query, string $value) => $query->where('category', $value))
            ->when(($filters['availability'] ?? null) === 'available', fn (Builder $query) => $query->whereColumn('registered_count', '<', 'capacity'))
            ->when(($filters['availability'] ?? null) === 'full', fn (Builder $query) => $query->whereColumn('registered_count', '>=', 'capacity'));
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
