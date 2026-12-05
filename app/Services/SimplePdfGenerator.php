<?php

namespace App\Services;

class SimplePdfGenerator
{
    /**
     * Generate a clean, standards-compliant PDF 1.4 document from lines of text
     * as a zero-dependency fallback when DomPDF is not installed.
     *
     * @param  array<int, string>  $lines
     */
    public function fromLines(array $lines): string
    {
        $escapedStream = "BT\n/F1 10 Tf\n48 770 Td\n14 TL\n";

        foreach ($lines as $index => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $this->sanitizeAscii($line));
            if ($index === 0) {
                $escapedStream .= "({$safe}) Tj\n";
            } else {
                $escapedStream .= "T* ({$safe}) Tj\n";
            }
        }

        $escapedStream .= "ET\n";

        $objects = [];
        $objects[] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n";
        $objects[] = "4 0 obj\n<< /Length ".strlen($escapedStream)." >>\nstream\n{$escapedStream}endstream\nendobj\n";
        $objects[] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object;
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }

    private function sanitizeAscii(string $text): string
    {
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = $converted !== false ? $converted : $text;

        return preg_replace('/[^\x20-\x7E]/', '', $clean) ?? '';
    }
}
