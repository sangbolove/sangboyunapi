<?php

declare(strict_types=1);

/**
 * Collect form values, validate them, and return both the cleaned values and any validation errors.
 *
 * @param array<string, mixed> $input
 * @return array{
 *     values: array{nickname: string, email: string},
 *     errors: array<string, array<int, string>>,
 *     password: string,
 *     password_confirmation: string
 * }
 */
function collect_admin_form_state(array $input): array
{
    $values = [
        'nickname' => trim((string)($input['nickname'] ?? '')),
        'email' => trim((string)($input['email'] ?? '')),
    ];

    $password = (string)($input['password'] ?? '');
    $confirmPassword = (string)($input['password_confirmation'] ?? '');

    $errors = [];

    if ($values['nickname'] === '') {
        $errors['nickname'][] = '昵称不能为空';
    } elseif (string_length($values['nickname']) > 64) {
        $errors['nickname'][] = '昵称长度不能超过 64 个字符';
    }

    if ($values['email'] === '') {
        $errors['email'][] = '邮箱不能为空';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'][] = '邮箱格式不正确';
    }

    if ($password === '') {
        $errors['password'][] = '密码不能为空';
    } else {
        $passwordErrors = validate_password_strength($password);
        if (!empty($passwordErrors)) {
            foreach ($passwordErrors as $error) {
                $errors['password'][] = $error;
            }
        }
    }

    if ($confirmPassword === '') {
        $errors['password_confirmation'][] = '请再次输入密码确认';
    } elseif ($password !== $confirmPassword) {
        $errors['password_confirmation'][] = '两次输入的密码不一致';
    }

    return [
        'values' => $values,
        'errors' => $errors,
        'password' => $password,
        'password_confirmation' => $confirmPassword,
    ];
}

/**
 * Validate password strength requirements.
 *
 * @return string[]
 */
function validate_password_strength(string $password): array
{
    $errors = [];

    if (string_length($password) < 12) {
        $errors[] = '密码长度至少需要 12 个字符';
    }

    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = '密码需要包含至少一个大写字母';
    }

    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = '密码需要包含至少一个小写字母';
    }

    if (!preg_match('/\d/', $password)) {
        $errors[] = '密码需要包含至少一个数字';
    }

    if (!preg_match('/[^A-Za-z0-9]/', $password)) {
        $errors[] = '密码需要包含至少一个符号';
    }

    return $errors;
}

function sanitize(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * @param array{nickname: string, email: string, password_hash: string, stored_at: string} $adminData
 */
function store_admin_session(array $adminData): void
{
    $_SESSION['installer_admin'] = $adminData;
}

/**
 * @return array{nickname: string, email: string, password_hash: string, stored_at: string}|null
 */
function get_admin_session(): ?array
{
    $admin = $_SESSION['installer_admin'] ?? null;

    if (!is_array($admin)) {
        return null;
    }

    $requiredKeys = ['nickname', 'email', 'password_hash', 'stored_at'];
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $admin) || !is_string($admin[$key])) {
            return null;
        }
    }

    return [
        'nickname' => $admin['nickname'],
        'email' => $admin['email'],
        'password_hash' => $admin['password_hash'],
        'stored_at' => $admin['stored_at'],
    ];
}

function string_length(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    return strlen($value);
}
