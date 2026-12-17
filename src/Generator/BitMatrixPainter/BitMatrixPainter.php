<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixPainter;

use Guillaumetissier\QrCode\Common\BitMatrix;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Canvas\CanvasFactory;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\Painter\PainterFactory;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptionsDependentTrait;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Exception\UnhandledFileTypeException;
use Guillaumetissier\QrCode\Generator\BitMatrixPainterInterface;
use Guillaumetissier\QrCode\Logger\IOLoggerInterface;

final class BitMatrixPainter implements BitMatrixPainterInterface
{
    use OutputOptionsDependentTrait;

    public static function create(?IOLoggerInterface $logger = null): self
    {
        return new self(
            CanvasFactory::create(),
            PainterFactory::create(),
            $logger
        );
    }

    private function __construct(
        private readonly CanvasFactoryInterface $canvasFactory,
        private readonly PainterFactoryInterface $painterFactory,
        private readonly ?IOLoggerInterface $logger = null
    ) {
    }

    private function __clone()
    {
    }

    /**
     * @param BitMatrix $matrix
     * @return void
     * @throws MissingInfoException
     */
    public function paint(BitMatrix $matrix): void
    {
        $outputOptions = $this->outputOptions();

        if ($outputOptions->isConsole()) {
            $this->logger?->notice('------ Printing matrix in the console ------', ['class' => self::class]);
            $this->painterFactory->createConsolePainter()->paint($matrix);

            return;
        }

        $this->logger?->notice('------ Creating canvas ------', ['class' => self::class]);

        $fileType = $outputOptions->fileType();
        $canvas = $this->canvasFactory
            ->createCanvas($fileType, $matrix->size(true) * $outputOptions->scale());

        $this->logger?->notice('------ Painting matrix ------', ['class' => self::class]);

        $this->painterFactory
            ->createPainter($fileType)
            ->withCanvas($canvas)
            ->withScale($outputOptions->scale())
            ->paint($matrix);

        $canvas
            ->withOutputOptions($outputOptions)
            ->output();
    }
}
