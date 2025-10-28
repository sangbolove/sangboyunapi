<?php

namespace App\Service;

use DateTimeImmutable;

class NotificationService
{
    private string $fromEmail;
    private string $logFile;

    public function __construct(string $fromEmail, string $logFile)
    {
        $this->fromEmail = $fromEmail;
        $this->logFile = $logFile;

        $directory = dirname($logFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }

    /**
     * @param array{id?:int,domain:string,port:int,name:?string,threshold_days:int,expiry_date:DateTimeImmutable,days_until_expiry:int,email_recipients:array} $reminder
     */
    public function send(array $reminder): array
    {
        $recipients = $reminder['email_recipients'] ?? [];
        if (empty($recipients)) {
            return [
                'status' => 'skipped',
                'message' => 'No email recipients configured.',
            ];
        }

        $subject = $this->buildSubject($reminder);

        $body = $this->buildBody($reminder);
        $headers = [
            'From: ' . $this->fromEmail,
            'Content-Type: text/plain; charset=UTF-8',
        ];

        $failed = [];
        foreach ($recipients as $recipient) {
            $sent = @mail($recipient, $subject, $body, implode("\r\n", $headers));
            if ($sent === false) {
                $failed[] = $recipient;
            }
        }

        $status = 'sent';
        $message = 'Email sent successfully.';
        if (!empty($failed)) {
            if (count($failed) === count($recipients)) {
                $status = 'failed';
                $message = 'Failed to send reminder email to all recipients.';
            } else {
                $status = 'partial';
                $message = sprintf('Failed to send reminder to: %s', implode(', ', $failed));
            }
        }

        $this->logDispatch($recipients, $subject, $body, $status, $failed);

        return [
            'status' => $status,
            'message' => $message,
        ];
    }

    private function buildBody(array $reminder): string
    {
        $days = (int) $reminder['days_until_expiry'];
        $lines = [
            sprintf('SSL certificate reminder for %s', $reminder['domain']),
            '',
            sprintf('Display name: %s', $reminder['name'] ?? '-'),
            sprintf('Port: %d', $reminder['port']),
            sprintf('Expiry date: %s', $reminder['expiry_date']->format('Y-m-d H:i:s T')),
            sprintf('Time until expiry: %s', $this->describeInterval($days)),
            sprintf('Raw days remaining: %d', $days),
            sprintf('Reminder threshold: %d days', $reminder['threshold_days']),
            '',
            'Please take the necessary action to renew or replace the certificate as soon as possible.',
        ];

        return implode("\n", $lines);
    }

    private function buildSubject(array $reminder): string
    {
        $days = (int) $reminder['days_until_expiry'];
        $domain = $reminder['domain'];

        if ($days > 0) {
            return sprintf('[SSL Reminder] %s expires in %d day%s', $domain, $days, $days === 1 ? '' : 's');
        }

        if ($days === 0) {
            return sprintf('[SSL Reminder] %s expires today', $domain);
        }

        $daysAgo = abs($days);
        return sprintf('[SSL Reminder] %s expired %d day%s ago', $domain, $daysAgo, $daysAgo === 1 ? '' : 's');
    }

    private function describeInterval(int $days): string
    {
        if ($days > 0) {
            return sprintf('%d day%s remaining', $days, $days === 1 ? '' : 's');
        }

        if ($days === 0) {
            return 'expires today';
        }

        $daysAgo = abs($days);
        return sprintf('expired %d day%s ago', $daysAgo, $daysAgo === 1 ? '' : 's');
    }

    private function logDispatch(array $recipients, string $subject, string $body, string $status, array $failed): void
    {
        $log = sprintf(
            "[%s] SSL reminder email dispatched\nRecipients: %s\nSubject: %s\nStatus: %s\nFailed recipients: %s\n\nBody:\n%s\n------------------------------\n\n",
            (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
            implode(', ', $recipients),
            $subject,
            $status,
            empty($failed) ? '-' : implode(', ', $failed),
            $body
        );

        file_put_contents($this->logFile, $log, FILE_APPEND);
    }
}
