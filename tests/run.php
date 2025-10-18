<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/Feature/InstallEnvironmentPageTest.php';

use Tests\Feature\InstallEnvironmentPageTest;

$test = new InstallEnvironmentPageTest();

try {
    $test->run();
    fwrite(STDOUT, "All feature tests passed.\n");
    exit(0);
} catch (\Throwable $throwable) {
    fwrite(STDERR, 'Test failure: ' . $throwable->getMessage() . PHP_EOL);
    exit(1);
}
