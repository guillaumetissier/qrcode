<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Exception;

use Guillaumetissier\QrCode\Exception\DecodingException;
use Guillaumetissier\QrCode\Exception\ExceptionCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecodingExceptionTest extends TestCase
{
    /**
     * The path is shown printable, in valid UTF-8 and cut, even when binary content was given instead of a path.
     */
    #[DataProvider('dataImageNotFound')]
    public function testImageNotFound(string $path, string $expectedPath): void
    {
        $exception = DecodingException::imageNotFound($path);

        $this->assertSame("The image file \"$expectedPath\" does not exist.", $exception->getMessage());
        $this->assertSame(ExceptionCode::DECODING_FAILED->value, $exception->getCode());
        $this->assertSame(1, preg_match('//u', $exception->getMessage()));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dataImageNotFound(): array
    {
        return [
            'short path' => ['/tmp/qrcode.png', '/tmp/qrcode.png'],
            'path of 100 characters' => [str_repeat('a', 100), str_repeat('a', 100)],
            'long path' => [str_repeat('a', 150), str_repeat('a', 100) . '...'],
            'control characters' => ["a\0b\nc", 'a?b?c'],
            'invalid UTF-8' => ["\x89PNG\xFF", '?PNG?'],
            'long UTF-8 path cut between characters' => [str_repeat('é', 150), str_repeat('é', 100) . '...'],
        ];
    }

    public function testUnreadableImage(): void
    {
        $this->assertSame(
            'The image file "/tmp/x.txt" cannot be read: it is not a PNG, JPEG, GIF, WebP or BMP file.',
            DecodingException::unreadableImage('/tmp/x.txt')->getMessage()
        );
    }
}
