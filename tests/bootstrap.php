<?php

/**
 * Unit-test bootstrap for the framework-free classes (signer, sections).
 * The parts that need CodeIgniter (services, model events, the spark
 * command) are covered by the end-to-end run described in README.md.
 */

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'LivingWeb\\CodeIgniter\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = dirname(__DIR__).'/src/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
