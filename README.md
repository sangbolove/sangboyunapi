# C4 安全设置面板与操作日志

## 功能简介

这是一个安全设置和审计日志系统，提供以下功能：

- **安全配置管理**：配置失败登录锁定、CORS 白名单、IP 限流阈值等安全参数
- **操作审计日志**：记录所有敏感操作，包含操作者、IP 地址、变更内容
- **日志导出**：支持导出 CSV 和 JSON 格式的审计日志

## 技术栈

- **后端**：Node.js + Express.js
- **数据库**：SQLite (better-sqlite3)
- **前端**：原生 HTML/CSS/JavaScript

## 快速开始

### 1. 安装依赖

```bash
npm install
```

### 2. 启动服务器

```bash
npm start
```

服务器将在 `http://localhost:3000` 启动。

### 3. 访问管理面板

打开浏览器访问：`http://localhost:3000/admin/security`

## API 接口

### 获取所有设置

```
GET /api/settings
```

响应示例：
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "key": "failed_login_lockout_threshold",
      "value": "5",
      "description": "失败登录尝试次数阈值",
      "updated_at": "2024-01-01 12:00:00"
    }
  ]
}
```

### 更新设置

```
PUT /api/settings
```

请求体：
```json
{
  "settings": [
    {
      "key": "failed_login_lockout_threshold",
      "value": "10"
    }
  ]
}
```

### 获取审计日志

```
GET /api/audit-logs?limit=100&offset=0
```

### 导出审计日志

```
GET /api/audit-logs/export?format=json
GET /api/audit-logs/export?format=csv
```

## 数据库结构

### settings 表

| 字段 | 类型 | 说明 |
|-----|------|------|
| id | INTEGER | 主键 |
| key | TEXT | 配置键名（唯一） |
| value | TEXT | 配置值 |
| description | TEXT | 配置说明 |
| updated_at | DATETIME | 更新时间 |

### audit_logs 表

| 字段 | 类型 | 说明 |
|-----|------|------|
| id | INTEGER | 主键 |
| operator | TEXT | 操作者 |
| ip_address | TEXT | IP 地址 |
| action | TEXT | 操作类型 |
| changes | TEXT | 变更内容（JSON） |
| created_at | DATETIME | 创建时间 |

## 安全配置项

1. **failed_login_lockout_threshold**：失败登录锁定阈值（默认：5次）
2. **failed_login_lockout_duration**：锁定持续时间（默认：30分钟）
3. **cors_whitelist**：CORS 白名单（JSON 数组格式）
4. **ip_rate_limit_threshold**：IP 限流阈值（默认：100次/分钟）
5. **ip_rate_limit_window**：IP 限流时间窗口（默认：60秒）

## 验收标准检查

- ✅ `/admin/security` 页面可读取/更新 settings 表中的安全字段
- ✅ 保存设置触发行为写入 audit_logs 表，包含操作者、IP、变更内容
- ✅ 导出 CSV 或 JSON 的操作日志下载按钮正常

## 文件结构

```
.
├── server.js           # Express 服务器主文件
├── database.js         # 数据库初始化和连接
├── settings.js         # 设置管理模块
├── audit.js            # 审计日志模块
├── package.json        # 项目依赖配置
├── public/
│   └── admin/
│       └── security.html  # 安全设置管理界面
└── data/
    └── security.db     # SQLite 数据库文件（自动创建）
```

## 开发说明

### 获取客户端 IP

系统从以下来源获取客户端 IP（按优先级）：
1. `X-Forwarded-For` 头
2. `X-Real-IP` 头
3. Socket 连接地址

### 获取操作者信息

系统从以下来源获取操作者信息（按优先级）：
1. `X-User` 头
2. URL 查询参数 `user`
3. 默认值：`admin`

在生产环境中，建议集成实际的身份认证系统。

## 许可证

MIT
