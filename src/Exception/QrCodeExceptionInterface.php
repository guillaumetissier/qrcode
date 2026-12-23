<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Exception;

use Throwable;

/**
 * Implemented by every exception of this library: catch it to handle them all.
 */
interface QrCodeExceptionInterface extends Throwable
{
}
