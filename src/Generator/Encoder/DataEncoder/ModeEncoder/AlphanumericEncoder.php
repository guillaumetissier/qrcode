<?php

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\Encoder\DataEncoder\ModeEncoder;

use Guillaumetissier\BitString\BitString;
use Guillaumetissier\BitString\BitStringInterface;
use Guillaumetissier\QrCode\Exception\MissingInfoException;
use Guillaumetissier\QrCode\Spec\AlphanumericCharset;

final class AlphanumericEncoder extends AbstractModeEncoder
{
    /**
     * @throws MissingInfoException
     */
    public function encode(): BitStringInterface
    {
        if ($this->data === null) {
            throw MissingInfoException::missingInfo('data', self::class);
        }

        $dataBitString = BitString::empty();
        $length = strlen($this->data);

        $this->logger?->input("{$this->data} (length: {$length})", ['class' => self::class]);

        for ($i = 0; $i < $length; $i += 2) {
            $chunk = substr($this->data, $i, 2);
            if (strlen($chunk) == 2) {
                $value = (int) AlphanumericCharset::valueOf($chunk[0]) * AlphanumericCharset::size()
                    + (int) AlphanumericCharset::valueOf($chunk[1]);
                $dataBitString->append(str_pad(decbin($value), 11, '0', STR_PAD_LEFT));
            } else {
                $value = (int) AlphanumericCharset::valueOf($chunk[0]);
                $dataBitString->append(str_pad(decbin($value), 6, '0', STR_PAD_LEFT));
            }
        }

        $this->logger?->output($dataBitString, ['class' => self::class]);

        return $dataBitString;
    }
}
