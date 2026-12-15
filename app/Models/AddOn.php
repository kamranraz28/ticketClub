<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AddOn extends Model
{
    use HasFactory;

    protected $fillable = ['event_id', 'name', 'slug', 'description', 'price', 'is_active', 'sort_order'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $a) => $a->slug = $a->slug ?: Str::slug($a->name));
        static::updating(function (self $a) {
            if ($a->isDirty('name') && blank($a->slug)) {
                $a->slug = Str::slug($a->name);
            }
        });
    }

    public function tickets()
    {
        return $this->belongsToMany(Ticket::class, 'ticket_add_on')
            ->withPivot(['name', 'price'])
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
