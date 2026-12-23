<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests;

use Guillaumetissier\QrCode\Exception\QrCodeExceptionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use LogicException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use Throwable;

/**
 * Rules that every class of the library follows, checked on all of src/.
 */
final class ClassDesignTest extends TestCase
{
    private const NAMESPACE = 'Guillaumetissier\\QrCode\\';

    /**
     * @param class-string $class
     */
    #[DataProvider('dataClass')]
    public function testClassIsFinalOrAbstract(string $class): void
    {
        $reflection = new ReflectionClass($class);
        if ($reflection->isInterface() || $reflection->isTrait() || $reflection->isEnum()) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->assertTrue(
            $reflection->isFinal() || $reflection->isAbstract(),
            "$class must be final, or abstract if other classes extend it"
        );
    }

    /**
     * @param class-string $class
     */
    #[DataProvider('dataClass')]
    public function testExceptionImplementsTheCommonInterface(string $class): void
    {
        $reflection = new ReflectionClass($class);
        if (!$reflection->implementsInterface(Throwable::class) || $reflection->isInterface()) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->assertTrue($reflection->implementsInterface(QrCodeExceptionInterface::class));
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function dataClass(): array
    {
        $src = dirname(__DIR__) . '/src';
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS)
        );
        $classes = [];
        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $relativePath = substr($file->getPathname(), strlen($src) + 1, -strlen('.php'));
            $class = self::NAMESPACE . str_replace(['/', '\\'], '\\', $relativePath);
            // PSR-4: a file that does not declare the class its path names would escape these checks
            if (!class_exists($class) && !interface_exists($class) && !trait_exists($class) && !enum_exists($class)) {
                throw new LogicException("{$file->getPathname()} does not declare $class");
            }
            $classes[$class] = [$class];
        }
        ksort($classes);

        return $classes;
    }
}
