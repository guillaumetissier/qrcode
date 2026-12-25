# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.2] - 2026-12-25

### Fixed
- PHP 8.5: generating a QR code no longer raises deprecation notices. `ModeDetector::create()` declares its optional
  logger with an explicit nullable type, `Image` no longer calls `imagedestroy()`, which has had no effect since
  PHP 8.0, and `ConsoleLogger` no longer uses `null` as a default color. Behaviour unchanged.

### Changed
- Development: PHPStan also passes when it runs on PHP 8.5, where `chr()` only accepts values from 0 to 255.

## [2.0.1] - 2026-12-24

### Changed
- `guillaumetissier/bit-string` 2.x is now accepted, in addition to 1.x (`^1.5 || ^2.0`). The API and the behaviour of
  this library are the same with both versions.
- Development: PHPStan 2 (`phpstan/phpstan` `^2.4`) instead of 1, still at level max. Internal types are more precise
  and two checks that could never fail are removed; the behaviour of the public API is unchanged.
- Development: `actions/checkout` 7 in CI instead of 4.
- Development: the `pre-commit` Git hook is no longer installed by `composer install`, but on demand with
  `composer install-hooks`. The package has no install-time script any more.

## [2.0.0] - 2026-12-23

The features and requirements (PHP 8.2, Symfony Console 6.4) are those of 1.4, but methods and exceptions are renamed:
see "Upgrading from 1.x" in the README.

### Removed
- The deprecated aliases kept since 1.2.0 at the former place of the classes moved to `Spec\`:
  `Generator\BitMatrixBuilder\DataCodewordPlacer\DataCodewordPositions` and its interface,
  `Generator\BitMatrixBuilder\InfoModules\Builder\FormatInfoBuilder` and `VersionInfoBuilder`,
  `Generator\BitMatrixBuilder\FormatInfoBuilderInterface` and `VersionInfoBuilderInterface`. Use
  `Spec\DataCodewordPositions\*` and `Spec\InfoBuilder\*`.
- The enums `Enums\Color`, `Direction`, `NumeralSystem` and `PowerOrder`, which nothing used.

### Changed
- The `with…()` methods are renamed `set…()`: they modify the object and return it, while `with…()` announces a modified
  copy. In the public API: `QrCodeGenerator::setData()`, `setErrorCorrectionLevel()` and `setOutputOptions()`,
  `QrCodeDecoder::setImage()` and `setBitMatrix()`. The internal classes follow the same rule. Behaviour unchanged.
- Exceptions `DataTooVoluminous`, `InvalidInput` and `MissingOption` are renamed `DataTooVoluminousException`,
  `InvalidInputException` and `MissingOptionException`, like the other exceptions of the library.
- `Common\BitMatrix` is `final`: it can no longer be extended nor mocked. Internal classes `BitStringFormatter`,
  `BottomLeftVersionInfoPositions` and `HorizontalFormatInfoPositions` are `final` too, and `BaseCodewordBlocks`, which
  is only extended, is `abstract`. A test checks that every class of `src/` is `final` or `abstract`.
- Internal: `BitString\BitStringAware` is renamed `BitStringAwareInterface`, `BaseVersionSelector`
  `AbstractVersionSelector` and `BaseCodewordBlocks` `AbstractCodewordBlocks`, like the other interfaces and abstract
  classes.

### Added
- `Exception\QrCodeExceptionInterface`, implemented by every exception of the library: catch it to handle them all. A
  test checks that every exception implements it.
- Security: `SECURITY.md` (2.x supported, private reporting through GitHub), Dependabot updates for the
  Composer dependencies and the GitHub Actions, and a `composer audit` step in CI. The actions are pinned to commit
  hashes.
- Tests: `RoundTripTest` writes texts of every data mode to PNG and JPEG files (quality down to 30) at the four error
  correction levels, through the API and through the console commands, decodes them and checks that the same text
  comes back. It runs in CI with the other tests.
- Dependabot does not propose the major versions of `symfony/console` and `phpunit/phpunit`, which require PHP 8.4.
- Development: PHP_CodeSniffer 4 (`squizlabs/php_codesniffer` `^4.0`) instead of 3.

## [1.4.1] - 2026-12-23

### Fixed
- Runtime dependencies: `monolog/monolog` and `guillaumetissier/maths` were required but never used. They are no
  longer installed. `psr/log` (`^2.0 || ^3.0`), whose interfaces the library implements, is now required directly
  instead of through Monolog. A project that uses Monolog without requiring it must now require it itself.

## [1.4.0] - 2026-12-23

### Added
- Decoding QR codes from photos, through the same `QrCodeDecoder::withImage()` and `app:decode-qrcode` (public API
  unchanged):
  - perspective: the module grid is sampled through a homography fitted, by least squares, on the finder patterns
    and the alignment patterns (`Decoder\SymbolDetector\PerspectiveTransform`, `AlignmentPatternFinder`); from
    version 7 the alignment patterns are found one after the other from the top left corner, each where the
    transform fitted on the previous ones puts it, and outliers are left out;
  - uneven lighting: when the global threshold fails, local thresholds computed on 8 x 8 pixel blocks
    (`Binarizer::binarizeLocally()`);
  - candidates: the decoder tries several module grids until one is a valid symbol (best triples of finder patterns,
    sizes read from the version information from version 7, from the timing patterns, or estimated, with and
    without the alignment patterns), at most 30 per black and white image;
  - large images: above 1600 pixels, the image is first decoded reduced to 1600 pixels, then at its full size.
- Measured on synthetic photos (versions 2, 4, 7 and 11, level M, 3 pixels per module or more at the near edge),
  these decode: the far edge 40 % shorter than the near one, also with a 30° rotation; lighting falling to 30 %
  across the image; a shadow halving the light; Gaussian blur (three passes of a 3 x 3 kernel); noise of ±30 grey levels; JPEG quality 40;
  and a combination of perspective, rotation, lighting, blur, noise and JPEG. A 12 megapixel photo decodes in about
  0.6 s (5 s when the symbol is too small for the reduced image, up to about 8 s without a symbol).
- Known limits: at 2.5 pixels per module, strong blur, the combination above and the strongest perspective fail;
  shadows darker than half the light with a sharp edge across the symbol fail; curved surfaces, several symbols in
  one image, mirrored symbols and Micro QR are not supported.

### Changed
- Internal: `FinderPatternFinder::find()` returns up to three ranked triples instead of one; patterns with a center
  run less than twice the others (alignment patterns) are rejected; `GridSampler::sample()` takes a
  `PerspectiveTransform`; `SymbolDetector::candidates()` yields the module grids to try.
- `app:generate-qrcode` and `app:decode-qrcode` are named with the `#[AsCommand]` attribute instead of the
  `$defaultName` property, deprecated since Symfony 6.1. They now show a description in `console.php list`.

### Fixed
- Development: the `post-install-cmd` script, which installs the `pre-commit` Git hook, sat outside `scripts` in
  `composer.json` and never ran. It is now a Composer script calling `scripts/install-git-hooks.php`, which keeps an
  existing hook and works without a Unix shell.

## [1.3.1] - 2026-12-23

### Fixed
- PNG, JPG and GIF output: dark modules were painted one pixel too wide and too high, overlapping the next light
  module (11 + 9 pixels instead of 10 + 10 at scale 10). `Image::paintRectangle()` now excludes its second corner,
  like the PDF canvas.

### Changed
- Internal: `FinderPatternFinder` scans the pixels in an internal `ScanDirection` enum (right, left, down, up)
  instead of `$dx`/`$dy` integers and a step sign. Behaviour unchanged.

## [1.3.0] - 2026-12-23

### Added
- Decoding a QR code from an image: `QrCodeDecoder::withImage()` takes the path of a PNG, JPEG, GIF, WebP or BMP file,
  or a `GdImage`. The image is converted to grayscale (`Decoder\ImageReader\ImageReader`, transparent pixels on
  white), then to black and white with Otsu's global threshold (`Binarizer`). `Decoder\SymbolDetector` finds the
  three finder patterns (ratio 1:1:3:1:1, checked across rows and columns), deduces the orientation and reads the
  size of the symbol from its timing patterns, then samples each module through the affine transform given by the
  finder pattern centers; the `BitMatrix` obtained is decoded as before. Clean images are supported: the symbol
  anywhere in the image, any colors with enough contrast, light on dark symbols, from 2 pixels per module, and any
  rotation in the image plane (reliable from 3 pixels per module with the quiet zone, 4 without). Photos
  (perspective, blur, uneven lighting) are not supported yet. Luminances are stored one byte per pixel, so that
  large scans fit in PHP's default memory limit.
- `app:decode-qrcode` command: `--in` image file, `--log` log level; prints the decoded text.
- `DecodingException::imageNotFound()`, `unreadableImage()` and `symbolNotFound()`.

### Changed
- The `composer.json` description mentions the decoder.

## [1.2.1] - 2026-12-18

### Fixed
- `composer.json` no longer declares `"version": "0.1.0"`: Packagist skipped every tag that did not match it, so no
  version after 0.1.0 was published. The version now comes from the Git tag only.

## [1.2.0] - 2026-12-18

### Added
- QR code decoder, first phase: `QrCodeDecoder::create()->withBitMatrix($bitMatrix)->decode()` reads a QR code back
  from the matrix of its modules and returns a `DecodedQrCode` (text in UTF-8, version, error correction level,
  mask, number of corrected codewords). `Decoder\BitMatrixReader` reads the version (from the size, checked
  against the version information from version 7), the format information (closest of the 32 valid ones, up to 3
  errors, from either copy), removes the mask and reads the codewords; `Decoder\Decoder` separates the blocks,
  corrects them with `ReedSolomon::decode()` and decodes the numeric, alphanumeric and byte segments, with the
  ECIs ISO/IEC 8859-1, UTF-8 and US-ASCII (bytes without ECI: UTF-8 when valid, else ISO/IEC 8859-1). Kanji,
  structured append and FNC1 are not supported yet. Errors throw the new `DecodingException`
  (`ExceptionCode::DECODING_FAILED`).
- `NonDataPositions::forVersion()`: all the positions that do not hold data in a symbol of a given version, and
  `NonDataPositions::count()`.
- `CharCountIndicator::bitLength()`: length of the character count indicator for a mode and a version.
- `Spec\AlphanumericCharset`: the 45 characters of the alphanumeric mode and their values, shared by the encoder
  and the decoder.

### Changed
- Classes shared by the generator and the decoder move to `Spec/`, generated QR codes are unchanged:
  `Generator\BitMatrixBuilder\DataCodewordPlacer\DataCodewordPositions` and its interface move to
  `Spec\DataCodewordPositions\`, `Generator\BitMatrixBuilder\InfoModules\Builder\FormatInfoBuilder` and
  `VersionInfoBuilder` and their interfaces (`Generator\BitMatrixBuilder\FormatInfoBuilderInterface`,
  `VersionInfoBuilderInterface`) move to `Spec\InfoBuilder\`.
- README: new "Backward compatibility" section, which defines the public API covered by Semantic Versioning;
  the other classes are internal.

### Deprecated
- The former names of the classes moved to `Spec/`: they remain as aliases that trigger an `E_USER_DEPRECATED`
  notice, and will be removed in 2.0.0.

## [1.1.0] - 2026-12-17

### Changed
- The error correction codewords are computed with the new `guillaumetissier/reed-solomon` library
  (`ReedSolomon::encode()` over GF(256), first consecutive root 0), which also provides the decoding the upcoming QR
  code decoder needs. `galois-fields` stays a direct dependency (BCH codes of the format and version information),
  now `^1.3.10` as required by `reed-solomon`. Generated QR codes are unchanged.

### Removed
- Internal classes of the generator replaced by `reed-solomon`: `GeneratorPolynomialFactory`,
  `GeneratorPolynomialFactoryInterface`, `Gf256BinomialGenerator`, `RemainderCalculator` and
  `RemainderCalculatorInterface` (namespace `Generator\Encoder\ErrorCorrectionCalculator`), and their tests.

## [1.0.0] - 2026-12-17

### Added
- Output to the console: without filename nor file type, the QR code is printed in the terminal, two modules per
  character (half blocks) so that it stays square, with its quiet zone and forced black on white colors, so that
  it can be scanned. `--out` of `app:generate-qrcode` becomes optional: without it, the QR code is printed in the
  console. `ConsolePainter` is rewritten for this purpose and created by `PainterFactory::createConsolePainter()`.

### Changed
- **Breaking:** `OutputOptions` without `filename` nor `fileType` no longer throws `InvalidOutputOptionsException`
  and means console output; `OutputOptionsInterface::isConsole()` and
  `PainterFactoryInterface::createConsolePainter()` are added.
- **Breaking:** new source layout, to prepare a QR code decoder. The generator moves to `Generator/`
  (`Encoder`, `BitMatrixBuilder`, `BitMatrixPainter`, `Commands`), and what ISO/IEC 18004 defines moves to
  `Spec/` (codeword blocks, data codeword counts, function pattern and information module positions,
  non-data positions, version information, dark module, masks), with `BitMatrix` in `Common/`. `Spec/` and
  the shared folders do not depend on `Generator/`. `QrCodeGenerator`, `Enums`, `Exception` and `Logger` keep
  their namespace; see "Upgrading from 0.x" in the README for the namespaces to update. Generated QR codes
  are unchanged.
- Tests: data providers are declared with the `#[DataProvider]` attribute instead of the `@dataProvider` annotation,
  deprecated in PHPUnit 11 and no longer supported in PHPUnit 12.

### Fixed
- README: the CLI options are `--txt`, `--out` and `--log` (not `--text`, `--output` and `--logLevel`), and the
  default scale is 10.
- Tests: `NumericLowVersionSelectorTest` declared the namespace `Encoder\DataAnalyser\Version\Selector`
  instead of `Guillaumetissier\QrCode\Tests\…`.

## [0.5.8] - 2026-12-15

### Fixed
- Byte mode data containing non-ASCII characters (`é`, `€`…) were written as UTF-8 bytes without saying so,
  while byte mode data are ISO/IEC 8859-1 by default (ISO/IEC 18004:2015 §7.4.2): readers following the
  standard showed `Ã©` instead of `é`. Such data now start with an ECI header declaring UTF-8 (ECI 26,
  12 bits), and the version is chosen so that these 12 bits fit. ASCII data are unchanged.

## [0.5.7] - 2026-12-15

### Fixed
- Masks were evaluated on a matrix without its format information, version information and dark module
  (ISO/IEC 18004:2015 §7.8.3), so the chosen mask was often not the one with the lowest penalty score
  (171 of 400 random messages). The version information and the dark module are now placed before
  masking, and the format information of each mask before its penalty score is calculated.

### Changed
- `BitMatrixMaskerInterface::withFormatInfoPlacer()`: called with each mask and the matrix masked with
  it, before its penalty score is calculated.

## [0.5.6] - 2026-12-15

### Fixed
- Mask penalty N3 (ISO/IEC 18004:2015 §7.8.3.1, table 11): `Ratio11311PatternInRowColCalculator`
  penalised the inverse pattern `0100010`, which the standard does not penalise, and the 1:1:3:1:1
  pattern `1011101` even without a light area. It now penalises `1011101` preceded or followed by
  4 light modules (modules outside the symbol are light), once per pattern. The chosen mask may change.

## [0.5.5] - 2026-12-15

### Fixed
- Alignment pattern positions (ISO/IEC 18004:2015 annex E): the second row/column coordinate was wrong
  for versions 28 (26, not 30), 29 (30, not 34), 31 (30, not 34), 32 (34, not 30), 33 (30, not 34)
  and 34 (34, not 30), so these symbols could not be read.
- Tests: `AlignmentPatternCenterPositionsTest` now fails on missing or extra positions.

## [0.5.4] - 2026-12-15

### Fixed
- Versions 23 to 40 could not be generated: the error correction block structures of these versions
  (ISO/IEC 18004:2015 table 9) were missing, so data needing a version above 22 failed with a
  "class not found" error. `V23CodewordBlocks` to `V40CodewordBlocks` are added.

## [0.5.3] - 2026-12-15

### Fixed
- The dark module (column 8, row size-8, ISO/IEC 18004:2015 §7.9.1) was never placed: `BitMatrixBuilder`
  passed the `DarkModule` object instead of its bit string, so the placer skipped it and the module was
  left unset.

## [0.5.2] - 2026-12-15

### Added
- GitHub Actions workflow running PHPUnit (PHP 8.2 to 8.5, highest and lowest dependencies),
  PHPStan and PHP_CodeSniffer on every pull request and on pushes to `main`.

### Fixed
- Format information bits were placed in reverse order (ISO/IEC 18004:2015 §7.9.1): the most
  significant bit (bit 14) now goes in row 8, column 0 and in column 8, row size-1, and bit 0 in
  column 8, row 0 and in row 8, column size-1. Decoders read a wrong error correction level and mask.
- Version information bits were placed in reverse order (ISO/IEC 18004:2015 §7.10): bit 0 now goes
  in row 0, column size-11 (top-right block) and in column 0, row size-11 (bottom-left block), and
  bit 17 in row 5, column size-9 and in column 5, row size-9.
- The bottom-left version information block was placed for versions 1 to 6 too (an enum compared
  with `<`, which is always false); it is now placed from version 7 only.
- Tests: `HorizontalFormatInfoPositionsTest` tested `HorizontalTimingPatternPositions` instead of
  `HorizontalFormatInfoPositions`.
- Tests: PHPStan errors (mocks typed as `Interface&MockObject`, `BitMatrixMaskerTest::createMasker()`
  now injects the logger it is given) and lines longer than 120 characters (PSR-12).

## [0.5.1] - 2026-12-15

### Fixed
- Minimum versions of the dependencies: `guillaumetissier/bit-string` `^1.0` → `^1.5` and
  `guillaumetissier/galois-fields` `^1.0` → `^1.3.1`. The older versions lack classes and methods
  used by qrcode (`BitsConverter`, `BitString::pad()`, `PolynomialImmutable`, `PolynomialConverter`…)
  or call PHP 8.4 functions, so Composer could install versions that crash.

## [0.5.0] - 2026-12-15

### Changed
- PDF output no longer depends on TCPDF: `PdfDocument` writes the PDF itself (one page made of
  filled rectangles). TCPDF 7 ships no fonts and fails with `unable to read file: helvetica.json`
  unless every project installing qrcode generates them after each `composer install`.
- `PdfDocument::render()` returns the PDF document as a string, and `PdfDocument::width()` /
  `PdfDocument::height()` the page size in millimetres.

### Fixed
- `PdfDocumentPainter` gave the module size instead of the opposite corner to `paintRectangle()`,
  which drew wrong rectangles.
- `PdfDocumentPainter` used the scale (10 by default) as the module size in millimetres, so that even
  a version 1 symbol overflowed the page: the module size is now reduced so that the symbol fits in
  the page with a 10 mm margin, and the symbol is centred.
- `PdfDocumentPainter::withScale()` rejects a scale lower than 1, as `ImagePainter` does.

### Removed
- Dependency on `tecnickcom/tcpdf`.
- `PdfDocument::getPdf()`, which returned the underlying `TCPDF` instance.

## [0.4.0] - 2026-12-15

### Changed
- `tecnickcom/tcpdf` upgraded from `^6.8` to `^7.0`: every 6.x version is affected by the security
  advisory PKSA-2q83-1815-s24b (GHSA-w76r-cf73-c2vx, SSRF through HTTP redirects) and is refused by
  recent Composer versions, which made the package impossible to install.
- PHP 8.2 or later is now required (TCPDF 7 no longer supports PHP 8.1).

## [0.3.4] - 2026-12-15

### Fixed
- Removed the QR Code Model 1 extension patterns (bottom, right and bottom-right), which are not
  part of ISO/IEC 18004:2015: they overwrote data modules and truncated the last codewords.
- Remainder bits: the data modules left after the last codeword are now set to 0
  (ISO/IEC 18004:2015 §7.7.3) instead of raising an out-of-bounds error (versions 2-6 and 14-34).
- The data codeword placer now raises `DataTooVoluminous` instead of silently dropping bits
  when the matrix has fewer data modules than data bits.

### Removed
- `FunctionPatternType::BOTTOM_EXTENSION_PATTERNS`, `BOTTOM_RIGHT_EXTENSION_PATTERNS` and
  `RIGHT_EXTENSION_PATTERNS`, with their placers and position classes.

## [0.3.3] - 2026-12-15

### Fixed
- Reed-Solomon error correction codewords: the data polynomial is now multiplied by x^n before
  being divided by the generator polynomial (ISO/IEC 18004:2015 §7.5.2), and the remainder always
  yields n codewords, even when its leading coefficients are zero.
