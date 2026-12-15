<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nationality extends Model
{
    protected $fillable = ['code', 'name'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('name');
    }
}
