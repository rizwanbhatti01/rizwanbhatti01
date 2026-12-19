<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrandingSetting extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['layout' => 'array', 'authorized_branding' => 'boolean'];

    public static function current(): self
    {
        return static::first() ?? static::create([
            'bank_name' => 'Demo Bank (Fictional)',
            'address' => '1 Example Street, Sampletown 00000',
            'website' => 'https://example.invalid',
            'support_email' => 'support@example.invalid',
            'support_phone' => '+00 000 000 0000',
            'footer_text' => 'Demo Bank (Fictional) – sample data for software testing.',
            'disclaimer' => 'This is a software test document generated from fictional data. It is not issued by any bank.',
            'layout' => ['show_logo' => true, 'logo_position' => 'left', 'rows_per_page_hint' => 28, 'show_iban' => true],
        ]);
    }
}
