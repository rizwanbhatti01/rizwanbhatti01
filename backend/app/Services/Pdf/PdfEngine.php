<?php

namespace App\Services\Pdf;

/** Replaceable PDF rendering backend. */
interface PdfEngine
{
    /**
     * @param string $html   Fully rendered HTML document
     * @param array  $opts   title, author, subject, keywords, footer_left
     * @return string binary PDF
     */
    public function render(string $html, array $opts = []): string;
}
