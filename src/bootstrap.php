<?php

declare(strict_types=1);

function loadTrackerClass(string $class): void
{
    $prefix = 'Tracker\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . substr($class, strlen($prefix)) . '.php';
    if (is_file($file)) {
        require $file;
    }
}

spl_autoload_register('loadTrackerClass');
date_default_timezone_set('UTC');
