<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class GuestCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $c) => $c->slug = $c->slug ?: Str::slug($c->name));
        static::updating(function (self $c) {
            if ($c->isDirty('name') && blank($c->slug)) {
                $c->slug = Str::slug($c->name);
            }
        });
    }

    public function events()
    {
        return $this->belongsToMany(Event::class, 'event_guest_category')
            ->withPivot(['price', 'capacity', 'benefits'])
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }
}
