const Database = require('better-sqlite3');
const path = require('path');
const fs = require('fs');

const dataDir = path.join(__dirname, 'data');
if (!fs.existsSync(dataDir)) {
  fs.mkdirSync(dataDir, { recursive: true });
}

const db = new Database(path.join(dataDir, 'security.db'));

db.exec(`
  CREATE TABLE IF NOT EXISTS settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    key TEXT UNIQUE NOT NULL,
    value TEXT NOT NULL,
    description TEXT,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
  );

  CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    operator TEXT NOT NULL,
    ip_address TEXT NOT NULL,
    action TEXT NOT NULL,
    changes TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
  );

  CREATE INDEX IF NOT EXISTS idx_audit_logs_created_at ON audit_logs(created_at DESC);
  CREATE INDEX IF NOT EXISTS idx_audit_logs_operator ON audit_logs(operator);
`);

const defaultSettings = [
  {
    key: 'failed_login_lockout_threshold',
    value: '5',
    description: '失败登录尝试次数阈值'
  },
  {
    key: 'failed_login_lockout_duration',
    value: '30',
    description: '锁定持续时间（分钟）'
  },
  {
    key: 'cors_whitelist',
    value: '[]',
    description: 'CORS 白名单（JSON 数组）'
  },
  {
    key: 'ip_rate_limit_threshold',
    value: '100',
    description: 'IP 限流阈值（每分钟请求数）'
  },
  {
    key: 'ip_rate_limit_window',
    value: '60',
    description: 'IP 限流时间窗口（秒）'
  }
];

const insertSetting = db.prepare(`
  INSERT OR IGNORE INTO settings (key, value, description) 
  VALUES (?, ?, ?)
`);

for (const setting of defaultSettings) {
  insertSetting.run(setting.key, setting.value, setting.description);
}

console.log('Database initialized successfully');

module.exports = db;
