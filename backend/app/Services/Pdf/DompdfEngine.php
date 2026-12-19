<?php

namespace App\Services\Pdf;

use Dompdf\Dompdf;
use Dompdf\Options;

class DompdfEngine implements PdfEngine
{
    public function render(string $html, array $opts = []): string
    {
        $o = new Options();
        $o->set('isRemoteEnabled', false);
        $o->set('chroot', [storage_path('app'), resource_path()]);
        $o->set('defaultFont', config('bank.pdf.font'));   // DejaVu Sans: bundled, Unicode, embedded as subset
        $o->set('isFontSubsettingEnabled', true);
        $o->set('fontDir', storage_path('app/dompdf-fonts'));
        $o->set('fontCache', storage_path('app/dompdf-fonts'));
        $o->set('tempDir', storage_path('app/dompdf-fonts'));
        @mkdir(storage_path('app/dompdf-fonts'), 0775, true);

        $d = new Dompdf($o);
        $d->setPaper('A4', 'portrait');
        $d->loadHtml($html, 'UTF-8');
        $d->addInfo('Title', $opts['title'] ?? 'Statement');
        foreach (['author' => 'Author', 'subject' => 'Subject', 'keywords' => 'Keywords'] as $k => $n) { if (!empty($opts[$k])) $d->addInfo($n, $opts[$k]); }
        $d->render();

        $canvas = $d->getCanvas();
        $fm = $d->getFontMetrics();
        $font = $fm->getFont(config('bank.pdf.font'), 'normal');
        $bold = $fm->getFont(config('bank.pdf.font'), 'bold');
        $w = $canvas->get_width();
        $h = $canvas->get_height();
        $left = $opts['footer_left'] ?? '';
        $canvas->page_text(40, $h - 28, $left, $font, 7, [0.35, 0.35, 0.35]);
        $canvas->page_text($w - 40 - 60, $h - 28, 'Page {PAGE_NUM} of {PAGE_COUNT}', $font, 7, [0.35, 0.35, 0.35]);
        return $d->output();
    }
}
