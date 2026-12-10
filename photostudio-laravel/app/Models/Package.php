<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Package extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Curated static photos for seeded catalog packages when no custom cover is uploaded.
     *
     * @var array<string, array{file: string, alt: string}>
     */
    public const DEFAULT_PHOTOS = [
        'essential-portrait-session' => [
            'file' => 'essential-portrait.webp',
            'alt' => 'Professional Filipino portrait in a softly lit cream photography studio.',
        ],
        'couples-pre-nup-session' => [
            'file' => 'couples-pre-nup.webp',
            'alt' => 'Filipino couple sharing a relaxed, romantic moment outdoors at golden hour.',
        ],
        'family-milestone-studio' => [
            'file' => 'family-milestone.webp',
            'alt' => 'Filipino family sharing a warm smile in an elegant studio portrait.',
        ],
        'intimate-wedding-coverage' => [
            'file' => 'intimate-wedding.webp',
            'alt' => 'Filipino bride and groom in an intimate wedding portrait with natural light.',
        ],
        'vintage-studio-legacy' => [
            'file' => 'vintage-studio-legacy.webp',
            'alt' => 'Timeless Filipino studio portrait in vintage-inspired warm sepia tones.',
        ],
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'duration_minutes',
        'cover_image',
        'is_active',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_minutes' => 'integer',
            'is_active' => 'boolean',
            'is_archived' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Package $package) {
            if (blank($package->slug)) {
                $package->slug = Str::slug($package->name);
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class)->withPivot('included_quantity');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->where('is_archived', false);
    }

    public function inclusions(): BelongsToMany
    {
        return $this->services();
    }

    public function getFormattedPriceAttribute(): string
    {
        return peso($this->price);
    }

    public function getFormattedDurationAttribute(): string
    {
        return format_duration($this->duration_minutes);
    }

    public function getCoverUrlAttribute(): string
    {
        if (filled($this->cover_image)) {
            $raw = trim((string) $this->cover_image);

            if (Str::startsWith($raw, ['http://', 'https://'])) {
                return $raw;
            }

            $normalized = ltrim($raw, '/');
            $storagePath = Str::startsWith($normalized, 'storage/')
                ? Str::after($normalized, 'storage/')
                : $normalized;

            if ($storagePath !== '' && Storage::disk('public')->exists($storagePath)) {
                return asset('storage/'.$storagePath);
            }

            if ($normalized !== '' && is_file(public_path($normalized))) {
                return asset($normalized);
            }
        }

        $defaultPhoto = self::DEFAULT_PHOTOS[$this->slug] ?? null;
        if ($defaultPhoto && is_file(public_path('images/packages/'.$defaultPhoto['file']))) {
            return asset('images/packages/'.$defaultPhoto['file']);
        }

        return asset('images/package-placeholder.svg');
    }

    public function getCoverAltAttribute(): string
    {
        if (filled($this->cover_image)) {
            return (string) $this->name;
        }

        return self::DEFAULT_PHOTOS[$this->slug]['alt'] ?? (string) $this->name;
    }

    public function getStatusKeyAttribute(): string
    {
        if ($this->trashed() || $this->is_archived) {
            return 'archived';
        }

        return $this->is_active ? 'active' : 'inactive';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_key) {
            'archived' => 'Archived',
            'active' => 'Active',
            default => 'Inactive',
        };
    }

    public function getDisplayNameAttribute(): string
    {
        $clean = trim((string) preg_replace('/\s*\((Archived|Inactive)\)\s*$/i', '', (string) $this->name));

        return $clean !== '' ? $clean : (string) $this->name;
    }

    public function getFilterLabelAttribute(): string
    {
        return match ($this->status_key) {
            'archived' => $this->display_name.' (Archived)',
            'inactive' => $this->display_name.' (Inactive)',
            default => $this->display_name,
        };
    }
}
