<?php

declare(strict_types=1);

use RuntimeException;
use Throwable;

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

/**
 * @param array<string, mixed> $input
 * @param array<string, mixed> $existing
 * @return array{
 *     values: array{system_name: string, icp: string, theme_color: string, logo_path: ?string},
 *     errors: array<string, array<int, string>>
 * }
 */
function collect_preferences_form_state(array $input, array $existing = []): array
{
    $values = [
        'system_name' => trim((string)($input['system_name'] ?? '')),
        'icp' => trim((string)($input['icp'] ?? '')),
        'theme_color' => trim((string)($input['theme_color'] ?? '#2563eb')),
        'logo_path' => isset($existing['logo_path']) && is_string($existing['logo_path']) ? trim($existing['logo_path']) : null,
    ];

    $errors = [];

    if ($values['system_name'] === '') {
        $errors['system_name'][] = '系统名称不能为空';
    } elseif (string_length($values['system_name']) > 120) {
        $errors['system_name'][] = '系统名称不能超过 120 个字符';
    }

    if ($values['icp'] !== '' && string_length($values['icp']) > 64) {
        $errors['icp'][] = '备案号长度不能超过 64 个字符';
    }

    if ($values['theme_color'] === '') {
        $errors['theme_color'][] = '主题色不能为空';
    } elseif (!preg_match('/^#[0-9A-Fa-f]{6}$/', $values['theme_color'])) {
        $errors['theme_color'][] = '主题色必须为 6 位十六进制颜色，例如 #2563EB';
    }

    return [
        'values' => $values,
        'errors' => $errors,
    ];
}

/**
 * @param array{system_name: string, icp: string, theme_color: string, logo_path: ?string, stored_at?: string} $preferences
 */
function store_preferences_session(array $preferences): void
{
    $_SESSION['installer_preferences'] = [
        'system_name' => $preferences['system_name'],
        'icp' => $preferences['icp'],
        'theme_color' => $preferences['theme_color'],
        'logo_path' => $preferences['logo_path'] ?? null,
        'stored_at' => $preferences['stored_at'] ?? date('c'),
    ];
}

/**
 * @return array{system_name: string, icp: string, theme_color: string, logo_path: ?string, stored_at: string}|null
 */
function get_preferences_session(): ?array
{
    $preferences = $_SESSION['installer_preferences'] ?? null;
    if (!is_array($preferences)) {
        return null;
    }

    $systemName = $preferences['system_name'] ?? null;
    $icp = $preferences['icp'] ?? null;
    $themeColor = $preferences['theme_color'] ?? null;
    $logoPath = $preferences['logo_path'] ?? null;
    $storedAt = $preferences['stored_at'] ?? '';

    if (!is_string($systemName) || !is_string($icp) || !is_string($themeColor)) {
        return null;
    }

    if ($logoPath !== null && !is_string($logoPath)) {
        $logoPath = null;
    }

    if (!is_string($storedAt) || $storedAt === '') {
        $storedAt = date('c');
    }

    return [
        'system_name' => $systemName,
        'icp' => $icp,
        'theme_color' => $themeColor,
        'logo_path' => $logoPath,
        'stored_at' => $storedAt,
    ];
}

/**
 * @param array{error?: int, name?: string, size?: int, tmp_name?: string, type?: string}|null $file
 * @return array{path: ?string, error: ?string}
 */
function process_logo_upload(?array $file): array
{
    if ($file === null) {
        return ['path' => null, 'error' => null];
    }

    $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['path' => null, 'error' => null];
    }

    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['path' => null, 'error' => upload_error_message($errorCode)];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return ['path' => null, 'error' => 'LOGO 文件无效'];
    }

    if ($size > 400 * 1024) {
        return ['path' => null, 'error' => 'LOGO 文件大小不能超过 400KB'];
    }

    $tmpName = $file['tmp_name'] ?? '';
    if (!is_string($tmpName) || $tmpName === '' || (!is_uploaded_file($tmpName) && !is_file($tmpName))) {
        return ['path' => null, 'error' => 'LOGO 文件校验失败，请重新上传'];
    }

    $mime = detect_mime_type($tmpName);
    if ($mime === null) {
        $originalName = (string)($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $extensionMap = [
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
        ];
        $mime = $extensionMap[$extension] ?? null;
    }

    $allowedMime = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];

    if ($mime === null || !array_key_exists($mime, $allowedMime)) {
        return ['path' => null, 'error' => 'LOGO 文件仅支持 PNG、JPG、GIF、WEBP 或 SVG 格式'];
    }

    $uploadsDir = get_uploads_directory();
    $extension = $allowedMime[$mime];
    $filename = uniqid('logo_', true) . '.' . $extension;
    $destination = $uploadsDir . DIRECTORY_SEPARATOR . $filename;

    $moved = move_uploaded_file($tmpName, $destination);
    if (!$moved) {
        $moved = @rename($tmpName, $destination);
    }

    if (!$moved) {
        return ['path' => null, 'error' => 'LOGO 文件保存失败，请检查目录权限'];
    }

    @chmod($destination, 0664);

    return ['path' => 'uploads/' . $filename, 'error' => null];
}

function upload_error_message(int $errorCode): string
{
    return match ($errorCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'LOGO 文件大小超过限制（最大 400KB）',
        UPLOAD_ERR_PARTIAL => 'LOGO 文件上传不完整，请重试',
        UPLOAD_ERR_NO_TMP_DIR => '服务器临时目录缺失，无法上传 LOGO',
        UPLOAD_ERR_CANT_WRITE => 'LOGO 文件写入失败，请检查目录权限',
        UPLOAD_ERR_EXTENSION => 'LOGO 文件因服务器限制无法上传',
        default => 'LOGO 上传失败，请重试',
    };
}

function detect_mime_type(string $filePath): ?string
{
    if (!is_file($filePath)) {
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        return null;
    }

    $mime = finfo_file($finfo, $filePath);
    finfo_close($finfo);

    if ($mime === false) {
        return null;
    }

    return $mime;
}

function get_uploads_directory(): string
{
    $uploadsDir = dirname(__DIR__) . '/public/uploads';
    if (!is_dir($uploadsDir)) {
        if (!mkdir($uploadsDir, 0775, true) && !is_dir($uploadsDir)) {
            throw new RuntimeException('无法创建 uploads 目录');
        }
    }

    return $uploadsDir;
}

function delete_uploaded_logo(?string $relativePath): void
{
    if ($relativePath === null || $relativePath === '') {
        return;
    }

    $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));
    if ($normalized === '' || str_contains($normalized, '..') || !str_starts_with($normalized, 'uploads/')) {
        return;
    }

    $fullPath = dirname(__DIR__) . '/public/' . $normalized;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}

function get_storage_directory(bool $ensureExists = true): string
{
    $storageDir = dirname(__DIR__) . '/storage';
    if ($ensureExists && !is_dir($storageDir)) {
        if (!mkdir($storageDir, 0775, true) && !is_dir($storageDir)) {
            throw new RuntimeException('无法创建 storage 目录');
        }
    }

    return $storageDir;
}

function get_install_flag_path(): string
{
    return get_storage_directory(false) . '/install.lock';
}

function is_installed(): bool
{
    $flagPath = get_install_flag_path();

    return is_file($flagPath);
}

function mark_installed(): void
{
    $flagPath = get_install_flag_path();
    $directory = dirname($flagPath);
    if (!is_dir($directory)) {
        if (!mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('无法创建安装标记目录');
        }
    }

    $content = 'installed_at=' . date('c');
    if (file_put_contents($flagPath, $content, LOCK_EX) === false) {
        throw new RuntimeException('写入安装完成标记失败');
    }
}

/**
 * @param array{nickname: string, email: string, password_hash: string, stored_at: string} $admin
 * @param array{system_name: string, icp: string, theme_color: string, logo_path: ?string, stored_at: string} $preferences
 * @return array{success: bool, message: string}
 */
function finalize_installation(array $admin, array $preferences): array
{
    try {
        $storageDir = get_storage_directory();
        $storePath = $storageDir . '/installation_store.json';
        $store = [];

        if (is_file($storePath)) {
            $decoded = json_decode((string)file_get_contents($storePath), true);
            if (is_array($decoded)) {
                $store = $decoded;
            }
        }

        if (!isset($store['migrations']) || !is_array($store['migrations'])) {
            $store['migrations'] = [];
        }

        if (!in_array('core_schema', $store['migrations'], true)) {
            $store['migrations'][] = 'core_schema';
        }

        if (!isset($store['admins']) || !is_array($store['admins'])) {
            $store['admins'] = [];
        } else {
            $store['admins'] = array_values(array_filter(
                $store['admins'],
                static fn($row) => !is_array($row) || ($row['email'] ?? null) !== $admin['email']
            ));
        }

        $store['admins'][] = [
            'nickname' => $admin['nickname'],
            'email' => $admin['email'],
            'password_hash' => $admin['password_hash'],
            'created_at' => date('c'),
        ];

        if (!isset($store['settings']) || !is_array($store['settings'])) {
            $store['settings'] = [];
        }

        $store['settings']['system'] = [
            'name' => $preferences['system_name'],
            'icp' => $preferences['icp'],
            'theme_color' => $preferences['theme_color'],
            'logo_path' => $preferences['logo_path'] ?? null,
            'updated_at' => date('c'),
        ];

        $store['completed_at'] = date('c');

        $json = json_encode($store, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            throw new RuntimeException('安装数据序列化失败');
        }

        if (file_put_contents($storePath, $json, LOCK_EX) === false) {
            throw new RuntimeException('写入安装数据失败');
        }

        $configPath = $storageDir . '/system_config.php';
        $configExport = [
            'system_name' => $preferences['system_name'],
            'icp_number' => $preferences['icp'],
            'theme_color' => $preferences['theme_color'],
            'logo_path' => $preferences['logo_path'] ?? null,
            'installed_at' => $store['completed_at'],
        ];
        $configContent = "<?php\nreturn " . var_export($configExport, true) . ";\n";
        if (file_put_contents($configPath, $configContent, LOCK_EX) === false) {
            throw new RuntimeException('写入系统配置失败');
        }

        mark_installed();

        return [
            'success' => true,
            'message' => '安装完成，已生成管理员账号与系统配置。',
        ];
    } catch (Throwable $exception) {
        return [
            'success' => false,
            'message' => '安装失败：' . $exception->getMessage(),
        ];
    }
}

function clear_installer_cache(): void
{
    unset($_SESSION['installer_admin'], $_SESSION['installer_preferences']);
}
