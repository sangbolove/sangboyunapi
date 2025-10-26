const db = require('./database');

function getAllSettings() {
  const stmt = db.prepare(`
    SELECT id, key, value, description, updated_at
    FROM settings
    ORDER BY key
  `);
  
  return stmt.all();
}

function getSetting(key) {
  const stmt = db.prepare(`
    SELECT id, key, value, description, updated_at
    FROM settings
    WHERE key = ?
  `);
  
  return stmt.get(key);
}

function updateSetting(key, value) {
  const stmt = db.prepare(`
    UPDATE settings
    SET value = ?, updated_at = CURRENT_TIMESTAMP
    WHERE key = ?
  `);
  
  const result = stmt.run(value, key);
  return result.changes > 0;
}

function updateMultipleSettings(settings) {
  const updateStmt = db.prepare(`
    UPDATE settings
    SET value = ?, updated_at = CURRENT_TIMESTAMP
    WHERE key = ?
  `);
  
  const updated = [];
  const transaction = db.transaction((settingsArray) => {
    for (const { key, value } of settingsArray) {
      const result = updateStmt.run(value, key);
      if (result.changes > 0) {
        updated.push({ key, value });
      }
    }
  });
  
  transaction(settings);
  return updated;
}

module.exports = {
  getAllSettings,
  getSetting,
  updateSetting,
  updateMultipleSettings
};
