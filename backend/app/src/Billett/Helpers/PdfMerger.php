<?php

namespace Blindern\UKA\Billett\Helpers;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

class PdfMerger
{
    /**
     * Merge PDF documents, keeping each page's own size.
     *
     * @param  string[]  $documents  Raw PDF data
     * @return string Raw PDF data
     */
    public static function merge(array $documents): string
    {
        $pdf = new Fpdi('P', 'pt');

        foreach ($documents as $document) {
            $pageCount = $pdf->setSourceFile(StreamReader::createByString($document));

            for ($pageNumber = 1; $pageNumber <= $pageCount; $pageNumber++) {
                $page = $pdf->importPage($pageNumber);
                $size = $pdf->getTemplateSize($page);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($page);
            }
        }

        return $pdf->Output('S');
    }
}
