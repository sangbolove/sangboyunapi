const db = require('./database');

function logAudit(operator, ipAddress, action, changes) {
  const stmt = db.prepare(`
    INSERT INTO audit_logs (operator, ip_address, action, changes)
    VALUES (?, ?, ?, ?)
  `);
  
  const changesJson = typeof changes === 'string' ? changes : JSON.stringify(changes);
  stmt.run(operator, ipAddress, action, changesJson);
}

function getAuditLogs(limit = 1000, offset = 0) {
  const stmt = db.prepare(`
    SELECT id, operator, ip_address, action, changes, created_at
    FROM audit_logs
    ORDER BY created_at DESC
    LIMIT ? OFFSET ?
  `);
  
  return stmt.all(limit, offset);
}

function getAuditLogsCount() {
  const stmt = db.prepare(`SELECT COUNT(*) as count FROM audit_logs`);
  return stmt.get().count;
}

module.exports = {
  logAudit,
  getAuditLogs,
  getAuditLogsCount
};
