<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

$pageTitle = 'Praktikums-Detailansicht';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: research.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    header('Location: research.php?error=csrf_failed');
    exit;
}

$user_id = $_SESSION['user_id'];
$leadId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$leadId) {
    header('Location: research.php');
    exit;
}

$stmtLead = $pdo->prepare('SELECT * FROM internship_leads WHERE lead_id = :id AND user_id = :user_id');
$stmtLead->execute([':id' => $leadId, ':user_id' => $user_id]);
$lead = $stmtLead->fetch();

if (!$lead) {
    header('Location: research.php');
    exit;
}

require_once __DIR__ . '/../includes/header.php';
?>

<h2><?= htmlspecialchars($lead['company']) ?></h2>

<section class="details">
    <h3>Allgemeine Informationen</h3>
    <ul>
        <li><strong>Ort:</strong> <?= htmlspecialchars($lead['location']) ?></li>
        <li><strong>Entfernung:</strong> <?= $lead['distance_km'] !== null ? htmlspecialchars(number_format((float)$lead['distance_km'], 1, ',', '.')) . ' km' : 'Nicht angegeben' ?></li>
        <li><strong>Sektor:</strong> <?= htmlspecialchars($lead['sector'] ?: 'Nicht angegeben') ?></li>
        <li><strong>Oeffentlicher Dienst:</strong> <?= htmlspecialchars($lead['public_service'] ?: 'Unbekannt') ?></li>
        <li><strong>Stadtwerke / Versorger:</strong> <?= htmlspecialchars($lead['utility_company'] ?: 'Unbekannt') ?></li>
        <li><strong>IHK-Status:</strong> <?= htmlspecialchars($lead['ihk_status']) ?></li>
        <li><strong>Rating:</strong> <?= (int)$lead['rating'] ?> / 5</li>
        <?php
        $rawSource = trim((string)$lead['source_url']);
        $sourceScheme = strtolower((string)parse_url($rawSource, PHP_URL_SCHEME));
        $sourceSafe = $rawSource !== '' && in_array($sourceScheme, ['http', 'https'], true);
        ?>
        <li><strong>Quelle:</strong>
            <?php if ($sourceSafe): ?>
                <a href="<?= htmlspecialchars($rawSource) ?>" target="_blank" rel="noopener noreferrer">Oeffnen</a>
            <?php elseif ($rawSource !== ''): ?>
                <?= htmlspecialchars($rawSource) ?> (Link blockiert: nur http/https erlaubt)
            <?php else: ?>
                Keine Quelle hinterlegt
            <?php endif; ?>
        </li>
    </ul>

    <?php if (!empty($lead['notes'])): ?>
        <h3>Notizen</h3>
        <p style="white-space: pre-wrap;"><?= htmlspecialchars($lead['notes']) ?></p>
    <?php endif; ?>
</section>

<section class="actions" style="margin-top: 20px;">
    <a href="research_edit.php?id=<?= (int)$lead['lead_id'] ?>" class="btn">Bearbeiten</a>
    <form method="POST" action="research_delete.php" style="display:inline;" onsubmit="return confirm('Eintrag wirklich loeschen?');">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int)$lead['lead_id'] ?>">
        <button type="submit" class="btn-delete">Loeschen</button>
    </form>
    <a href="research.php" class="btn btn-secondary">Zurueck zur Liste</a>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
