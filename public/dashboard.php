<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

// Zugriffsschutz
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Titel für den Header setzen
$pageTitle = 'Dashboard';

$user_id = $_SESSION['user_id'];
$success_msg = '';

if (isset($_GET['success']) && $_GET['success'] === 'created') {
    $success_msg = 'Bewerbung wurde erfolgreich angelegt!';
} elseif (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $success_msg = 'Bewerbung wurde erfolgreich aktualisiert!';
} elseif (isset($_GET['success']) && $_GET['success'] === 'deleted') {
    $success_msg = 'Bewerbung wurde erfolgreich gelöscht.';
}

$stmt = $pdo->prepare("
    SELECT application_id, company, position, apply_date, current_status 
    FROM applications 
    WHERE user_id = :user_id 
    ORDER BY apply_date DESC
");
$stmt->execute([':user_id' => $user_id]);
$applications = $stmt->fetchAll();

// Helper-Funktionen laden (WICHTIG: Vor dem HTML-Output)
require_once __DIR__ . '/../includes/functions.php';

// Header einbinden (ab hier beginnt das HTML)
require_once __DIR__ . '/../includes/header.php';
?>

<h2>Meine Bewerbungen</h2>

<p class="dashboard-counter">Aktuell erfasst: <strong><?= count($applications) ?></strong> Bewerbung<?= count($applications) === 1 ? '' : 'en' ?>.</p>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success">
        <p><?= htmlspecialchars($success_msg) ?></p>
    </div>
<?php endif; ?>

<?php if (empty($applications)): ?>
    <div class="empty-state">
        <h3>Noch keine Bewerbungen vorhanden</h3>
        <p>Starte jetzt, indem du deine erste Bewerbung anlegst.</p>
        <a href="create.php" class="btn">Erste Bewerbung anlegen</a>
    </div>
<?php else: ?>
    <div class="mobile-list mobile-list-applications" aria-label="Bewerbungsliste mobil">
        <?php foreach ($applications as $app): ?>
            <a class="mobile-card" href="view.php?id=<?= (int)$app['application_id'] ?>" aria-label="Details zu <?= htmlspecialchars($app['company']) ?>">
                <div class="mobile-card-head">
                    <h3><?= htmlspecialchars($app['company']) ?></h3>
                    <span class="mobile-card-date"><?= htmlspecialchars(date('d.m.Y', strtotime($app['apply_date'])), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <p class="mobile-card-title"><?= htmlspecialchars($app['position']) ?></p>
                <div class="mobile-card-meta">
                    <span class="badge <?= getStatusBadgeClass($app['current_status']) ?>">
                        <?= htmlspecialchars($app['current_status']) ?>
                    </span>
                    <span class="mobile-card-cta">Details ansehen</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="print-actions" style="display: flex; justify-content: flex-end; margin-bottom: var(--spacing-md);">
        <button type="button" class="btn-print" onclick="window.print()">Tabelle drucken</button>
    </div>
    <div class="table-wrapper desktop-table-view">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Firma</th>
                    <th>Position</th>
                    <th>Status</th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td><?= htmlspecialchars(date('d.m.Y', strtotime($app['apply_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($app['company']) ?></td>
                        <td><?= htmlspecialchars($app['position']) ?></td>
                        <td>
                            <span class="badge <?= getStatusBadgeClass($app['current_status']) ?>">
                                <?= htmlspecialchars($app['current_status']) ?>
                            </span>
                        </td>
                        <td>
                            <a href="view.php?id=<?= (int)$app['application_id'] ?>">Details</a>
                            <a href="edit.php?id=<?= (int)$app['application_id'] ?>">Bearbeiten</a>
                            <form method="POST" action="delete.php" style="display:inline;" onsubmit="return confirm('Diese Bewerbung wirklich unwiderruflich löschen?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int)$app['application_id'] ?>">
                                <button type="submit" class="btn-delete">Löschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>