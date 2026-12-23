<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Tests\Decoder\BitMatrixReader\VersionInfoReader;

use Guillaumetissier\QrCode\Decoder\BitMatrixReader\VersionInfoReader\VersionInfoReader;
use Guillaumetissier\QrCode\Enums\Version;
use Guillaumetissier\QrCode\Spec\VersionInfo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VersionInfoReaderTest extends TestCase
{
    /**
     * @param list<string> $copies
     */
    #[DataProvider('dataClosest')]
    public function testClosest(array $copies, ?Version $expected): void
    {
        $this->assertSame($expected, VersionInfoReader::create()->closest($copies));
    }

    /**
     * @return array<string, array{list<string>, Version|null}>
     */
    public static function dataClosest(): array
    {
        $v07 = self::bits(Version::V07);
        $v40 = self::bits(Version::V40);
        // valid version informations differ by 8 bits at least: 0 is 8 bits or more from all of them
        $unreadable = str_repeat('0', 18);

        return [
            'exact' => [[$v07], Version::V07],
            'exact, last version' => [[$v40], Version::V40],
            '1 error' => [[self::flip($v07, 1)], Version::V07],
            '3 errors' => [[self::flip($v07, 3)], Version::V07],
            '4 errors' => [[self::flip($v07, 4)], null],
            'second copy readable only' => [[$unreadable, $v40], Version::V40],
            'the copy with fewer errors wins' => [[self::flip($v07, 3), self::flip($v40, 1)], Version::V40],
            'too many errors in both copies' => [[$unreadable, $unreadable], null],
            'wrong length' => [['0101'], null],
            'no copy' => [[], null],
        ];
    }

    private static function bits(Version $version): string
    {
        return (string) VersionInfo::create($version)->bitString()?->toString();
    }

    private static function flip(string $bits, int $count): string
    {
        for ($i = 0; $i < $count; $i++) {
            $bits[$i] = $bits[$i] === '1' ? '0' : '1';
        }

        return $bits;
    }
}
