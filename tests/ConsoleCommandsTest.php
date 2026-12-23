<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use Guillaumetissier\QrCode\Decoder\Commands\DecodeQrCodeCommand;
use Guillaumetissier\QrCode\Generator\Commands\GenerateQrCodeCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

class ConsoleCommandsTest extends TestCase
{
    /**
     * @param class-string<Command> $class
     */
    #[DataProvider('dataCommandName')]
    public function testCommandName(string $class, string $expectedName, string $expectedDescription): void
    {
        $application = new Application();
        $application->add(new $class());

        $command = $application->find($expectedName);

        $this->assertInstanceOf($class, $command);
        $this->assertSame($expectedName, $class::getDefaultName());
        $this->assertSame($expectedDescription, $command->getDescription());
    }

    /**
     * @return array<string, array{class-string<Command>, string, string}>
     */
    public static function dataCommandName(): array
    {
        return [
            'generator' => [GenerateQrCodeCommand::class, 'app:generate-qrcode', 'Generates a QR code from a text'],
            'decoder' => [DecodeQrCodeCommand::class, 'app:decode-qrcode', 'Decodes a QR code from an image'],
        ];
    }
}
