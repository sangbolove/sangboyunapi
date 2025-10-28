<?php

declare(strict_types=1);

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;
use Illuminate\Database\Schema\Blueprint;

require __DIR__ . '/vendor/autoload.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$capsule = new Capsule();

$databaseDirectory = __DIR__ . '/database';
if (!is_dir($databaseDirectory)) {
    mkdir($databaseDirectory, 0775, true);
}

$databasePath = $databaseDirectory . '/database.sqlite';
if (!file_exists($databasePath)) {
    touch($databasePath);
}

$capsule->addConnection([
    'driver' => 'sqlite',
    'database' => $databasePath,
    'prefix' => '',
]);

$capsule->setEventDispatcher(new Dispatcher(new Container()));
$capsule->setAsGlobal();
$capsule->bootEloquent();

if (!Capsule::schema()->hasTable('categories')) {
    Capsule::schema()->create('categories', function (Blueprint $table): void {
        $table->bigIncrements('id');
        $table->string('name');
        $table->text('description')->nullable();
        $table->timestamps();
    });
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validate_csrf(string $token): void
{
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        echo '<h1>Invalid CSRF token.</h1>';
        exit;
    }
}

function flash(string $key, string $message): void
{
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string
{
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }

    $message = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);

    return $message;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}
