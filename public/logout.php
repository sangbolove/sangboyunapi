<?php

declare(strict_types=1);

use App\Support\Flash;
use App\Support\UrlGenerator;

require __DIR__ . '/../src/bootstrap.php';

session_unset();
session_regenerate_id(true);

Flash::add('success', '已退出登录。');
header('Location: ' . UrlGenerator::route('index.php'));
exit;
