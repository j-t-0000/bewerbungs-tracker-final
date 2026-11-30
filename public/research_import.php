<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Praktikumsliste importieren';
$user_id = $_SESSION['user_id'];
$errors = [];
$imported = 0;
$skipped = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csvText = trim($_POST['csv_data'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
    $errors[] = CSRF_ERROR_MESSAGE;
}
    if ($csvText === '') {
        $errors[] = 'Bitte CSV-Daten einfuegen.';
    }

    if (empty($errors)) {
        $rows = preg_split('/\r\n|\n|\r/', $csvText);
        $header = null;

        $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM internship_leads WHERE user_id = :user_id AND company = :company AND location = :location');
        $insertStmt = $pdo->prepare('INSERT INTO internship_leads (user_id, company, location, distance_km, sector, public_service, utility_company, ihk_status, rating, source_url, notes) VALUES (:user_id, :company, :location, :distance_km, :sector, :public_service, :utility_company, :ihk_status, :rating, :source_url, :notes)');

        foreach ($rows as $lineNumber => $line) {
            if (trim($line) === '') {
                continue;
            }

            $parsed = str_getcsv($line, ';', '"', '');

            if ($header === null) {
                $header = array_map(static fn($v) => strtolower(trim($v)), $parsed);
                continue;
            }

            $row = [];
            foreach ($header as $index => $name) {
                $row[$name] = trim($parsed[$index] ?? '');
            }

            $company = $row['company'] ?? '';
            $location = $row['location'] ?? '';

            if ($company === '' || $location === '') {
                $skipped++;
                continue;
            }

            $distance = null;
            if (($row['distance_km'] ?? '') !== '') {
                $normalized = str_replace(',', '.', $row['distance_km']);
                if (is_numeric($normalized)) {
                    $distance = (float)$normalized;
                }
            }

            $rating = (int)($row['rating'] ?? 3);
            if ($rating < 1 || $rating > 5) {
                $rating = 3;
            }

            $publicService = $row['public_service'] ?? '';
            if ($publicService !== 'Ja' && $publicService !== 'Nein') {
                $publicService = '';
            }

            $utilityCompany = $row['utility_company'] ?? '';
            if ($utilityCompany !== 'Ja' && $utilityCompany !== 'Nein') {
                $utilityCompany = '';
            }

            $ihkStatus = $row['ihk_status'] ?? 'Offen - vorab klaeren';
            if ($ihkStatus === '') {
                $ihkStatus = 'Offen - vorab klaeren';
            }

            $sourceUrl = $row['source_url'] ?? '';
            if ($sourceUrl !== '' && !filter_var($sourceUrl, FILTER_VALIDATE_URL)) {
                $sourceUrl = '';
            }

            $existsStmt->execute([
                ':user_id' => $user_id,
                ':company' => $company,
                ':location' => $location,
            ]);

            if ((int)$existsStmt->fetchColumn() > 0) {
                $skipped++;
                continue;
            }

            $insertStmt->execute([
                ':user_id' => $user_id,
                ':company' => $company,
                ':location' => $location,
                ':distance_km' => $distance,
                ':sector' => $row['sector'] ?? '',
                ':public_service' => $publicService,
                ':utility_company' => $utilityCompany,
                ':ihk_status' => $ihkStatus,
                ':rating' => $rating,
                ':source_url' => $sourceUrl,
                ':notes' => $row['notes'] ?? '',
            ]);

            $imported++;
        }

        if ($imported > 0 || $skipped > 0) {
            header('Location: research.php?success=imported&imported=' . $imported . '&skipped=' . $skipped);
            exit;
        }

        $errors[] = 'Keine gueltigen Daten gefunden. Bitte Kopfzeile und Spaltenformat pruefen.';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h2>CSV-Import fuer Praktikumsliste</h2>
<p class="muted">Fuege CSV-Daten mit Semikolon als Trennzeichen ein. Erste Zeile muss die Kopfzeile enthalten.</p>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="filter-card">
    <p><strong>Erwartete Spalten:</strong><br>company;location;distance_km;sector;public_service;utility_company;ihk_status;rating;source_url;notes</p>
    <p><strong>Beispielzeile:</strong><br>Stadt Mannheim IT Service;Mannheim;5.0;Oeffentlicher Dienst;Ja;Nein;Offen - vorab klaeren;3;https://www.mannheim.de;IT Service und Support</p>
</div>

<form method="POST" action="research_import.php">
    <?= csrfField() ?>
    <label for="csv_data">CSV-Daten</label>
    <textarea id="csv_data" name="csv_data" rows="14" placeholder="company;location;distance_km;sector;public_service;utility_company;ihk_status;rating;source_url;notes\n..." required><?= htmlspecialchars($_POST['csv_data'] ?? '') ?></textarea>

    <button type="submit">Import starten</button>
    <a href="research.php" class="btn btn-secondary">Zurueck</a>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
