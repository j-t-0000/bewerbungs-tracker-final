<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$pageTitle = 'Neue Bewerbung anlegen';

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$errors = [];
$user_id = $_SESSION['user_id'];
$lead_id = filter_input(INPUT_GET, 'lead_id', FILTER_VALIDATE_INT);
$lead_id_post = filter_input(INPUT_POST, 'source_lead_id', FILTER_VALIDATE_INT);
$lead = null;

if (!$lead_id && $lead_id_post) {
    $lead_id = $lead_id_post;
}

if ($lead_id) {
    $leadStmt = $pdo->prepare('SELECT lead_id, company, source_url, notes FROM internship_leads WHERE lead_id = :lead_id AND user_id = :user_id');
    $leadStmt->execute([
        ':lead_id' => $lead_id,
        ':user_id' => $user_id,
    ]);
    $lead = $leadStmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company = trim($_POST['company'] ?? '');
    $position = trim($_POST['position'] ?? '');
    $apply_date = trim($_POST['apply_date'] ?? '');
    $contact_person = trim($_POST['contact_person'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $contact_phone = trim($_POST['contact_phone'] ?? '');
    $job_link = trim($_POST['job_link'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $source_lead_id = filter_input(INPUT_POST, 'source_lead_id', FILTER_VALIDATE_INT);
    $current_status = 'Beworben';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if ($source_lead_id) {
        $leadLookup = $pdo->prepare('SELECT lead_id FROM internship_leads WHERE lead_id = :lead_id AND user_id = :user_id');
        $leadLookup->execute([
            ':lead_id' => $source_lead_id,
            ':user_id' => $user_id,
        ]);
        $leadExists = $leadLookup->fetchColumn();

        if ($leadExists) {
            $notes = trim('[Lead-ID: ' . (int)$source_lead_id . '] ' . $notes);
        }
    }

    if (empty($company)) $errors[] = 'Firma ist ein Pflichtfeld.';
    if (empty($position)) $errors[] = 'Position ist ein Pflichtfeld.';
    if (empty($apply_date)) $errors[] = 'Bewerbungsdatum ist ein Pflichtfeld.';
    
    if (!verifyCsrfToken($csrfToken)) {
    $errors[] = CSRF_ERROR_MESSAGE;
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $stmtApp = $pdo->prepare("INSERT INTO applications (user_id, company, position, apply_date, contact_person, contact_email, contact_phone, job_link, notes, current_status) VALUES (:user_id, :company, :position, :apply_date, :contact_person, :contact_email, :contact_phone, :job_link, :notes, :current_status)");
            $stmtApp->execute([':user_id' => $user_id, ':company' => $company, ':position' => $position, ':apply_date' => $apply_date, ':contact_person' => $contact_person, ':contact_email' => $contact_email, ':contact_phone' => $contact_phone, ':job_link' => $job_link, ':notes' => $notes, ':current_status' => $current_status]);
            $application_id = $pdo->lastInsertId();
            $stmtHist = $pdo->prepare("INSERT INTO application_history (application_id, old_status, new_status) VALUES (:application_id, NULL, :new_status)");
            $stmtHist->execute([':application_id' => $application_id, ':new_status' => $current_status]);
            $pdo->commit();
            header('Location: dashboard.php?success=created'); exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Ein Datenbankfehler ist aufgetreten.';
            error_log('Create Error: ' . $e->getMessage());
        }
    }
}
require_once __DIR__ . '/../includes/header.php';
?>

<h2>Neue Bewerbung anlegen</h2>

<?php if ($lead): ?>
    <div class="alert alert-success">
        <p>Vorausgefuellt aus Praktikumsliste (Lead-ID <?= (int)$lead['lead_id'] ?>).</p>
    </div>
<?php endif; ?>

<div id="messages">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>
</div>

<form method="POST" action="create.php">
    <?= csrfField() ?>
    <?php if ($lead): ?>

        <input type="hidden" name="source_lead_id" value="<?= (int)$lead['lead_id'] ?>">
    <?php endif; ?>

    <label for="company">Firma *</label>
    <input type="text" id="company" name="company" required value="<?= htmlspecialchars($_POST['company'] ?? ($lead['company'] ?? '')) ?>">

    <label for="position">Position *</label>
    <input type="text" id="position" name="position" required value="<?= htmlspecialchars($_POST['position'] ?? 'Praktikum Fachinformatiker Systemintegration') ?>">

    <label for="apply_date">Bewerbungsdatum *</label>
    <input type="date" id="apply_date" name="apply_date" required value="<?= htmlspecialchars($_POST['apply_date'] ?? date('Y-m-d')) ?>">

    <label for="contact_person">Ansprechpartner</label>
    <input type="text" id="contact_person" name="contact_person" value="<?= htmlspecialchars($_POST['contact_person'] ?? '') ?>">

    <label for="contact_email">E-Mail Ansprechpartner</label>
    <input type="email" id="contact_email" name="contact_email" value="<?= htmlspecialchars($_POST['contact_email'] ?? '') ?>">

    <label for="contact_phone">Telefon Ansprechpartner</label>
    <input type="text" id="contact_phone" name="contact_phone" value="<?= htmlspecialchars($_POST['contact_phone'] ?? '') ?>">

    <label for="job_link">Link zur Stellenanzeige</label>
    <input type="url" id="job_link" name="job_link" value="<?= htmlspecialchars($_POST['job_link'] ?? ($lead['source_url'] ?? '')) ?>">

    <label for="notes">Notizen</label>
    <textarea id="notes" name="notes" rows="4"><?= htmlspecialchars($_POST['notes'] ?? ($lead['notes'] ?? '')) ?></textarea>

    <button type="submit">Bewerbung speichern</button>
    <a href="dashboard.php" class="btn btn-secondary">Abbrechen</a>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>