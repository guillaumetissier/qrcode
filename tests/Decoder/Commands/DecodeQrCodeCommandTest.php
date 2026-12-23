<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\Commands;

use Guillaumetissier\QrCode\Decoder\Commands\DecodeQrCodeCommand;
use Guillaumetissier\QrCode\Tests\Support\QrImageFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class DecodeQrCodeCommandTest extends TestCase
{
    private ?string $imageFile = null;

    protected function tearDown(): void
    {
        if ($this->imageFile !== null && is_file($this->imageFile)) {
            unlink($this->imageFile);
        }
        $this->imageFile = null;
    }

    /**
     * @param array<string, string> $extraOptions
     */
    #[DataProvider('dataExecuteSuccess')]
    public function testExecuteSuccess(string $text, string $inOption, array $extraOptions): void
    {
        $file = $this->imageFile($text);
        $tester = new CommandTester(new DecodeQrCodeCommand());

        $status = $tester->execute([$inOption => $file] + $extraOptions);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertStringContainsString($text, $tester->getDisplay());
    }

    /**
     * @return array<string, array{string, string, array<string, string>}>
     */
    public static function dataExecuteSuccess(): array
    {
        return [
            'long option' => ['HELLO WORLD', '--in', []],
            'short option' => ['HELLO WORLD', '-I', []],
            'URL' => ['https://github.com/guillaumetissier/qrcode', '--in', []],
            'with a log level' => ['HELLO WORLD', '--in', ['--log' => 'error']],
        ];
    }

    #[DataProvider('dataExecuteFailure')]
    public function testExecuteFailure(string $kind): void
    {
        $options = match ($kind) {
            'missing file' => ['--in' => sys_get_temp_dir() . '/qrcode-missing-image.png'],
            'invalid log level' => ['--in' => $this->imageFile('HELLO'), '--log' => 'verbose'],
            'not an image' => ['--in' => __FILE__],
            default => [],
        };
        $tester = new CommandTester(new DecodeQrCodeCommand());

        // the failure is printed on the standard output, not through the console output
        ob_start();
        try {
            $status = $tester->execute($options);
        } finally {
            $printed = (string) ob_get_clean();
        }

        $this->assertSame(Command::FAILURE, $status);
        $this->assertNotSame('', trim($printed));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function dataExecuteFailure(): array
    {
        return [
            'missing file' => ['missing file'],
            'invalid log level' => ['invalid log level'],
            'file that is not an image' => ['not an image'],
            'no image option' => ['no option'],
        ];
    }

    private function imageFile(string $text): string
    {
        $file = tempnam(sys_get_temp_dir(), 'qrc');
        if ($file === false) {
            throw new RuntimeException('Cannot create a temporary file');
        }
        $this->imageFile = $file;
        imagepng(QrImageFactory::render(QrImageFactory::matrix($text), 4, 4), $file);

        return $file;
    }
}
