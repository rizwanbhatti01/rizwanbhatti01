<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PdfAnalysis extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['result' => 'array', 'technical_ok' => 'boolean'];
}
