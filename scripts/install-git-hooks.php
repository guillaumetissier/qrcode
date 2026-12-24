<?php

/**
 * Installs the Git hooks of the project in a local clone: run it once with "composer install-hooks".
 * An existing hook is kept, and nothing is done outside a Git working copy.
 */

declare(strict_types=1);

$hooksDirectory = __DIR__ . '/../.git/hooks';
if (!is_dir($hooksDirectory)) {
    echo "No .git/hooks directory: Git hooks not installed.\n";
    exit(0);
}

foreach (['pre-commit'] as $hook) {
    $target = "$hooksDirectory/$hook";
    if (file_exists($target)) {
        echo "Git hook $hook already exists: kept.\n";
        continue;
    }
    if (!copy(__DIR__ . "/$hook", $target) || !chmod($target, 0755)) {
        fwrite(STDERR, "Git hook $hook could not be installed.\n");
        exit(1);
    }
    echo "Git hook $hook installed.\n";
}
