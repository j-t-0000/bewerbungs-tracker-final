<?php
/**
 * Gibt die passende CSS-Klasse für einen Bewerbungsstatus zurück.
 * 
 * @param string $status Der aktuelle Bewerbungsstatus
 * @return string Die CSS-Klasse für das Badge
 */
function getStatusBadgeClass(string $status): string {
    $status = strtolower($status);
    
    if (str_contains($status, 'absage') || str_contains($status, 'abgelehnt') || str_contains($status, 'geghostet')) {
        return 'badge-absage';
    }
    if (str_contains($status, 'zusage') || str_contains($status, 'vertrag') || str_contains($status, 'angenommen')) {
        return 'badge-zusage';
    }
    if (str_contains($status, 'prüfung') || str_contains($status, 'gespräch') || str_contains($status, 'einladung')) {
        return 'badge-pruefung';
    }
    if (str_contains($status, 'beworben')) {
        return 'badge-beworben';
    }
    
    return 'badge-default';
}

/**
 * Gibt eine robuste CSS-Klasse für IHK-Praktikumsstatus-Texte zurück.
 * Erkennt deutsche und häufige englische Varianten sowie Suffixe beliebiger KIs.
 */
function getIhkBadgeClass(string $status): string {
    $normalized = strtolower(trim($status));

    $normalized = strtr($normalized, [
        'ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss',
        '-' => ' ', '_' => ' ', '/' => ' ', '.' => ' ',
    ]);
    $normalized = preg_replace('/\s+/', ' ', $normalized) ?? $normalized;

    // Nicht relevant hat Vorrang vor allgemeinen Schlüsselwörtern.
    if (preg_match('/\b(nicht\s+(ihk\s*)?relevant|nicht\s+anwendbar|no\s+ihk|not\s+relevant|not\s+applicable|kein bedarf|ungeeignet)\b/u', $normalized)) {
        return 'ihk-badge--not-relevant';
    }

    // Bestätigte bzw. positiv abgeschlossene Statusvarianten.
    if (preg_match('/\b(verifiziert|verified|verif(ed|ied)|anerkannt|recogniz(ed|able)|recognized|bestaetigt|bestätigt|confirmed|approved|accepted|zugelassen|freigegeben|abgeschlossen|registered|check(ed)?|ausgeschrieben|ausgewählt|ausgewaehlt)\b/u', $normalized)) {
        return 'ihk-badge--approved';
    }

    // Rückmeldungen, die noch nicht abgeschlossen sind.
    if (preg_match('/\b(rueckmeldung|rückmeldung|ausstehend|pending|wartet|waiting|to\s*do|pruefung|prüfung|review|in\s+progress|bearbeitung)\b/u', $normalized)) {
        return 'ihk-badge--pending';
    }

    // Noch zu klärende oder offene Statuswerte.
    if (preg_match('/\b(offen|open|vorab|unklar|zu\s+klaeren|klaeren|klarung|clarification|clarify|nachfrage|nachforschen|unknown|to\s+check)\b/u', $normalized)) {
        return 'ihk-badge--open';
    }

    return 'ihk-badge--default';
}