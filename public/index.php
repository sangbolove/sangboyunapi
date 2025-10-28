<?php

declare(strict_types=1);

$container = require __DIR__ . '/../src/bootstrap.php';

/** @var App\Repository\ReminderRepository $repository */
$repository = $container['reminderRepository'];

$statusFilter = isset($_GET['status']) ? strtolower((string) $_GET['status']) : null;
$validStatuses = ['pending', 'sent', 'partial', 'failed'];
if ($statusFilter && !in_array($statusFilter, $validStatuses, true)) {
    http_response_code(400);
    echo 'Invalid status filter.';
    exit;
}

$reminders = $repository->all($statusFilter);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatDate(?\DateTimeImmutable $date): string
{
    return $date ? $date->format('Y-m-d H:i:s') : '-';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSL Reminder Center</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; color: #333; }
        h1 { margin-bottom: 0.5rem; }
        table { border-collapse: collapse; width: 100%; margin-top: 1.5rem; }
        th, td { border: 1px solid #ccc; padding: 0.75rem; text-align: left; }
        th { background: #f5f5f5; }
        tr:nth-child(even) { background: #fafafa; }
        .filters { margin-top: 1rem; }
        .status-badge { padding: 0.25rem 0.5rem; border-radius: 4px; color: #fff; font-size: 0.85rem; }
        .status-pending { background: #777; }
        .status-sent { background: #2e7d32; }
        .status-partial { background: #f9a825; }
        .status-failed { background: #c62828; }
        .empty { margin-top: 2rem; font-style: italic; }
    </style>
</head>
<body>
    <h1>SSL Certificate Reminder Center</h1>
    <p>Monitor upcoming certificate expirations and notification history.</p>

    <div class="filters">
        <strong>Filter by status:</strong>
        <?php foreach (['' => 'All'] + array_combine($validStatuses, array_map('ucfirst', $validStatuses)) as $status => $label): ?>
            <?php if ($status === ''): ?>
                <a href="?"<?= $statusFilter === null ? ' style="font-weight:bold;"' : '' ?>><?= h($label) ?></a>
            <?php else: ?>
                <a href="?status=<?= h($status) ?>"<?= $statusFilter === $status ? ' style="font-weight:bold;"' : '' ?>><?= h($label) ?></a>
            <?php endif; ?>
            &nbsp;
        <?php endforeach; ?>
    </div>

    <?php if (empty($reminders)): ?>
        <p class="empty">No reminders found.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Domain</th>
                    <th>Display Name</th>
                    <th>Port</th>
                    <th>Expiry Date</th>
                    <th>Days Remaining</th>
                    <th>Threshold</th>
                    <th>Status</th>
                    <th>Message</th>
                    <th>Created</th>
                    <th>Updated</th>
                    <th>Sent</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($reminders as $reminder): ?>
                <tr>
                    <td><?= h($reminder['domain']) ?></td>
                    <td><?= h($reminder['name'] ?? '-') ?></td>
                    <td><?= h((string) $reminder['port']) ?></td>
                    <td><?= h($reminder['expiry_date']->format('Y-m-d H:i:s')) ?></td>
                    <td><?= h((string) $reminder['days_until_expiry']) ?></td>
                    <td><?= h((string) $reminder['threshold_days']) ?> days</td>
                    <td>
                        <span class="status-badge status-<?= h($reminder['status']) ?>"><?= h(ucfirst($reminder['status'])) ?></span>
                    </td>
                    <td><?= h($reminder['message'] ?? '-') ?></td>
                    <td><?= h(formatDate($reminder['created_at'])) ?></td>
                    <td><?= h(formatDate($reminder['updated_at'])) ?></td>
                    <td><?= h(formatDate($reminder['sent_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
