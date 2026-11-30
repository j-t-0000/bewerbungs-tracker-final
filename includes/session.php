<?php
//Fehleranzeigen für Produktion ausschalten - kann für lokal auf 1 gesetz werden
ini_set('display_errors', '0');
ini_set('log_errors', '1');
// Zentrale Session-Verwaltung
if (session_status() === PHP_SESSION_NONE) {
    
    // 1. Internen Temp-Ordner des Containers nutzen (vermeidet Docker/WSL Rechte-Probleme)
    session_save_path(sys_get_temp_dir());
    
    // 2. Sicherheitseinstellungen
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_samesite', 'Lax');
    
   // Secure Flag nur setzen, wenn HTTPS aktiv ist
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', 1);
    }
    
    // 3. Session starten
    session_start();
}
