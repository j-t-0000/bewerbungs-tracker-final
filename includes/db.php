<?php
/**
 * Zentrale Datenbankverbindung via PDO (SQLite)
 * Mit automatischer Initialisierung für frische Clones
 */

$dbDir = __DIR__ . '/../db';
$dbPath = $dbDir . '/database.sqlite';
$initSqlPath = $dbDir . '/init.sql';

// 1. Verzeichnis erstellen, falls nicht vorhanden
if (!is_dir($dbDir)) {
    mkdir($dbDir, 0777, true);
}

try {
    // PDO erstellt die Datei automatisch, wenn das Verzeichnis schreibbar ist
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    // Foreign Key Constraints aktivieren (SQLite-Default ist OFF)
    $pdo->query('PRAGMA foreign_keys = ON;');
    
    // 2. Prüfen, ob die Datenbank initialisiert werden muss (Tabelle 'users' existiert nicht)
    $result = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
    if ($result->fetchColumn() === false && file_exists($initSqlPath)) {
        $sql = file_get_contents($initSqlPath);
        $pdo->exec($sql);
    }

    // 3. Schema-Updates fuer bestehende Installationen ohne frische init.sql
    $pdo->exec("CREATE TABLE IF NOT EXISTS internship_leads (
        lead_id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        company TEXT NOT NULL,
        location TEXT NOT NULL,
        distance_km REAL,
        sector TEXT,
        public_service TEXT,
        utility_company TEXT,
        ihk_status TEXT NOT NULL DEFAULT 'Offen - vorab klaeren',
        rating INTEGER NOT NULL DEFAULT 3,
        source_url TEXT,
        notes TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
    )");
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_internship_leads_user_id ON internship_leads(user_id)');
} catch (PDOException $e) {
    error_log('Datenbankverbindung fehlgeschlagen: ' . $e->getMessage());
    die('Datenbankfehler. Bitte später erneut versuchen.');
}