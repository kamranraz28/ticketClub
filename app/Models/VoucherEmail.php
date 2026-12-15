<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoucherEmail extends Model
{
    protected $fillable = ['voucher_id', 'email'];

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }
}
