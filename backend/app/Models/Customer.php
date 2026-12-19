<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['address_verified' => 'boolean', 'is_demo' => 'boolean'];

    public function accounts() { return $this->hasMany(Account::class); }
}
