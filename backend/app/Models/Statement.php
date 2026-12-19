<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Statement extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_demo' => 'boolean', 'signed' => 'boolean', 'revoked_at' => 'datetime',
        'period_start' => 'date', 'period_end' => 'date', 'issue_date' => 'date'];

    public function account() { return $this->belongsTo(Account::class); }
}
