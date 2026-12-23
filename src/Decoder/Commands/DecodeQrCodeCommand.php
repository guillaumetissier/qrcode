<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Decoder\Commands;

use Guillaumetissier\PathUtilities\Path;
use Guillaumetissier\QrCode\Exception\InvalidInput;
use Guillaumetissier\QrCode\Exception\MissingOption;
use Guillaumetissier\QrCode\Logger\ConsoleLogger;
use Guillaumetissier\QrCode\Logger\LevelFilteredLogger;
use Guillaumetissier\QrCode\QrCodeDecoder;
use Psr\Log\LogLevel;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:decode-qrcode', description: 'Decodes a QR code from an image')]
final class DecodeQrCodeCommand extends Command
{
    protected function configure(): void
    {
        $this
            ->addOption('in', 'I', InputOption::VALUE_REQUIRED, 'Image of the QR code to decode (PNG, JPEG, GIF…)')
            ->addOption('log', 'L', InputOption::VALUE_OPTIONAL, 'Level of logs to display', LogLevel::WARNING)
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $consoleLogger = new ConsoleLogger();

        try {
            $decoded = QrCodeDecoder::create($consoleLogger, $this->extractLogLevel($input))
                ->withImage($this->extractImage($input))
                ->decode()
            ;
            $output->writeln($decoded->text());

            return Command::SUCCESS;
        } catch (\Throwable $throwable) {
            $consoleLogger->alert($throwable->getMessage());
            echo PHP_EOL;
            return Command::FAILURE;
        }
    }

    /**
     * @throws MissingOption
     * @throws InvalidInput
     */
    private function extractImage(InputInterface $input): string
    {
        if (!is_string($image = $input->getOption('in'))) {
            throw new MissingOption('in');
        }

        $path = new Path($image);
        if (!$path->exists()) {
            throw InvalidInput::invalidPath($path);
        }

        return "$path";
    }

    /**
     * @throws MissingOption
     * @throws InvalidInput
     */
    private function extractLogLevel(InputInterface $input): string
    {
        if (!is_string($logLevel = $input->getOption('log'))) {
            throw new MissingOption('log');
        }

        if (!in_array($logLevel, LevelFilteredLogger::LOG_LEVELS)) {
            throw InvalidInput::notInSet('log', $logLevel, LevelFilteredLogger::LOG_LEVELS);
        }

        return $logLevel;
    }
}
