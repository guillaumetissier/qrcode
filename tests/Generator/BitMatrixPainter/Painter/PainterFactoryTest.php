<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Painter;

use Generator;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\ConsolePainter;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\ImagePainter;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\PainterFactory;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\PdfDocumentPainter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PainterFactoryTest extends TestCase
{
    /**
     * @param FileType $fileType
     * @param class-string $expected
     * @return void
     */
    #[DataProvider('dataCreateCanvas')]
    public function testCreateCanvas(FileType $fileType, string $expected): void
    {
        $this->assertInstanceOf($expected, PainterFactory::create()->createPainter($fileType));
    }

    public static function dataCreateCanvas(): Generator
    {
        yield [FileType::PDF, PdfDocumentPainter::class];
        yield [FileType::GIF, ImagePainter::class];
        yield [FileType::JPG, ImagePainter::class];
        yield [FileType::PNG, ImagePainter::class];
    }

    public function testCreateConsolePainter(): void
    {
        $this->assertInstanceOf(ConsolePainter::class, PainterFactory::create()->createConsolePainter());
    }
}
