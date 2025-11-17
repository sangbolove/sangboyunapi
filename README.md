# CSRF 中间件保护（纯PHP）

这是一个使用纯 PHP 实现的 CSRF（跨站请求伪造）保护中间件系统，无需 Node.js 或 Docker。

## 功能特性

- ✅ 生成和管理 CSRF Token（存储在 Session 中）
- ✅ 支持表单隐藏域和 AJAX 请求头（X-CSRF-Token）两种方式传递 Token
- ✅ 自动验证 POST/PUT/PATCH/DELETE 请求
- ✅ GET 等幂等方法自动豁免
- ✅ 可配置白名单路由
- ✅ 校验失败返回 419 状态码和中文错误提示
- ✅ 完整的操作日志记录
- ✅ 集成到全局中间件管线
- ✅ 提供辅助函数轻松注入 Token 到视图

## 安装

```bash
composer install
```

## 使用方法

### 1. 基本使用

```php
use App\Http\Middleware\CsrfMiddleware;
use App\Security\CsrfTokenManager;
use App\Session\PhpSessionStore;
use App\Logging\Logger;

// 初始化组件
$sessionStore = new PhpSessionStore();
$tokenManager = new CsrfTokenManager($sessionStore);
$logger = new Logger(__DIR__ . '/storage/logs/csrf.log');

// 创建 CSRF 中间件（可选配置白名单）
$whitelist = ['/api/webhook/*'];
$csrfMiddleware = new CsrfMiddleware($tokenManager, $whitelist, $logger);

// 处理请求
$request = Request::fromGlobals();
$response = $csrfMiddleware->handle($request, function($request) {
    // 您的应用逻辑
    return Response::json(['status' => 'ok']);
});

$response->send();
```

### 2. 在表单中使用

使用辅助函数 `csrf_field()` 或 `csrf_token()`：

```php
<form method="POST" action="/submit">
    <?php echo csrf_field(); ?>
    <!-- 或手动添加： -->
    <!-- <input type="hidden" name="_token" value="<?php echo csrf_token(); ?>"> -->
    
    <input type="text" name="name">
    <button type="submit">提交</button>
</form>
```

### 3. 在 AJAX 请求中使用

在请求头中添加 `X-CSRF-Token`：

```javascript
const token = document.querySelector('meta[name="csrf-token"]').content;

fetch('/api/data', {
    method: 'POST',
    headers: {
        'X-CSRF-Token': token,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({ data: 'value' })
});
```

在 HTML 头部添加 meta 标签：

```html
<meta name="csrf-token" content="<?php echo csrf_token(); ?>">
```

### 4. 使用中间件管线

```php
use App\Http\Middleware\MiddlewarePipeline;

$pipeline = new MiddlewarePipeline([
    $csrfMiddleware,
    // 其他中间件...
]);

$response = $pipeline->handle($request, function($request) {
    // 您的应用逻辑
});
```

## 运行演示

启动 PHP 内置服务器：

```bash
php -S localhost:8000 -t public
```

然后访问 http://localhost:8000

演示页面包含：
- 带 CSRF Token 的表单提交
- AJAX 请求示例（带和不带 Token）
- 实时验证结果展示

## 运行测试

```bash
composer test
```

或直接运行：

```bash
vendor/bin/phpunit
```

## 测试覆盖

项目包含 3 个完整的测试套件：

1. **CsrfTokenManagerTest** - Token 生成和验证测试
   - Token 生成和格式验证
   - Session 存储测试
   - Token 验证逻辑测试
   - Token 重新生成测试

2. **CsrfMiddlewareTest** - 中间件功能测试
   - 有效 Token 验证通过
   - 无效/缺失 Token 被拒绝
   - 白名单路由豁免
   - 安全方法（GET）豁免
   - Header 方式传递 Token

3. **MiddlewarePipelineTest** - 中间件管线测试
   - 中间件执行顺序
   - 请求短路处理

## 配置

### 白名单路由

您可以配置不需要 CSRF 验证的路由：

```php
$whitelist = [
    '/api/webhook/*',
    '/api/public/*',
    '/health-check'
];
```

支持通配符 `*` 匹配。

### 日志记录

所有 CSRF 验证结果会记录到日志文件：

```php
$logger = new Logger(__DIR__ . '/storage/logs/csrf.log');
```

日志包含：
- 验证通过的请求
- 验证失败的请求（包含 IP 地址）
- 白名单豁免的请求

## 安全特性

- 使用 `hash_equals()` 防止时序攻击
- Token 使用 `random_bytes()` 生成（密码学安全）
- Token 长度：64 字符（32 字节）
- 自动验证所有非幂等方法（POST/PUT/PATCH/DELETE）
- 419 状态码符合 HTTP 标准（Authentication Timeout）

## 目录结构

```
.
├── src/
│   ├── Http/
│   │   ├── Middleware/
│   │   │   ├── CsrfMiddleware.php        # CSRF 中间件
│   │   │   ├── MiddlewareInterface.php    # 中间件接口
│   │   │   └── MiddlewarePipeline.php    # 中间件管线
│   │   ├── Request.php                    # HTTP 请求封装
│   │   └── Response.php                   # HTTP 响应封装
│   ├── Security/
│   │   └── CsrfTokenManager.php          # Token 管理器
│   ├── Session/
│   │   ├── SessionStoreInterface.php      # Session 接口
│   │   └── PhpSessionStore.php           # PHP Session 实现
│   ├── Logging/
│   │   ├── LoggerInterface.php            # 日志接口
│   │   └── Logger.php                     # 日志实现
│   └── helpers.php                        # 辅助函数
├── tests/                                  # 单元测试
├── public/
│   └── index.php                          # 演示应用
└── storage/logs/                          # 日志目录
```

## 技术栈

- PHP 8.1+
- PHPUnit 10.5（测试框架）
- 纯 PHP（无外部依赖）

## License

MIT
