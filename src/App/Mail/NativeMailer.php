<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Config;

final class NativeMailer implements MailerInterface
{
    private string $fromAddress;
    private string $fromName;
    private string $logPath;

    public function __construct()
    {
        $this->fromAddress = Config::get('mail.from_address', 'no-reply@example.com');
        $this->fromName = Config::get('mail.from_name', 'Security Team');
        $this->logPath = Config::get('mail.log_path', sys_get_temp_dir() . '/mail.log');
    }

    public function send(string $to, string $subject, string $body): void
    {
        $headers = [
            'From' => sprintf('%s <%s>', $this->fromName, $this->fromAddress),
            'Content-Type' => 'text/plain; charset=UTF-8',
        ];

        $headerString = '';
        foreach ($headers as $key => $value) {
            $headerString .= $key . ': ' . $value . "\r\n";
        }

        $success = @mail($to, $subject, $body, $headerString);

        if (!$success) {
            $this->logMail($to, $subject, $body);
        }
    }

    private function logMail(string $to, string $subject, string $body): void
    {
        $directory = dirname($this->logPath);
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            return;
        }

        $entry = sprintf(
            "[%s] To: %s\nSubject: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $to,
            $subject,
            $body
        );

        file_put_contents($this->logPath, $entry, FILE_APPEND);
    }
}
