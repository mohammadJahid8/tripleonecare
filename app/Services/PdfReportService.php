<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;

class PdfReportService
{
    /**
     * Render a Blade view to a PDF binary string.
     *
     * @param  array<string, mixed>  $data
     */
    public function render(
        string $view,
        array $data = [],
        string $paper = 'a4',
        string $orientation = 'portrait',
    ): string {
        return Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->output();
    }
}
