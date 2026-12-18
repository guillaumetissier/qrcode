# QR Code Generator

A pure PHP library for generating QR codes, supporting multiple output formats (PNG, JPG, GIF, PDF) and console rendering. Built from scratch following the QR code specification.
_**Note**: "QR Code" is registered trademark of **[DENSO WAVE INCORPORATED](https://www.qrcode.com/en/)**._

## Requirements

- PHP 8.2+
- GD extension (for image output)
- [Symfony Console](https://symfony.com/doc/current/components/console.html) (for CLI usage)

## Installation

```bash
composer require guillaumetissier/qrcode
```

## Usage

### Programmatic API

```php
use Guillaumetissier\QrCode\QrCodeGenerator;
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\Enums\ErrorCorrectionLevel;

// Generate a QR code and save it to a file
QrCodeGenerator::create()
    ->withData('https://example.com')
    ->withErrorCorrectionLevel(ErrorCorrectionLevel::MEDIUM)
    ->withOutputOptions(new OutputOptions([
        OutputOptions::FILENAME => 'qrcode.png',
        OutputOptions::SCALE    => 10,
        OutputOptions::QUALITY  => 80,
    ]))
    ->generate();
```

### With a Logger (PSR-3)

```php
use Guillaumetissier\QrCode\QrCodeGenerator;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Psr\Log\LogLevel;

$logger = new Logger('qrcode');
$logger->pushHandler(new StreamHandler('php://stdout'));

QrCodeGenerator::create($logger, LogLevel::DEBUG)
    ->withData('Hello World')
    ->withErrorCorrectionLevel(ErrorCorrectionLevel::HIGH)
    ->withOutputOptions(new OutputOptions([
        OutputOptions::FILENAME => 'qrcode.png',
    ]))
    ->generate();
```

### Output to browser (inline)

```php
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;

QrCodeGenerator::create()
    ->withData('Hello World')
    ->withOutputOptions(new OutputOptions([
        OutputOptions::FILETYPE => FileType::PNG,
        OutputOptions::SCALE    => 10,
    ]))
    ->generate();
```

### Output to the console

Without `FILENAME` nor `FILETYPE`, the QR code is printed in the console, ready to be scanned:

```php
QrCodeGenerator::create()
    ->withData('https://example.com')
    ->withOutputOptions(new OutputOptions([]))
    ->generate();
```

Each character holds two modules, one above the other, so that the QR code stays square. The quiet zone
is included and the colors are forced to black on white (ANSI codes), whatever the terminal theme.

### Decoding

`QrCodeDecoder` reads a QR code back from the matrix of its modules (a `BitMatrix`, dark module = 1, with or without
its quiet zone). Decoding from an image comes in a next version.

```php
use Guillaumetissier\QrCode\QrCodeDecoder;

$decoded = QrCodeDecoder::create()
    ->withBitMatrix($bitMatrix)
    ->decode();

$decoded->text();                  // the text, in UTF-8
$decoded->version();               // Version::V04
$decoded->errorCorrectionLevel();  // ErrorCorrectionLevel::QUARTILE
$decoded->mask();                  // Mask::MASK2
$decoded->numCorrectedCodewords(); // codewords fixed by the error correction
```

The format and version information are read from either of their two copies, with up to 3 errors each, and each
block is corrected with Reed-Solomon. Numeric, alphanumeric and byte segments are supported, with the ECIs
ISO/IEC 8859-1, UTF-8 and US-ASCII; bytes without ECI are read as UTF-8 when they are valid UTF-8, else as
ISO/IEC 8859-1. Kanji, structured append and FNC1 are not supported yet. A symbol that cannot be decoded throws a
`DecodingException`.

### CLI

```bash
# Print the QR code in the console
php console.php app:generate-qrcode --txt="Hello World"

# Save it to a file
php console.php app:generate-qrcode \
    --txt="Hello World" \
    --out="qrcode.png" \
    --ecl=M \
    --scale=10 \
    --quality=80 \
    --log=warning
```

#### CLI Options

| Option | Shortcut | Description | Default |
|--------|----------|-------------|---------|
| `--txt` | `-T` | Text to encode (**required**) | — |
| `--out` | `-O` | Output filename (`.png`, `.jpg`, `.gif` or `.pdf`); printed in the console if omitted | — |
| `--ecl` | `-E` | Error correction level: `L`, `M`, `Q`, `H` | `M` |
| `--scale` | `-S` | Scale factor for the image (1–20) | `10` |
| `--quality` | `-Q` | Image quality for JPG (1–100) | `80` |
| `--log` | `-L` | PSR-3 log level | `warning` |

## Configuration

### Error Correction Levels

| Level | Value | Description | Data recovery |
|-------|-------|-------------|---------------|
| `LOW` | `L` | Smallest QR code | ~7% |
| `MEDIUM` | `M` | Balanced *(default)* | ~15% |
| `QUARTILE` | `Q` | More robust | ~25% |
| `HIGH` | `H` | Most robust | ~30% |

### Output Formats

| Format | Enum | MIME type |
|--------|------|-----------|
| PNG | `FileType::PNG` | `image/png` |
| JPEG | `FileType::JPG` | `image/jpeg` |
| GIF | `FileType::GIF` | `image/gif` |
| PDF | `FileType::PDF` | `application/pdf` |

### OutputOptions parameters

| Constant | Type | Description | Default |
|----------|------|-------------|---------|
| `FILENAME` | `string` | Path to output file | `null` |
| `FILETYPE` | `FileType` | File type for browser output | `null` |
| `SCALE` | `int` | Module size in pixels (1–20) | `10` |
| `QUALITY` | `int` | JPEG quality (1–100) | `80` |

With `FILENAME`, the QR code is saved to this file (its extension gives the format, `FILETYPE` is then ignored).
With `FILETYPE` only, it is sent to the browser. With neither, it is printed in the console.

## Supported Encoding Modes

The library automatically detects the most efficient encoding mode for the input data:

- **Numeric** — digits only (`0–9`)
- **Alphanumeric** — digits, uppercase letters and a few symbols (` $%*+-./:`)
- **Byte** — arbitrary binary data (UTF-8 text, URLs, etc.)

## Supported Versions

Versions 1 to 40 are supported, automatically selected based on data length and error correction level. Each version corresponds to a matrix size from 21×21 (V1) to 177×177 (V40).

## Architecture

The generation pipeline is composed of three main stages:

```
Data (string)
    │
    ▼
┌─────────────────────────────────┐
│  Encoder                        │
│  - Mode detection               │
│  - Version selection            │
│  - Data encoding                │
│  - Reed-Solomon EC codewords    │
│  - Final codewords assembly     │
└────────────────┬────────────────┘
                 │ BitString
                 ▼
┌─────────────────────────────────┐
│  BitMatrixBuilder               │
│  - Function patterns placement  │
│  - Data codewords placement     │
│  - Masking (8 patterns)         │
│  - Penalty score evaluation     │
│  - Format/Version info modules  │
└────────────────┬────────────────┘
                 │ BitMatrix
                 ▼
┌─────────────────────────────────┐
│  BitMatrixPainter               │
│  - Image (GD), PDF (built-in)   │
│  - Console (ASCII)              │
└─────────────────────────────────┘
```

### Source layout

```
src/
  QrCodeGenerator.php   entry point of the generator
  QrCodeDecoder.php     entry point of the decoder
  Generator/            Encoder, BitMatrixBuilder, BitMatrixPainter, Commands (CLI and OutputOptions)
  Decoder/              BitMatrixReader (version, format information, unmasking, codewords) and
                        Decoder (deinterleaving, Reed-Solomon correction, segments decoding)
  Spec/                 what ISO/IEC 18004 defines, shared by generation and decoding:
                        codeword blocks, data codeword counts, function pattern and information
                        module positions, non-data positions, data codeword positions, format and
                        version information, dark module, masks, alphanumeric character set
  BitString/            mode indicator, character count indicator, ECI header, padding, terminator…
  Common/               BitMatrix, Position, helpers and traits
  Enums/  Exception/  Logger/
```

`Spec/` and the shared folders depend neither on `Generator/` nor on `Decoder/`.

## Backward compatibility

This library follows [Semantic Versioning](https://semver.org/). The backward compatibility promise covers its
public API:

- `QrCodeGenerator` and `QrCodeDecoder`, and the `DecodedQrCode` result of the decoder
- `Generator\Commands\Output\OutputOptions` and `Generator\BitMatrixPainter\File\FileType`
- `Common\BitMatrix`, the input of the decoder
- `Enums\*` and `Exception\*`
- the `app:generate-qrcode` command and its options

Everything else (`Generator\Encoder`, `Generator\BitMatrixBuilder`, `Decoder\BitMatrixReader`, `Decoder\Decoder`,
`Spec\*`, `BitString\*`…) is internal: it may change in a minor version, whether or not it is marked `@internal`.
When an internal class moves, its former name is kept as a deprecated alias, when possible, until the next major
version. For instance, the classes moved to `Spec\` in 1.2.0 (`DataCodewordPositions`, `FormatInfoBuilder`,
`VersionInfoBuilder` and their interfaces) can still be used under their former name until 2.0.0.

## Upgrading from 0.x

Version 1.0.0 moves classes to the layout above. `QrCodeGenerator`, `Enums\*`, `Exception\*` and `Logger\*` keep
their namespace. Update the `use` statements of the other classes you use:

| 0.x | 1.0 |
|-----|-----|
| `Guillaumetissier\QrCode\Commands\…` | `Guillaumetissier\QrCode\Generator\Commands\…` |
| `Guillaumetissier\QrCode\Encoder\…` | `Guillaumetissier\QrCode\Generator\Encoder\…` |
| `Guillaumetissier\QrCode\BitMatrixBuilder\…` | `Guillaumetissier\QrCode\Generator\BitMatrixBuilder\…` |
| `Guillaumetissier\QrCode\BitMatrixPainter\…` | `Guillaumetissier\QrCode\Generator\BitMatrixPainter\…` |
| `…\BitMatrixBuilder\BitMatrixCreator\BitMatrix` | `Guillaumetissier\QrCode\Common\BitMatrix` |
| `…\Common\OutputOptionsDependentTrait` | `…\Generator\Commands\Output\OutputOptionsDependentTrait` |
| `…\Encoder\DataSplitter\CodewordBlocks\…` | `Guillaumetissier\QrCode\Spec\CodewordBlocks\…` |
| `…\Encoder\DataEncoder\DataCodewordsCounter\…` | `Guillaumetissier\QrCode\Spec\DataCodewordsCounter\…` |
| `…\BitMatrixBuilder\FunctionPatterns\Placer\Positions\…` | `Guillaumetissier\QrCode\Spec\FunctionPatternPositions\…` |
| `…\BitMatrixBuilder\InfoModules\Placer\Positions\…` | `Guillaumetissier\QrCode\Spec\InfoModulePositions\…` |
| `…\BitMatrixBuilder\FunctionPatterns\NonDataPositions` | `Guillaumetissier\QrCode\Spec\NonDataPositions` |
| `…\BitMatrixBuilder\InfoModules\VersionInfo`, `DarkModule` | `Guillaumetissier\QrCode\Spec\VersionInfo`, `DarkModule` |
| `…\BitMatrixBuilder\BitMatrixMasker\Masker\…` | `Guillaumetissier\QrCode\Spec\Masker\…` |

The factory interfaces moved with the classes they create, for instance
`Encoder\DataSplitter\CodewordBlocksFactoryInterface` is now `Spec\CodewordBlocks\CodewordBlocksFactoryInterface`
and `BitMatrixBuilder\BitMatrixMasker\MaskerFactoryInterface` is now `Spec\Masker\MaskerFactoryInterface`.

For instance, `Commands\Output\OutputOptions` is now `Generator\Commands\Output\OutputOptions` and
`BitMatrixPainter\File\FileType` is now `Generator\BitMatrixPainter\File\FileType`.

## Running Tests

```bash
composer test
# or
vendor/bin/phpunit
```

## Static Analysis

```bash
composer stan # level max
#or
vendor/bin/phpstan analyse
```

## License

MIT