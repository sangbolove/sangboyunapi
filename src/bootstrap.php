<?php

declare(strict_types=1);

use App\Support\Config;

require_once __DIR__ . '/autoload.php';

session_start();

Config::load(__DIR__ . '/../config/app.php');

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);
