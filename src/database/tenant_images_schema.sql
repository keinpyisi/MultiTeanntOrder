CREATE TABLE IF NOT EXISTS tenant_files (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    filename TEXT,
    mime_type TEXT,
    data BLOB,
    size INTEGER,
    created_at DATETIME
);
