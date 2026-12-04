<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use RuntimeException;
use ZipArchive;

class ProposalWordDocument
{
    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const PACKAGE_NS = 'http://schemas.openxmlformats.org/package/2006';

    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const DRAWING_NS = 'http://schemas.openxmlformats.org/drawingml/2006';

    private const PAGE_WIDTH = 11906;

    private const HORIZONTAL_MARGIN = 907;

    public function render(string $html, string $logoPath): string
    {
        $dom = new DOMDocument;
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $images = [];
        $body = '';
        $footer = '';
        $footerNode = $dom->getElementsByTagName('footer')->item(0);
        $offer = $footerNode !== null;
        $margin = self::HORIZONTAL_MARGIN;
        foreach ($dom->getElementsByTagName('body')->item(0)->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            $class = $node->getAttribute('class');
            if ($node->tagName === 'footer') {
                $footer = $this->paragraph($this->inline($node, $images, $logoPath));

                continue;
            }
            $body .= match ($node->tagName) {
                'table' => $this->table($node, $images, $logoPath, $offer),
                'ul' => implode('', array_map(fn ($item) => $this->paragraph($this->text('• ', false).$this->inline($item, $images, $logoPath), indent: true), iterator_to_array($node->getElementsByTagName('li')))),
                'h1', 'h2' => $this->paragraph($this->text(trim($node->textContent), true, $node->tagName === 'h1' ? 32 : 23),
                    keepNext: true, pageBreakBefore: $class === 'catalog-start'),
                default => $this->paragraph($this->inline($node, $images, $logoPath),
                    keepNext: $class === 'proposal-contact', alignment: $class === 'offer-date' ? 'right' : null),
            };
        }

        $word = self::WORD_NS;
        $drawing = self::DRAWING_NS;
        $relationships = self::REL_NS;
        $width = self::PAGE_WIDTH;
        $verticalMargin = 680;
        $footerDistance = $footer ? 283 : 0;
        $footerReference = $footer ? '<w:footerReference w:type="default" r:id="rIdFooter"/>' : '';
        $document = '<?xml version="1.0" encoding="UTF-8"?>'
            ."<w:document xmlns:w=\"$word\" xmlns:r=\"$relationships\" xmlns:wp=\"$drawing/wordprocessingDrawing\" xmlns:a=\"$drawing/main\" xmlns:pic=\"$drawing/picture\"><w:body>"
            .$body."<w:sectPr>$footerReference<w:pgSz w:w=\"$width\" w:h=\"16838\"/><w:pgMar w:top=\"$verticalMargin\" w:right=\"$margin\" w:bottom=\"$verticalMargin\" w:left=\"$margin\" w:header=\"0\" w:footer=\"$footerDistance\" w:gutter=\"0\"/></w:sectPr></w:body></w:document>";

        return $this->package($document, $images, $footer);
    }

    private function table(DOMElement $table, array &$images, string $logoPath, bool $offer): string
    {
        $class = $table->getAttribute('class');
        $columns = match ($class) {
            'letterhead' => $offer ? [26, 74] : [27, 73],
            'offer-metadata' => [14, 86],
            'prices' => [57, 43],
            'catalog-grid' => [30, 70],
            default => str_contains($table->getElementsByTagName('tr')->item(0)->firstElementChild?->getAttribute('style') ?? '', '60%')
                ? [60, 40] : [40, 20, 40],
        };
        $widths = array_map(fn ($percent) => (int) round((self::PAGE_WIDTH - 2 * self::HORIZONTAL_MARGIN) * $percent / 100), $columns);
        $total = array_sum($widths);
        $result = '<w:tbl><w:tblPr><w:tblW w:w="'.$total.'" w:type="dxa"/>';
        $cellMargins = '<w:tblCellMar><w:top w:w="65" w:type="dxa"/><w:left w:w="85" w:type="dxa"/><w:bottom w:w="65" w:type="dxa"/><w:right w:w="85" w:type="dxa"/></w:tblCellMar>';
        if ($class === 'letterhead' && $offer) {
            $result .= '<w:tblBorders><w:bottom w:val="single" w:sz="24" w:color="1269B9"/></w:tblBorders>';
        } elseif (in_array($class, ['prices', 'catalog-grid'], true)) {
            $result .= '<w:tblBorders>';
            foreach (['top', 'left', 'bottom', 'right', 'insideH', 'insideV'] as $edge) {
                $result .= '<w:'.$edge.' w:val="single" w:sz="6" w:color="9AACC1"/>';
            }
            $result .= '</w:tblBorders>';
        } elseif ($class === 'letterhead') {
            $result .= '<w:tblBorders><w:bottom w:val="single" w:sz="8" w:color="A0B1C1"/><w:insideH w:val="single" w:sz="4" w:color="CCD7E1"/></w:tblBorders>';
        }
        $result .= '<w:tblLayout w:type="fixed"/>'.$cellMargins.'</w:tblPr><w:tblGrid>';
        foreach ($widths as $width) {
            $result .= '<w:gridCol w:w="'.$width.'"/>';
        }
        $result .= '</w:tblGrid>';
        $rows = $table->getElementsByTagName('tr');
        $signature = in_array($class, ['', 'offer-signature'], true);
        foreach ($rows as $rowIndex => $row) {
            $isHeader = $row->parentNode->nodeName === 'thead';
            $result .= '<w:tr><w:trPr><w:cantSplit/>'.($isHeader ? '<w:tblHeader/>' : '').'</w:trPr>';
            $index = 0;
            foreach ($row->childNodes as $cell) {
                if (! $cell instanceof DOMElement) {
                    continue;
                }
                $span = max(1, (int) $cell->getAttribute('colspan'));
                $width = array_sum(array_slice($widths, $index, $span));
                $index += $span;
                $result .= '<w:tc><w:tcPr><w:tcW w:w="'.$width.'" w:type="dxa"/>'
                    .($span > 1 ? '<w:gridSpan w:val="'.$span.'"/>' : '')
                    .($isHeader ? '<w:shd w:fill="EAF0F6"/>' : '').'</w:tcPr>';
                $runs = $this->inline($cell, $images, $logoPath, $isHeader, $offer && $class === 'letterhead');
                if ($runs === '' && str_contains($cell->getAttribute('style'), '48pt')) {
                    $runs = '<w:r><w:br/><w:br/></w:r>';
                }
                $result .= $this->paragraph($runs, keepNext: $signature && $rowIndex < $rows->length - 1, alignment: $signature ? 'center' : null).'</w:tc>';
            }
            $result .= '</w:tr>';
        }

        return $result.'</w:tbl>';
    }

    private function inline(DOMNode $node, array &$images, string $logoPath, bool $bold = false, bool $offerLetterhead = false): string
    {
        if ($node instanceof DOMText) {
            $value = preg_replace('/[\t\n\r ]+/', ' ', $node->nodeValue);

            return trim($value) === '' ? '' : $this->text($value, $bold);
        }
        if (! $node instanceof DOMElement) {
            return '';
        }
        if ($node->tagName === 'br') {
            return '<w:r><w:br/></w:r>';
        }
        if ($node->tagName === 'img') {
            return $this->image($node, $images, $logoPath, $offerLetterhead);
        }
        if ($node->getAttribute('class') === 'offer-approval' && ! $node->getElementsByTagName('img')->length) {
            return '<w:r><w:br/><w:br/></w:r>';
        }
        if ($offerLetterhead) {
            $style = match ($node->getAttribute('class')) {
                'letterhead-name' => [true, 48, '0A3E8C'],
                'letterhead-tagline' => [true, 28, '1484D0'],
                'letterhead-services' => [false, 20, '4B586C'],
                default => null,
            };
            if ($style !== null) {
                return $this->text(trim($node->textContent), ...$style);
            }
        }
        $runs = '';
        $bold = $bold || in_array($node->tagName, ['strong', 'b', 'th'], true) || $node->getAttribute('class') === 'letterhead-name';
        foreach ($node->childNodes as $child) {
            if ($runs !== '' && $child instanceof DOMElement && $child->tagName === 'div') {
                $runs .= '<w:r><w:br/></w:r>';
            }
            $runs .= $this->inline($child, $images, $logoPath, $bold, $offerLetterhead);
        }

        return $runs;
    }

    private function image(DOMElement $image, array &$images, string $logoPath, bool $offerLetterhead): string
    {
        $source = $image->getAttribute('src');
        if (preg_match('~^data:image/(?:png|jpeg);base64,([A-Za-z0-9+/=]+)$~D', $source, $match)) {
            $bytes = base64_decode($match[1], true);
        } elseif ($source === $logoPath && is_file($logoPath)) {
            $bytes = file_get_contents($logoPath);
        } else {
            return '';
        }
        $size = $bytes ? @getimagesizefromstring($bytes) : false;
        if ($size && $size[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromstring')) {
            $decoded = @imagecreatefromstring($bytes);
            if ($decoded !== false) {
                imagesavealpha($decoded, true);
                ob_start();
                imagepng($decoded);
                $bytes = ob_get_clean();
                $size[2] = IMAGETYPE_PNG;
            }
        }
        if (! $size || ! in_array($size[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            return '';
        }
        [$maxWidth, $maxHeight] = match ($image->getAttribute('alt')) {
            'Stempel PT' => [55, 48],
            'Tanda tangan PT' => [85, 48],
            'QR verifikasi proposal' => [80, 80],
            'QR verifikasi surat' => [58, 58],
            default => $offerLetterhead ? [120, 95] : [85, 54],
        };
        $factor = min($maxWidth / $size[0], $maxHeight / $size[1]);
        $cx = (int) round($size[0] * $factor * 12700);
        $cy = (int) round($size[1] * $factor * 12700);
        $id = count($images) + 1;
        $extension = $size[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $images[$id] = ['name' => "image$id.$extension", 'bytes' => $bytes];
        $name = $this->escape($image->getAttribute('alt'));

        return "<w:r><w:drawing><wp:inline><wp:extent cx=\"$cx\" cy=\"$cy\"/><wp:docPr id=\"$id\" name=\"$name\"/><a:graphic><a:graphicData uri=\"".self::DRAWING_NS."/picture\"><pic:pic><pic:nvPicPr><pic:cNvPr id=\"$id\" name=\"$name\"/><pic:cNvPicPr/></pic:nvPicPr><pic:blipFill><a:blip r:embed=\"rId$id\"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill><pic:spPr><a:xfrm><a:off x=\"0\" y=\"0\"/><a:ext cx=\"$cx\" cy=\"$cy\"/></a:xfrm><a:prstGeom prst=\"rect\"><a:avLst/></a:prstGeom></pic:spPr></pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r>";
    }

    private function paragraph(string $runs, bool $keepNext = false, ?string $alignment = null, bool $indent = false, bool $pageBreakBefore = false): string
    {
        return '<w:p><w:pPr>'.($keepNext ? '<w:keepNext/>' : '').($pageBreakBefore ? '<w:pageBreakBefore/>' : '')
            .'<w:spacing w:after="90" w:line="270" w:lineRule="auto"/>'
            .($indent ? '<w:ind w:left="280"/>' : '').($alignment ? '<w:jc w:val="'.$alignment.'"/>' : '').'</w:pPr>'.$runs.'</w:p>';
    }

    private function text(string $value, bool $bold, int $size = 20, string $color = '19263B'): string
    {
        return '<w:r><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri"/>'.($bold ? '<w:b/>' : '')
            .'<w:color w:val="'.$color.'"/><w:sz w:val="'.$size.'"/></w:rPr><w:t xml:space="preserve">'.$this->escape($value).'</w:t></w:r>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1 | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function package(string $document, array $images, string $footer): string
    {
        $file = tempnam(sys_get_temp_dir(), 'sis-proposal-');
        if ($file === false) {
            throw new RuntimeException('Gagal menyiapkan dokumen Word.');
        }
        try {
            $zip = new ZipArchive;
            if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Gagal membuka arsip dokumen Word.');
            }
            $package = self::PACKAGE_NS;
            $rel = self::REL_NS;
            $footerType = $footer ? '<Override PartName="/word/footer1.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.footer+xml"/>' : '';
            $zip->addFromString('[Content_Types].xml', '<Types xmlns="'.$package.'/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="png" ContentType="image/png"/><Default Extension="jpg" ContentType="image/jpeg"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'.$footerType.'</Types>');
            $zip->addFromString('_rels/.rels', "<Relationships xmlns=\"$package/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"word/document.xml\"/></Relationships>");
            $zip->addFromString('word/document.xml', $document);
            $imageRelations = "<Relationships xmlns=\"$package/relationships\">";
            if ($footer) {
                $zip->addFromString('word/footer1.xml', '<w:ftr xmlns:w="'.self::WORD_NS.'">'.$footer.'</w:ftr>');
                $imageRelations .= "<Relationship Id=\"rIdFooter\" Type=\"$rel/footer\" Target=\"footer1.xml\"/>";
            }
            foreach ($images as $id => $image) {
                $name = $image['name'];
                $zip->addFromString('word/media/'.$name, $image['bytes']);
                $imageRelations .= "<Relationship Id=\"rId$id\" Type=\"$rel/image\" Target=\"media/$name\"/>";
            }
            $zip->addFromString('word/_rels/document.xml.rels', $imageRelations.'</Relationships>');
            if (! $zip->close() || ($bytes = file_get_contents($file)) === false) {
                throw new RuntimeException('Gagal menyimpan dokumen Word.');
            }

            return $bytes;
        } finally {
            unlink($file);
        }
    }
}
