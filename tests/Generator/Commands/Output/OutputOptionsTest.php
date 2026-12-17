<?php

namespace Guillaumetissier\QrCode\Tests\Generator\Commands\Output;

use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\Exception\InvalidOutputOptionsException;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\UnhandledFileTypeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OutputOptionsTest extends TestCase
{
    /**
     * @param array<string, string|FileType> $options
     * @param string|null $expectedContentType
     * @return void
     * @throws InvalidOutputOptionsException
     * @throws MissingInfoException
     *
     * @dataProvider dataGetContentType
     */
    public function testGetContentType(array $options, ?string $expectedContentType): void
    {
        $outputOptions = new OutputOptions($options);

        $this->assertEquals($expectedContentType, $outputOptions->contentType());
    }

    /**
     * @return array<array{array<string, string|FileType>, string|null}>
     */
    public static function dataGetContentType(): array
    {
        return [
            [[OutputOptions::FILENAME => 'some/filename.pdf', 'foo' => 'bar'], null],
            [[OutputOptions::FILETYPE => FileType::GIF, 'foo' => 'bar'], 'image/gif'],
            [[OutputOptions::FILETYPE => FileType::JPG, 'foo' => 'bar'], 'image/jpeg'],
            [[OutputOptions::FILETYPE => FileType::PNG, 'foo' => 'bar'], 'image/png'],
            [[OutputOptions::FILETYPE => FileType::PDF, 'foo' => 'bar'], 'application/pdf'],
            [[OutputOptions::FILETYPE => FileType::PDF, OutputOptions::FILENAME => 'some/filename.jpeg'], null],
            [[], null],
        ];
    }

    /**
     * @param array<string, FileType|int|string> $options
     * @param string|null $expectedFilename
     * @param FileType|null $expectedFileType
     * @param int $expectedQuality
     * @param int $expectedScale
     * @return void
     * @throws InvalidOutputOptionsException
     * @throws MissingInfoException
     * @throws UnhandledFileTypeException
     *
     * @dataProvider dataGetters
     */
    public function testGetters(
        array $options,
        ?string $expectedFilename,
        ?FileType $expectedFileType,
        int $expectedQuality,
        int $expectedScale
    ): void {
        $outputOptions = new OutputOptions($options);
        $this->assertEquals($expectedFilename, $outputOptions->filename());
        $this->assertEquals($expectedFileType, $outputOptions->fileType());
        $this->assertEquals($expectedQuality, $outputOptions->quality());
        $this->assertEquals($expectedScale, $outputOptions->scale());
    }

    /**
     * @return array<array{
     *     array<string, FileType|int|string>,
     *     string|null,
     *     FileType|null,
     *     int,
     *     int
     * }>
     */
    public static function dataGetters(): array
    {
        return [
            [
                [OutputOptions::FILENAME => 'some/filename.pdf', 'foo' => 'bar'],
                'some/filename.pdf',
                FileType::PDF,
                80,
                10
            ],
            [
                [OutputOptions::FILETYPE => FileType::GIF, OutputOptions::SCALE => 2, 'foo' => 'bar'],
                null,
                FileType::GIF,
                80,
                2
            ],
            [
                [OutputOptions::FILETYPE => FileType::JPG, OutputOptions::QUALITY => 70, 'foo' => 'bar'],
                null,
                FileType::JPG,
                70,
                10
            ],
            [
                [
                    OutputOptions::FILETYPE => FileType::PNG,
                    OutputOptions::FILENAME => 'some/filename.pdf',
                    'foo' => 'bar'
                ],
                'some/filename.pdf',
                FileType::PDF,
                80,
                10
            ],
        ];
    }

    /**
     * @param array<string, FileType|int|string> $options
     * @throws InvalidOutputOptionsException
     */
    #[DataProvider('dataIsConsole')]
    public function testIsConsole(array $options, bool $expected): void
    {
        $this->assertSame($expected, (new OutputOptions($options))->isConsole());
    }

    /**
     * @return array<string, array{array<string, FileType|int|string>, bool}>
     */
    public static function dataIsConsole(): array
    {
        return [
            'no option' => [[], true],
            'scale and quality only' => [[OutputOptions::SCALE => 2, OutputOptions::QUALITY => 50], true],
            'filename' => [[OutputOptions::FILENAME => 'some/filename.png'], false],
            'file type' => [[OutputOptions::FILETYPE => FileType::PDF], false],
        ];
    }
}
