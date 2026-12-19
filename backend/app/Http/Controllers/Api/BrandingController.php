<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BrandingSetting;
use App\Services\AuditLogger;
use App\Services\StatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BrandingController extends Controller
{
    private function rules(): array
    {
        $c = ['regex:/^#[0-9A-Fa-f]{6}$/'];
        return [
            'bank_name' => 'required|string|max:120', 'primary_color' => ['required', ...$c], 'secondary_color' => ['required', ...$c],
            'background_color' => ['required', ...$c], 'address' => 'nullable|string|max:400', 'website' => 'nullable|string|max:200',
            'support_email' => 'nullable|email|max:200', 'support_phone' => 'nullable|string|max:40',
            'footer_text' => 'nullable|string|max:500', 'disclaimer' => 'nullable|string|max:2000',
            'authorized_branding' => 'boolean',
            'layout' => 'nullable|array', 'layout.show_logo' => 'boolean', 'layout.logo_position' => 'in:left,right',
            'layout.show_iban' => 'boolean',
        ];
    }

    public function show() { return BrandingSetting::current(); }

    public function update(Request $r)
    {
        $b = BrandingSetting::current();
        $b->update($r->validate($this->rules()));
        AuditLogger::log('branding.updated', 'branding', $b->id);
        return $b;
    }

    public function logo(Request $r)
    {
        $r->validate(['logo' => 'required|file|mimes:png,jpg,jpeg|max:1024|dimensions:max_width=2000,max_height=1000']);
        $file = $r->file('logo');
        if (@getimagesize($file->getRealPath()) === false) abort(422, 'Invalid image.');
        // Re-store under a server-generated name; never trust client file names.
        $path = $file->storeAs('branding', 'logo_' . bin2hex(random_bytes(6)) . '.' . $file->extension(), 'local');
        $b = BrandingSetting::current();
        if ($b->logo_path) Storage::disk('local')->delete($b->logo_path);
        $b->update(['logo_path' => $path]);
        AuditLogger::log('branding.logo_uploaded', 'branding', $b->id);
        return $b;
    }

    public function preview(Request $r, StatementService $svc)
    {
        $d = $r->validate($this->rules());
        return response($svc->preview($d), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="preview.pdf"']);
    }
}
