<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Praktikums-Eintrag anlegen';
$user_id = $_SESSION['user_id'];
$errors = [];

$ihkOptions = [
    'Offen - vorab klaeren',
    'Verifiziert',
    'Verifiziert (FISI ausgeschrieben)',
    'Verifiziert (FISI ausgewählt)',
    'IHK anerkannt',
    'Nicht IHK relevant',
    'Rueckmeldung ausstehend',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = trim($_POST['company'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $distanceRaw = trim($_POST['distance_km'] ?? '');
    $sector = trim($_POST['sector'] ?? '');
    $public_service = trim($_POST['public_service'] ?? '');
    $utility_company = trim($_POST['utility_company'] ?? '');
    $ihk_status = trim($_POST['ihk_status'] ?? 'Offen - vorab klaeren');
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $source_url = trim($_POST['source_url'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $csrfToken = $_POST['csrf_token'] ?? '';

    $distanceNormalized = str_replace(',', '.', $distanceRaw);
    $distance_km = null;

    if (!verifyCsrfToken($csrfToken)) {
    $errors[] = CSRF_ERROR_MESSAGE;
    }
    if ($company === '') {
        $errors[] = 'Firma ist ein Pflichtfeld.';
    }
    if ($location === '') {
        $errors[] = 'Ort ist ein Pflichtfeld.';
    }

    if ($distanceRaw !== '') {
        if (!is_numeric($distanceNormalized)) {
            $errors[] = 'Entfernung muss eine Zahl sein.';
        } else {
            $distance_km = (float)$distanceNormalized;
        }
    }

    if ($rating === false || $rating < 1 || $rating > 5) {
        $errors[] = 'Rating muss zwischen 1 und 5 liegen.';
    }

    if ($source_url !== '' && !filter_var($source_url, FILTER_VALIDATE_URL)) {
        $errors[] = 'Bitte eine gueltige URL angeben.';
    }

    if (!in_array($ihk_status, $ihkOptions, true)) {
        $ihk_status = trim($ihk_status);
    }

    if ($ihk_status === '') {
        $ihk_status = 'Offen - vorab klaeren';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('INSERT INTO internship_leads (user_id, company, location, distance_km, sector, public_service, utility_company, ihk_status, rating, source_url, notes) VALUES (:user_id, :company, :location, :distance_km, :sector, :public_service, :utility_company, :ihk_status, :rating, :source_url, :notes)');
        $stmt->execute([
            ':user_id' => $user_id,
            ':company' => $company,
            ':location' => $location,
            ':distance_km' => $distance_km,
            ':sector' => $sector,
            ':public_service' => $public_service,
            ':utility_company' => $utility_company,
            ':ihk_status' => $ihk_status,
            ':rating' => $rating,
            ':source_url' => $source_url,
            ':notes' => $notes,
        ]);

        header('Location: research.php?success=created');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<h2>Neuen Praktikums-Eintrag anlegen</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="POST" action="research_create.php">
    <?= csrfField() ?>
    <label for="company">Unternehmen / Behoerde *</label>
    <input type="text" id="company" name="company" required value="<?= htmlspecialchars($_POST['company'] ?? '') ?>">

    <label for="location">Ort *</label>
    <input type="text" id="location" name="location" required value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">

    <label for="distance_km">Entfernung ca. in km</label>
    <input type="text" id="distance_km" name="distance_km" placeholder="z. B. 8.5" value="<?= htmlspecialchars($_POST['distance_km'] ?? '') ?>">

    <label for="sector">Sektor</label>
    <input type="text" id="sector" name="sector" placeholder="z. B. Oeffentlicher Dienst" value="<?= htmlspecialchars($_POST['sector'] ?? '') ?>">

    <label for="public_service">Oeffentlicher Dienst</label>
    <select id="public_service" name="public_service">
        <?php $publicServiceValue = $_POST['public_service'] ?? ''; ?>
        <option value="" <?= $publicServiceValue === '' ? 'selected' : '' ?>>Unbekannt</option>
        <option value="Ja" <?= $publicServiceValue === 'Ja' ? 'selected' : '' ?>>Ja</option>
        <option value="Nein" <?= $publicServiceValue === 'Nein' ? 'selected' : '' ?>>Nein</option>
    </select>

    <label for="utility_company">Stadtwerke / Versorger</label>
    <select id="utility_company" name="utility_company">
        <?php $utilityValue = $_POST['utility_company'] ?? ''; ?>
        <option value="" <?= $utilityValue === '' ? 'selected' : '' ?>>Unbekannt</option>
        <option value="Ja" <?= $utilityValue === 'Ja' ? 'selected' : '' ?>>Ja</option>
        <option value="Nein" <?= $utilityValue === 'Nein' ? 'selected' : '' ?>>Nein</option>
    </select>

    <label for="ihk_status">IHK-Status</label>
    <input type="text" id="ihk_status" name="ihk_status" list="ihk-status-options" value="<?= htmlspecialchars($_POST['ihk_status'] ?? 'Offen - vorab klaeren') ?>">
    <datalist id="ihk-status-options">
        <?php foreach ($ihkOptions as $option): ?>
            <option value="<?= htmlspecialchars($option) ?>"></option>
        <?php endforeach; ?>
    </datalist>

    <label for="rating">Praktikums-Rating (1-5)</label>
    <select id="rating" name="rating">
        <?php $ratingValue = (int)($_POST['rating'] ?? 3); ?>
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?= $i ?>" <?= $ratingValue === $i ? 'selected' : '' ?>><?= $i ?>/5</option>
        <?php endfor; ?>
    </select>

    <label for="source_url">Quelle / URL</label>
    <input type="url" id="source_url" name="source_url" placeholder="https://..." value="<?= htmlspecialchars($_POST['source_url'] ?? '') ?>">

    <label for="notes">Notizen</label>
    <textarea id="notes" name="notes" rows="4" placeholder="z. B. Ansprechpartner, Bewerbungsfrist, Pendel-Notizen"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>

    <button type="submit">Eintrag speichern</button>
    <a href="research.php" class="btn btn-secondary">Abbrechen</a>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
