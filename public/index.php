<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\MiddlewarePipeline;
use App\Http\Request;
use App\Http\Response;
use App\Logging\Logger;
use App\Security\CsrfTokenManager;
use App\Session\PhpSessionStore;

$sessionStore = new PhpSessionStore();
$tokenManager = new CsrfTokenManager($sessionStore);
$logger = new Logger(__DIR__ . '/../storage/logs/csrf.log');

$whitelist = [
    '/api/webhook/*',
];

$csrfMiddleware = new CsrfMiddleware($tokenManager, $whitelist, $logger);
$pipeline = new MiddlewarePipeline([$csrfMiddleware]);

$request = Request::fromGlobals();

$response = $pipeline->handle($request, function (Request $request) use ($tokenManager) {
    $path = $request->getPath();
    
    if ($path === '/' || $path === '') {
        return showHomePage($tokenManager);
    }
    
    if ($path === '/submit' && $request->isMethod('POST')) {
        return handleFormSubmit($request);
    }
    
    if ($path === '/api/data' && $request->isMethod('POST')) {
        return handleApiRequest($request);
    }
    
    return Response::html('<h1>404 - 页面未找到</h1>', 404);
});

$response->send();

function showHomePage(CsrfTokenManager $tokenManager): Response
{
    $token = $tokenManager->getToken();
    
    $html = <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{$token}">
    <title>CSRF 保护演示</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #667eea;
            padding-bottom: 10px;
        }
        h2 {
            color: #555;
        }
        form {
            margin-top: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            color: #666;
            font-weight: 500;
        }
        input[type="text"], input[type="email"], textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 15px;
            font-size: 14px;
        }
        button {
            background: #667eea;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #764ba2;
        }
        .info {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin: 20px 0;
        }
        .success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 20px 0;
        }
        code {
            background: #f4f4f4;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
        }
        .ajax-result {
            margin-top: 15px;
            padding: 10px;
            border-radius: 4px;
            display: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🛡️ CSRF 保护演示</h1>
        
        <div class="info">
            <strong>当前 CSRF Token:</strong> <code>{$token}</code>
        </div>
        
        <h2>表单提交（带 CSRF Token）</h2>
        <form method="POST" action="/submit">
            <input type="hidden" name="_token" value="{$token}">
            
            <label for="name">姓名:</label>
            <input type="text" id="name" name="name" required>
            
            <label for="email">邮箱:</label>
            <input type="email" id="email" name="email" required>
            
            <label for="message">留言:</label>
            <textarea id="message" name="message" rows="4" required></textarea>
            
            <button type="submit">提交表单</button>
        </form>
    </div>
    
    <div class="container">
        <h2>AJAX 请求（带 X-CSRF-Token 头）</h2>
        <button onclick="sendAjaxRequest(true)">发送带 Token 的请求</button>
        <button onclick="sendAjaxRequest(false)" style="background: #e74c3c;">发送不带 Token 的请求（测试）</button>
        <div id="ajaxResult" class="ajax-result"></div>
    </div>
    
    <script>
        function sendAjaxRequest(includeToken) {
            const resultDiv = document.getElementById('ajaxResult');
            const token = document.querySelector('meta[name="csrf-token"]').content;
            
            const headers = {
                'Content-Type': 'application/json'
            };
            
            if (includeToken) {
                headers['X-CSRF-Token'] = token;
            }
            
            fetch('/api/data', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({ test: 'data' })
            })
            .then(response => {
                return response.json().then(data => ({
                    status: response.status,
                    data: data
                }));
            })
            .then(result => {
                resultDiv.style.display = 'block';
                if (result.status === 200) {
                    resultDiv.style.background = '#d4edda';
                    resultDiv.style.borderLeft = '4px solid #28a745';
                    resultDiv.innerHTML = '<strong>✓ 成功:</strong> ' + JSON.stringify(result.data);
                } else {
                    resultDiv.style.background = '#f8d7da';
                    resultDiv.style.borderLeft = '4px solid #dc3545';
                    resultDiv.innerHTML = '<strong>✗ 失败 (' + result.status + '):</strong> ' + JSON.stringify(result.data);
                }
            })
            .catch(error => {
                resultDiv.style.display = 'block';
                resultDiv.style.background = '#f8d7da';
                resultDiv.style.borderLeft = '4px solid #dc3545';
                resultDiv.innerHTML = '<strong>✗ 错误:</strong> ' + error.message;
            });
        }
    </script>
</body>
</html>
HTML;
    
    return Response::html($html);
}

function handleFormSubmit(Request $request): Response
{
    $name = $request->getBodyParam('name');
    $email = $request->getBodyParam('email');
    $message = $request->getBodyParam('message');
    
    $html = <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>提交成功</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .success-container {
            background: white;
            padding: 40px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h1 {
            color: #28a745;
            margin-bottom: 20px;
        }
        .data {
            text-align: left;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 4px;
            margin: 20px 0;
        }
        a {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="success-container">
        <h1>✓ 表单提交成功！</h1>
        <p>您的数据已通过 CSRF 验证并成功提交。</p>
        <div class="data">
            <p><strong>姓名:</strong> {$name}</p>
            <p><strong>邮箱:</strong> {$email}</p>
            <p><strong>留言:</strong> {$message}</p>
        </div>
        <a href="/">返回首页</a>
    </div>
</body>
</html>
HTML;
    
    return Response::html($html);
}

function handleApiRequest(Request $request): Response
{
    return Response::json([
        'status' => 'success',
        'message' => 'API 请求通过 CSRF 验证',
        'timestamp' => date('Y-m-d H:i:s'),
    ]);
}
