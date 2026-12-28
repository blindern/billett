<?php

declare(strict_types=1);

namespace Tests\Unit;

use Blindern\UKA\Billett\Helpers\PdfMerger;
use Dompdf\Dompdf;
use PHPUnit\Framework\TestCase;
use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

final class PdfMergerTest extends TestCase
{
    public function test_merges_tickets_and_keeps_page_sizes(): void
    {
        $merged = PdfMerger::merge([
            $this->renderPdf(204.09, 330, 'Billett A'),
            $this->renderPdf(204.09, 400, 'Billett B'),
            $this->renderPdf(400, 204.09, 'Billett C'),
        ]);

        $reader = new Fpdi('P', 'pt');
        $this->assertSame(3, $reader->setSourceFile(StreamReader::createByString($merged)));

        foreach ([[204.09, 330], [204.09, 400], [400, 204.09]] as $index => [$width, $height]) {
            $size = $reader->getTemplateSize($reader->importPage($index + 1));
            $this->assertEqualsWithDelta($width, $size['width'], 0.1);
            $this->assertEqualsWithDelta($height, $size['height'], 0.1);
        }

        $content = $this->decodeStreams($merged);
        foreach (['Billett A', 'Billett B', 'Billett C'] as $text) {
            $this->assertStringContainsString($text, $content);
        }
        $this->assertSame(3, preg_match_all('~/TPL\d+ Do~', $content));
    }

    private function decodeStreams(string $pdf): string
    {
        preg_match_all('~stream\r?\n(.*?)\r?\nendstream~s', $pdf, $matches);

        return implode("\n", array_map(fn (string $data) => @gzuncompress($data) ?: $data, $matches[1]));
    }

    private function renderPdf(float $width, float $height, string $text): string
    {
        $dompdf = new Dompdf;
        $dompdf->setPaper([0, 0, $width, $height]);
        $dompdf->loadHtml("<p>{$text}</p>");
        $dompdf->render();

        return $dompdf->output();
    }
}
