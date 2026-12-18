<?php

/**
 * Alias kept for backward compatibility: the class moved to Spec/ in 1.2.0.
 *
 * @deprecated since 1.2.0, will be removed in 2.0.0. Use instead:
 *             \Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilderInterface
 */

declare(strict_types=1);

namespace Guillaumetissier\QrCode\Generator\BitMatrixBuilder;

use Guillaumetissier\QrCode\Spec\InfoBuilder\VersionInfoBuilderInterface as Replacement;

@trigger_error(
    sprintf(
        'Since guillaumetissier/qrcode 1.2.0: "%s" is deprecated, use "%s" instead.',
        __NAMESPACE__ . '\VersionInfoBuilderInterface',
        Replacement::class
    ),
    E_USER_DEPRECATED
);

class_alias(Replacement::class, __NAMESPACE__ . '\VersionInfoBuilderInterface');
