<?php

namespace App\Models;

use App\Support\PhoneNumber;
use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'phone_normalized',
        'date_of_birth',
        'nationality',
        'tshirt_size',
        'document_type',
        'document_number',
        'metadata',
        'last_participated_at',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'metadata' => 'json',
            'last_participated_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function campaignParticipants()
    {
        return $this->hasMany(CampaignParticipant::class);
    }

    public function campaigns()
    {
        return $this->belongsToMany(Campaign::class, 'campaign_participants')
            ->using(CampaignParticipant::class)
            ->withPivot(['points_earned', 'rewards_claimed', 'status', 'joined_at', 'completed_at'])
            ->withTimestamps();
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1));
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('first_name', 'like', "%{$term}%")
              ->orWhere('last_name', 'like', "%{$term}%")
              ->orWhere('email', 'like', "%{$term}%")
              ->orWhere('phone', 'like', "%{$term}%")
              ->orWhere('document_number', 'like', "%{$term}%");
        });
    }

    public function scopeByDocumentType($query, string $type)
    {
        return $query->where('document_type', $type);
    }

    public function scopeByNationality($query, string $nationality)
    {
        return $query->where('nationality', $nationality);
    }

    /**
     * Find customers by phone, ignoring formatting differences
     * ('+8801712345678', '8801712345678' and '01712 3456 78' all match).
     */
    public function scopeByPhone($query, ?string $phone)
    {
        $normalized = PhoneNumber::normalize($phone);

        return $query->where('phone_normalized', $normalized);
    }

    /**
     * Keep the derived lookup column in sync with the raw phone number.
     */
    public function setPhoneAttribute($value): void
    {
        $this->attributes['phone'] = $value;
        $this->attributes['phone_normalized'] = PhoneNumber::normalize($value);
    }
}
