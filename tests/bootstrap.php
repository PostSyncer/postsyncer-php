<?php

declare(strict_types=1);

$vendorAutoload = __DIR__.'/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require $vendorAutoload;

    return;
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'PostSyncer\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $path = __DIR__.'/../src/'.str_replace('\\', '/', $relative).'.php';
    if (file_exists($path)) {
        require $path;
    }
});
