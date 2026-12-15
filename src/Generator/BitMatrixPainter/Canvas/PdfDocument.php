<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas;

use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsDependentTrait;
use Guillaumetissier\QrCode\Exception\ColorException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

/**
 * Minimal one-page PDF document (PDF 1.4) made of filled rectangles.
 *
 * Coordinates are given in millimetres from the top-left corner of the page.
 */
final class PdfDocument implements CanvasInterface
{
    use OutputOptionsDependentTrait;

    private const POINTS_PER_MILLIMETER = 72 / 25.4;

    private const TITLE = 'QR Code';

    private const CREATOR = 'QR Code Generator';

    /**
     * @var array<string, array{int, int, int}>
     */
    private array $palette = [];

    /**
     * Drawing operators of the page content stream
     *
     * @var list<string>
     */
    private array $operators = [];

    private ?string $currentColor = null;

    public static function createA4(?IOLoggerInterface $logger = null): self
    {
        return new PdfDocument(210, 297, $logger);
    }

    public static function createLetter(?IOLoggerInterface $logger = null): self
    {
        return new PdfDocument(216, 279, $logger);
    }

    public static function createLegal(?IOLoggerInterface $logger = null): self
    {
        return new PdfDocument(216, 356, $logger);
    }

    public static function createLedger(?IOLoggerInterface $logger = null): self
    {
        return new PdfDocument(279, 432, $logger);
    }

    /**
     * @param int $width  page width in millimetres
     * @param int $height page height in millimetres
     */
    private function __construct(
        private readonly int $width,
        private readonly int $height,
        private readonly ?IOLoggerInterface $logger = null
    ) {
        $this->addColorToPalette('black', 0, 0, 0);
        $this->addColorToPalette('white', 255, 255, 255);
    }

    private function __clone()
    {
    }

    /**
     * Page width in millimetres
     */
    public function width(): int
    {
        return $this->width;
    }

    /**
     * Page height in millimetres
     */
    public function height(): int
    {
        return $this->height;
    }

    public function addColorToPalette(string $colorName, int $red, int $green, int $blue): self
    {
        $this->palette[$colorName] = [$red, $green, $blue];

        return $this;
    }

    /**
     * Paint a filled rectangle between the corners (x1, y1) and (x2, y2), in millimetres.
     *
     * @throws ColorException
     */
    public function paintRectangle(string $colorName, int $x1, int $y1, int $x2, int $y2): bool
    {
        if (!isset($this->palette[$colorName])) {
            throw ColorException::colorNotFound($colorName);
        }

        if ($colorName !== $this->currentColor) {
            [$red, $green, $blue] = $this->palette[$colorName];
            $this->operators[] = sprintf(
                '%s %s %s rg',
                $this->number($red / 255),
                $this->number($green / 255),
                $this->number($blue / 255)
            );
            $this->currentColor = $colorName;
        }

        // PDF user space starts at the bottom-left corner of the page and is measured in points
        $left = min($x1, $x2);
        $bottom = $this->height - max($y1, $y2);
        $this->operators[] = sprintf(
            '%s %s %s %s re f',
            $this->number($left * self::POINTS_PER_MILLIMETER),
            $this->number($bottom * self::POINTS_PER_MILLIMETER),
            $this->number(abs($x2 - $x1) * self::POINTS_PER_MILLIMETER),
            $this->number(abs($y2 - $y1) * self::POINTS_PER_MILLIMETER)
        );

        return true;
    }

    /**
     * @return bool
     * @throws MissingInfoException
     */
    public function output(): bool
    {
        $outputOptions = $this->outputOptions();
        $content = $this->render();

        if (null !== ($filename = $outputOptions->filename())) {
            $this->logger?->debug('Save QR Code in file ' . $filename);

            if (false === file_put_contents($filename, $content)) {
                $this->logger?->error("Unable to write file $filename", ['class' => self::class]);

                return false;
            }

            return true;
        }

        if (!headers_sent()) {
            header("Content-Type: {$outputOptions->contentType()}");
        }
        $this->logger?->debug('Send QR Code to browser');
        echo $content;

        return true;
    }

    /**
     * Build the PDF document: catalog, page tree, page, content stream and document information.
     */
    public function render(): string
    {
        $stream = implode("\n", $this->operators);
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << >> /Contents 4 0 R >>',
                $this->number($this->width * self::POINTS_PER_MILLIMETER),
                $this->number($this->height * self::POINTS_PER_MILLIMETER)
            ),
            // the end-of-line marker before "endstream" is not part of the stream length
            sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($stream), $stream),
            sprintf(
                '<< /Title (%s) /Creator (%s) /Producer (%s) >>',
                self::TITLE,
                self::CREATOR,
                self::CREATOR
            ),
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= sprintf("%d 0 obj\n%s\nendobj\n", $index + 1, $object);
        }

        // cross-reference table: each entry is exactly 20 bytes long
        $xrefOffset = strlen($pdf);
        $pdf .= sprintf("xref\n0 %d\n0000000000 65535 f \n", count($objects) + 1);
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R /Info %d 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            count($objects) + 1,
            count($objects),
            $xrefOffset
        );

        return $pdf;
    }

    /**
     * Format a number for PDF (locale-independent, without useless trailing zeros)
     */
    private function number(float $value): string
    {
        $formatted = rtrim(rtrim(sprintf('%.4F', $value), '0'), '.');

        return $formatted === '-0' ? '0' : $formatted;
    }
}
