<?php

declare(strict_types=1);

namespace App\Services;

use App\Mail\MailerInterface;
use App\Mail\NativeMailer;
use App\Repositories\PasswordResetRepository;
use App\Repositories\UserRepository;
use App\Support\Config;

final class PasswordResetService
{
    private UserRepository $users;
    private PasswordResetRepository $resets;
    private MailerInterface $mailer;
    private int $tokenLifetimeMinutes;

    public function __construct(?MailerInterface $mailer = null)
    {
        $this->users = new UserRepository();
        $this->resets = new PasswordResetRepository();
        $this->mailer = $mailer ?? new NativeMailer();
        $this->tokenLifetimeMinutes = (int) Config::get('password_reset.token_lifetime_minutes', 30);
    }

    public function sendResetLink(string $email, string $resetPageUrl): PasswordResetResult
    {
        $user = $this->users->findByEmail($email);

        if ($user === null) {
            // Avoid leaking account existence; pretend success.
            return PasswordResetResult::success('如果该邮箱存在于系统中，我们已发送重置链接。');
        }

        $this->resets->invalidateExistingTokens((int) $user['id']);

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = time() + ($this->tokenLifetimeMinutes * 60);

        $this->resets->create((int) $user['id'], $tokenHash, $expiresAt);

        $link = rtrim($resetPageUrl, '/') . '?token=' . $token;
        $expiresAtFormatted = date('Y-m-d H:i:s', $expiresAt);

        $body = <<<MAIL
您好，

我们收到了您的密码重置请求。如果是您本人发起，请点击以下链接设置新密码：
{$link}

该链接将于 {$expiresAtFormatted} 过期，并且仅可使用一次。

如果您没有发起此请求，请忽略本邮件。
MAIL;

        $this->mailer->send($user['email'], '密码重置请求', $body);

        return PasswordResetResult::success('如果该邮箱存在于系统中，我们已发送重置链接。');
    }

    public function verifyToken(string $token): ?PasswordResetToken
    {
        $tokenHash = hash('sha256', $token);
        $reset = $this->resets->findValidByTokenHash($tokenHash);

        if ($reset === null) {
            return null;
        }

        $user = $this->users->findById((int) $reset['user_id']);

        if ($user === null) {
            return null;
        }

        return new PasswordResetToken(
            (int) $reset['id'],
            (int) $user['id'],
            $token,
            (int) $reset['expires_at']
        );
    }

    public function resetPassword(string $token, string $newPassword): PasswordResetResult
    {
        $tokenModel = $this->verifyToken($token);

        if ($tokenModel === null) {
            return PasswordResetResult::failure('重置令牌无效或已过期。');
        }

        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->users->updatePassword($tokenModel->getUserId(), $passwordHash);
        $this->resets->markAsUsed($tokenModel->getId());

        return PasswordResetResult::success('密码已成功更新。');
    }
}
