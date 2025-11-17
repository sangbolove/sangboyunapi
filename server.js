const express = require('express');
const path = require('path');
const settings = require('./settings');
const audit = require('./audit');

const app = express();
const PORT = process.env.PORT || 3000;

app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(express.static(path.join(__dirname, 'public')));

function getClientIp(req) {
  return req.headers['x-forwarded-for']?.split(',')[0].trim() || 
         req.headers['x-real-ip'] || 
         req.connection.remoteAddress || 
         req.socket.remoteAddress || 
         'unknown';
}

function getOperator(req) {
  return req.headers['x-user'] || req.query.user || 'admin';
}

app.get('/api/settings', (req, res) => {
  try {
    const allSettings = settings.getAllSettings();
    res.json({
      success: true,
      data: allSettings
    });
  } catch (error) {
    console.error('Error fetching settings:', error);
    res.status(500).json({
      success: false,
      error: 'Failed to fetch settings'
    });
  }
});

app.put('/api/settings', (req, res) => {
  try {
    const { settings: settingsToUpdate } = req.body;
    
    if (!Array.isArray(settingsToUpdate) || settingsToUpdate.length === 0) {
      return res.status(400).json({
        success: false,
        error: 'Invalid settings data'
      });
    }

    const updated = settings.updateMultipleSettings(settingsToUpdate);
    
    const operator = getOperator(req);
    const ipAddress = getClientIp(req);
    
    audit.logAudit(
      operator,
      ipAddress,
      'update_security_settings',
      updated
    );
    
    res.json({
      success: true,
      message: 'Settings updated successfully',
      updated: updated
    });
  } catch (error) {
    console.error('Error updating settings:', error);
    res.status(500).json({
      success: false,
      error: 'Failed to update settings'
    });
  }
});

app.get('/api/audit-logs', (req, res) => {
  try {
    const limit = parseInt(req.query.limit) || 1000;
    const offset = parseInt(req.query.offset) || 0;
    
    const logs = audit.getAuditLogs(limit, offset);
    const total = audit.getAuditLogsCount();
    
    res.json({
      success: true,
      data: logs,
      total: total,
      limit: limit,
      offset: offset
    });
  } catch (error) {
    console.error('Error fetching audit logs:', error);
    res.status(500).json({
      success: false,
      error: 'Failed to fetch audit logs'
    });
  }
});

app.get('/api/audit-logs/export', (req, res) => {
  try {
    const format = req.query.format || 'json';
    const logs = audit.getAuditLogs(10000, 0);
    
    const operator = getOperator(req);
    const ipAddress = getClientIp(req);
    
    audit.logAudit(
      operator,
      ipAddress,
      'export_audit_logs',
      { format, count: logs.length }
    );
    
    if (format === 'csv') {
      const csvHeader = 'ID,Operator,IP Address,Action,Changes,Created At\n';
      const csvRows = logs.map(log => {
        const changes = log.changes ? log.changes.replace(/"/g, '""') : '';
        return `${log.id},"${log.operator}","${log.ip_address}","${log.action}","${changes}","${log.created_at}"`;
      }).join('\n');
      
      const csv = csvHeader + csvRows;
      
      res.setHeader('Content-Type', 'text/csv');
      res.setHeader('Content-Disposition', 'attachment; filename="audit_logs.csv"');
      res.send(csv);
    } else {
      res.setHeader('Content-Type', 'application/json');
      res.setHeader('Content-Disposition', 'attachment; filename="audit_logs.json"');
      res.json({
        exported_at: new Date().toISOString(),
        total: logs.length,
        logs: logs
      });
    }
  } catch (error) {
    console.error('Error exporting audit logs:', error);
    res.status(500).json({
      success: false,
      error: 'Failed to export audit logs'
    });
  }
});

app.listen(PORT, () => {
  console.log(`Server running on http://localhost:${PORT}`);
  console.log(`Admin panel available at http://localhost:${PORT}/admin/security`);
});
