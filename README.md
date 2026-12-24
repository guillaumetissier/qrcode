# QR Code Generator and Decoder

A pure PHP library for generating and decoding QR codes. It generates them in multiple output formats (PNG, JPG, GIF, PDF) and console rendering, and decodes them from images (PNG, JPEG, GIF, WebP, BMP), photos included, or from matrices of modules. Built from scratch following the QR code specification.
_**Note**: "QR Code" is registered trademark of **[DENSO WAVE INCORPORATED](https://www.qrcode.com/en/)**._

## Requirements

- PHP 8.2+
- GD extension (for image output and image decoding)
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
    ->setData('https://example.com')
    ->setErrorCorrectionLevel(ErrorCorrectionLevel::MEDIUM)
    ->setOutputOptions(new OutputOptions([
        OutputOptions::FILENAME => 'qrcode.png',
        OutputOptions::SCALE    => 10,
        OutputOptions::QUALITY  => 80,
    ]))
    ->generate();
```

### With a Logger (PSR-3)

Any PSR-3 logger works. Monolog, used below, is not a dependency of this library: install it with
`composer require monolog/monolog`.

```php
use Guillaumetissier\QrCode\QrCodeGenerator;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Psr\Log\LogLevel;

$logger = new Logger('qrcode');
$logger->pushHandler(new StreamHandler('php://stdout'));

QrCodeGenerator::create($logger, LogLevel::DEBUG)
    ->setData('Hello World')
    ->setErrorCorrectionLevel(ErrorCorrectionLevel::HIGH)
    ->setOutputOptions(new OutputOptions([
        OutputOptions::FILENAME => 'qrcode.png',
    ]))
    ->generate();
```

### Output to browser (inline)

```php
use Guillaumetissier\QrCode\Generator\Commands\Output\OutputOptions;
use Guillaumetissier\QrCode\Generator\BitMatrixPainter\File\FileType;

QrCodeGenerator::create()
    ->setData('Hello World')
    ->setOutputOptions(new OutputOptions([
        OutputOptions::FILETYPE => FileType::PNG,
        OutputOptions::SCALE    => 10,
    ]))
    ->generate();
```

### Output to the console

Without `FILENAME` nor `FILETYPE`, the QR code is printed in the console, ready to be scanned:

```php
QrCodeGenerator::create()
    ->setData('https://example.com')
    ->setOutputOptions(new OutputOptions([]))
    ->generate();
```

Each character holds two modules, one above the other, so that the QR code stays square. The quiet zone
is included and the colors are forced to black on white (ANSI codes), whatever the terminal theme.

### Decoding

`QrCodeDecoder` reads a QR code back from an image file or a `GdImage`, or from the matrix of its modules.

```php
use Guillaumetissier\QrCode\QrCodeDecoder;

$decoded = QrCodeDecoder::create()
    ->setImage('qrcode.png') // or a GdImage, e.g. imagecreatefrompng('qrcode.png')
    ->decode();

$decoded->text();                  // the text, in UTF-8
$decoded->version();               // Version::V04
$decoded->errorCorrectionLevel();  // ErrorCorrectionLevel::QUARTILE
$decoded->mask();                  // Mask::MASK2
$decoded->numCorrectedCodewords(); // codewords fixed by the error correction
```

Images in PNG, JPEG, GIF, WebP or BMP are supported, photos included: generated, flat scanned or photographed QR codes,
anywhere in a larger image, in any colours with enough contrast, light on dark (inverted) included, with any module
size. Clean images are read from 2 pixels per module, even after resizing; a rotated QR code is read reliably from
3 pixels per module with its quiet zone, from 4 pixels without. Transparent backgrounds are composed on white.

Photos are corrected for perspective (fitted on the finder and alignment patterns), uneven lighting (local thresholds),
blur, noise and JPEG compression. Measured on synthetic photos of versions 2, 4, 7 and 11 at error correction level `M`,
these decode with at least 3 pixels per module:

| Degradation | Decodes |
|-------------|---------|
| Perspective: far edge seen 40 % shorter than the near edge (alone or with a 30° rotation) | yes |
| Rotation by any angle in the image plane | yes |
| Lighting falling to 30 % of its brightness across the image | yes |
| Shadow over part of the symbol, halving the light | yes |
| Gaussian blur (three passes of a 3 × 3 kernel), noise of ±30 grey levels, JPEG quality 40 | yes |
| Combined: perspective 20 %, rotation 25°, lighting 50 %, blur, noise, JPEG 60 | yes |

Less reliable or not supported:

- at 2.5 pixels per module: strong blur, the combined case above, and the strongest perspective for some versions;
- shadows darker than about half the light, with a sharp edge across the symbol;
- curved surfaces, several symbols in one image, mirrored symbols and Micro QR are not supported.

Images larger than 1600 pixels are first decoded reduced to 1600 pixels, then at full size if that fails. On PHP 8.2,
one core: a 12-megapixel photo decodes in about 0.6 s when the symbol is found in the reduced image, in about 5 s for
a small symbol that needs the full size, and in up to about 8 s when it holds no symbol.

A `BitMatrix` (dark module = 1, with or without its quiet zone) can be given instead of an image:

```php
$decoded = QrCodeDecoder::create()
    ->setBitMatrix($bitMatrix)
    ->decode();
```

`setImage()` and `setBitMatrix()` replace each other: the last call wins.

The format and version information are read from either of their two copies, with up to 3 errors each, and each
block is corrected with Reed-Solomon. Numeric, alphanumeric and byte segments are supported, with the ECIs
ISO/IEC 8859-1, UTF-8 and US-ASCII; bytes without ECI are read as UTF-8 when they are valid UTF-8, else as
ISO/IEC 8859-1. Kanji, structured append and FNC1 are not supported yet.

`decode()` throws a `DecodingException` when no QR code is found, when the image cannot be read or when a symbol
cannot be decoded. It throws a `MissingInfoException` when neither an image nor a `BitMatrix` was given.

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

# Decode the QR code of an image and print its text
php console.php app:decode-qrcode --in="qrcode.png"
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

#### Decoding CLI Options

| Option | Shortcut | Description | Default |
|--------|----------|-------------|---------|
| `--in` | `-I` | Image of the QR code to decode (PNG, JPEG, GIF, WebP or BMP) (**required**) | — |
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

The decoding pipeline runs the other way, from an image to the text:

```
Image (file path or GdImage)
    │
    ▼
┌─────────────────────────────────┐
│  ImageReader                    │
│  - Image read with GD           │
│  - Grayscale conversion         │
│  - Reduced to 1600 px if larger,│
│    then full size if it fails   │
└────────────────┬────────────────┘
                 │ LuminanceImage
                 ▼
┌─────────────────────────────────┐
│  Binarizer                      │
│  - Global Otsu threshold        │
│  - Local thresholds (8×8 blocks)│
└────────────────┬────────────────┘
                 │ BinaryImage
                 ▼
┌─────────────────────────────────┐
│  SymbolDetector                 │
│  - Finder patterns (1:1:3:1:1)  │
│  - Orientation and symbol size  │
│  - Alignment patterns           │
│  - Perspective transform        │
│  - Grid sampling                │
│  - Retry: other candidates      │
│  - Then with inverted colours   │
└────────────────┬────────────────┘
                 │ BitMatrix
                 ▼
┌─────────────────────────────────┐
│  BitMatrixReader, Decoder       │
│  - Format/Version info          │
│  - Unmasking, codewords         │
│  - Reed-Solomon correction      │
│  - Segments decoding            │
└─────────────────────────────────┘
```

### Source layout

```
src/
  QrCodeGenerator.php   entry point of the generator
  QrCodeDecoder.php     entry point of the decoder
  Generator/            Encoder, BitMatrixBuilder, BitMatrixPainter, Commands (CLI and OutputOptions)
  Decoder/              ImageReader (GD, grayscale, reduced then full size), Binarizer (Otsu, local thresholds),
                        SymbolDetector (finder and alignment patterns, orientation, size, PerspectiveTransform,
                        grid sampling), BitMatrixReader (version, format information, unmasking,
                        codewords), Decoder (deinterleaving, Reed-Solomon correction, segments decoding),
                        Commands (CLI)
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
- `Enums\*` and `Exception\*`: every exception implements `Exception\QrCodeExceptionInterface`
- the `app:generate-qrcode` and `app:decode-qrcode` commands and their options

Everything else (`Generator\Encoder`, `Generator\BitMatrixBuilder`, `Decoder\BitMatrixReader`, `Decoder\Decoder`,
`Spec\*`, `BitString\*`…) is internal: it may change in a minor version, whether or not it is marked `@internal`.
When an internal class moves, its former name is kept as a deprecated alias, when possible, until the next major
version.

All classes are `final`, or `abstract` when other classes of the library extend them: extend none of them, and do not
mock them in your tests (build a real `BitMatrix` with `BitMatrix::fromArray()` instead).

## Upgrading from 1.x

Version 2.0.0 has the features of 1.4 and the same requirements (PHP 8.2, Symfony Console 6.4). It renames methods and
exceptions, and removes what 1.x deprecated:

- The `with…()` methods are renamed `set…()`: they always modified the object they are called on, while `with…()`
  announces a modified copy. They still return the object, so calls can be chained as before:

| 1.x | 2.0 |
|-----|-----|
| `QrCodeGenerator::withData()` | `QrCodeGenerator::setData()` |
| `QrCodeGenerator::withErrorCorrectionLevel()` | `QrCodeGenerator::setErrorCorrectionLevel()` |
| `QrCodeGenerator::withOutputOptions()` | `QrCodeGenerator::setOutputOptions()` |
| `QrCodeDecoder::withImage()` | `QrCodeDecoder::setImage()` |
| `QrCodeDecoder::withBitMatrix()` | `QrCodeDecoder::setBitMatrix()` |

- The aliases kept at the former place of the classes moved to `Spec\` in 1.2.0 are removed. Use the new names:

| Removed | Use instead |
|---------|-------------|
| `Generator\BitMatrixBuilder\DataCodewordPlacer\DataCodewordPositions` | `Spec\DataCodewordPositions\DataCodewordPositions` |
| `Generator\BitMatrixBuilder\DataCodewordPlacer\DataCodewordPositionsInterface` | `Spec\DataCodewordPositions\DataCodewordPositionsInterface` |
| `Generator\BitMatrixBuilder\InfoModules\Builder\FormatInfoBuilder` | `Spec\InfoBuilder\FormatInfoBuilder` |
| `Generator\BitMatrixBuilder\InfoModules\Builder\VersionInfoBuilder` | `Spec\InfoBuilder\VersionInfoBuilder` |
| `Generator\BitMatrixBuilder\FormatInfoBuilderInterface` | `Spec\InfoBuilder\FormatInfoBuilderInterface` |
| `Generator\BitMatrixBuilder\VersionInfoBuilderInterface` | `Spec\InfoBuilder\VersionInfoBuilderInterface` |

- The enums `Enums\Color`, `Direction`, `NumeralSystem` and `PowerOrder`, which nothing used, are removed.
- `Common\BitMatrix` is `final`: it can no longer be extended nor mocked. Build a real one with
  `BitMatrix::fromArray()`, `zeros()` or `empty()`.
- Three exceptions are renamed, like the others, with the `Exception` suffix: `Exception\DataTooVoluminous`,
  `Exception\InvalidInput` and `Exception\MissingOption` become `DataTooVoluminousException`,
  `InvalidInputException` and `MissingOptionException`.
- New: `Exception\QrCodeExceptionInterface`, implemented by every exception of the library, to catch them all.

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

To run them before each commit, install the `pre-commit` Git hook once in your clone:

```bash
composer install-hooks
```

## Static Analysis

```bash
composer stan # level max
#or
vendor/bin/phpstan analyse
```

## License

MIT