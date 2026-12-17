<?php

namespace Guillaumetissier\QrCode\Tests\Generator\BitMatrixPainter\Canvas;

use Generator;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasFactory;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\Image;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\PdfDocument;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Exception\ImageNotCreatedException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CanvasFactoryTest extends TestCase
{
    /**
     * @param FileType $fileType
     * @param class-string $expected
     * @return void
     * @throws ImageNotCreatedException
     */
    #[DataProvider('dataCreateCanvas')]
    public function testCreateCanvas(FileType $fileType, string $expected): void
    {
        $this->assertInstanceOf($expected, CanvasFactory::create()->createCanvas($fileType, 100));
    }

    public static function dataCreateCanvas(): Generator
    {
        yield [FileType::PDF, PdfDocument::class];
        yield [FileType::GIF, Image::class];
        yield [FileType::JPG, Image::class];
        yield [FileType::PNG, Image::class];
    }
}
