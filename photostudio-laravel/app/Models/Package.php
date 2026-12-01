<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Package extends Model
{
    use HasFactory, SoftDeletes;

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
        return $this->cover_image
            ? asset('storage/'.$this->cover_image)
            : asset('images/package-placeholder.svg');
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
