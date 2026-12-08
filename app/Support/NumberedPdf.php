<?php

namespace App\Support;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Dompdf\Canvas;
use Dompdf\FontMetrics;

final class NumberedPdf
{
    public static function loadView(string $view, array $data = []): PdfDocument
    {
        $pdf = Pdf::loadView($view, $data);
        $format = ($data['language'] ?? 'id') === 'en' ? 'Page %d of %d' : 'Halaman %d dari %d';

        $pdf->getDomPDF()->setCallbacks([
            [
                'event' => 'end_document',
                'f' => static function (int $page, int $total, Canvas $canvas, FontMetrics $fonts) use ($format): void {
                    $label = sprintf($format, $page, $total);
                    $font = $fonts->getFont('Helvetica');
                    $size = 8;
                    $width = $canvas->get_text_width($label, $font, $size);

                    // Keep the number below the document content and any existing footer.
                    $canvas->text(
                        ($canvas->get_width() - $width) / 2,
                        $canvas->get_height() - 24,
                        $label,
                        $font,
                        $size,
                        [0.28, 0.34, 0.42],
                    );
                },
            ],
        ]);

        return $pdf;
    }
}
