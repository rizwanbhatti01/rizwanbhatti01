<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['posted_at' => 'datetime'];

    public function account() { return $this->belongsTo(Account::class); }
}
