<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Exception;

final class DataTooVoluminousException extends \Exception implements QrCodeExceptionInterface
{
    public function __construct()
    {
        parent::__construct("Data too voluminous. It cannot be encoded.", ExceptionCode::DATA_TOO_VOLUMINOUS->value);
    }
}
