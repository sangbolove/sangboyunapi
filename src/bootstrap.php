<?php

use App\Config\Config;
use App\Database\Connection;
use App\Repository\ReminderRepository;
use App\Service\CertificateService;
use App\Service\NotificationService;
use App\Service\ReminderService;

require __DIR__ . '/autoload.php';

$config = Config::load();
$connection = Connection::fromConfig($config);
$reminderRepository = new ReminderRepository($connection);
$certificateService = new CertificateService();
$notificationService = new NotificationService(
    $config['notification']['from_email'] ?? 'no-reply@example.com',
    $config['notification']['log_file'] ?? __DIR__ . '/../data/notifications.log'
);
$reminderService = new ReminderService($reminderRepository, $certificateService, $notificationService);

return [
    'config' => $config,
    'connection' => $connection,
    'reminderRepository' => $reminderRepository,
    'certificateService' => $certificateService,
    'notificationService' => $notificationService,
    'reminderService' => $reminderService,
];
