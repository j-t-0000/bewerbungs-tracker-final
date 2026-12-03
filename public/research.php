<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$pageTitle = 'Praktikumsliste';
$user_id = $_SESSION['user_id'];

$q = trim($_GET['q'] ?? '');
$sector = trim($_GET['sector'] ?? '');
$ihk_status = trim($_GET['ihk_status'] ?? '');
$min_rating = filter_input(INPUT_GET, 'min_rating', FILTER_VALIDATE_INT);
$sort = trim($_GET['sort'] ?? 'distance_asc');

$sortOptions = [
    'lead_id_asc' => 'lead_id ASC',
    'lead_id_desc' => 'lead_id DESC',
    'distance_asc' => 'distance_km ASC, company ASC',
    'distance_desc' => 'distance_km DESC, company ASC',
    'rating_desc' => 'rating DESC, company ASC',
    'rating_asc' => 'rating ASC, company ASC',
    'company_asc' => 'company ASC',
    'company_desc' => 'company DESC',
    'location_asc' => 'location ASC, company ASC',
    'location_desc' => 'location DESC, company ASC',
    'sector_asc' => 'sector ASC, company ASC',
    'sector_desc' => 'sector DESC, company ASC',
    'public_service_asc' => 'public_service ASC, company ASC',
    'public_service_desc' => 'public_service DESC, company ASC',
    'utility_company_asc' => 'utility_company ASC, company ASC',
    'utility_company_desc' => 'utility_company DESC, company ASC',
    'ihk_status_asc' => 'ihk_status ASC, company ASC',
    'ihk_status_desc' => 'ihk_status DESC, company ASC',
];
if (!isset($sortOptions[$sort])) {
    $sort = 'distance_asc';
}

$where = ['user_id = :user_id'];
$params = [':user_id' => $user_id];

if ($q !== '') {
    $where[] = '(company LIKE :q OR location LIKE :q OR sector LIKE :q OR notes LIKE :q)';
    $params[':q'] = '%' . $q . '%';
}
if ($sector !== '') {
    $where[] = 'sector = :sector';
    $params[':sector'] = $sector;
}
if ($ihk_status !== '') {
    $where[] = 'ihk_status = :ihk_status';
    $params[':ihk_status'] = $ihk_status;
}
if ($min_rating !== false && $min_rating >= 1 && $min_rating <= 5) {
    $where[] = 'rating >= :min_rating';
    $params[':min_rating'] = $min_rating;
}

$sql = 'SELECT lead_id, company, location, distance_km, sector, public_service, utility_company, ihk_status, rating, source_url, notes
        FROM internship_leads
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $sortOptions[$sort];
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leads = $stmt->fetchAll();

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM internship_leads WHERE user_id = :user_id');
$countStmt->execute([':user_id' => $user_id]);
$totalLeads = (int)$countStmt->fetchColumn();

$sectorStmt = $pdo->prepare('SELECT DISTINCT sector FROM internship_leads WHERE user_id = :user_id AND sector IS NOT NULL AND sector <> "" ORDER BY sector ASC');
$sectorStmt->execute([':user_id' => $user_id]);
$sectorOptions = $sectorStmt->fetchAll();

$ihkStmt = $pdo->prepare('SELECT DISTINCT ihk_status FROM internship_leads WHERE user_id = :user_id AND ihk_status IS NOT NULL AND ihk_status <> "" ORDER BY ihk_status ASC');
$ihkStmt->execute([':user_id' => $user_id]);
$ihkOptions = $ihkStmt->fetchAll();

$success_msg = '';
$error_msg = '';
if (isset($_GET['success']) && $_GET['success'] === 'created') {
    $success_msg = 'Eintrag wurde angelegt.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'updated') {
    $success_msg = 'Eintrag wurde aktualisiert.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'deleted') {
    $success_msg = 'Eintrag wurde geloescht.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'seeded') {
    $success_msg = 'Starterliste fuer Mannheim/Kaefertal wurde importiert.';
} elseif (isset($_GET['success']) && $_GET['success'] === 'imported') {
    $imported = filter_input(INPUT_GET, 'imported', FILTER_VALIDATE_INT);
    $skipped = filter_input(INPUT_GET, 'skipped', FILTER_VALIDATE_INT);
    $success_msg = 'Import abgeschlossen: ' . (int)($imported ?? 0) . ' neu, ' . (int)($skipped ?? 0) . ' uebersprungen.';
}

if (isset($_GET['error']) && $_GET['error'] === 'csrf_failed') {
    $error_msg = CSRF_ERROR_MESSAGE;
}

function queryWith(array $overrides): string
{
    $base = $_GET;
    foreach ($overrides as $key => $value) {
        $base[$key] = $value;
    }

    foreach ($base as $key => $value) {
        if ($value === '' || $value === null) {
            unset($base[$key]);
        }
    }

    return http_build_query($base);
}

function nextSort(string $field, string $current): string
{
    if ($field === 'distance_km') {
        return $current === 'distance_asc' ? 'distance_desc' : 'distance_asc';
    }
    if ($field === 'rating') {
        return $current === 'rating_desc' ? 'rating_asc' : 'rating_desc';
    }
    if ($field === 'lead_id') {
        return $current === 'lead_id_asc' ? 'lead_id_desc' : 'lead_id_asc';
    }

    return $current === $field . '_asc' ? $field . '_desc' : $field . '_asc';
}

function sortIndicator(string $field, string $current): string
{
    if ($field === 'distance_km') {
        if ($current === 'distance_asc') {
            return ' ^';
        }
        if ($current === 'distance_desc') {
            return ' v';
        }
        return '';
    }
    if ($field === 'rating') {
        if ($current === 'rating_asc') {
            return ' ^';
        }
        if ($current === 'rating_desc') {
            return ' v';
        }
        return '';
    }
    if ($field === 'lead_id') {
        if ($current === 'lead_id_asc') {
            return ' ^';
        }
        if ($current === 'lead_id_desc') {
            return ' v';
        }
        return '';
    }

    if ($current === $field . '_asc') {
        return ' ^';
    }
    if ($current === $field . '_desc') {
        return ' v';
    }

    return '';
}

require_once __DIR__ . '/../includes/functions.php';

require_once __DIR__ . '/../includes/header.php';
?>

<h2>Praktikumsliste Fachinformatiker Systemintegration (FIA/FISI)</h2>
<p class="research-intro muted">Rechercheliste für Stellen im Raum Mannheim Käfertal. Distanzwerte sind grobe Richtwerte und können von der echten Pendelzeit abweichen.</p>

<?php if ($success_msg !== ''): ?>
    <div class="alert alert-success">
        <p><?= htmlspecialchars($success_msg) ?></p>
    </div>
<?php endif; ?>

<?php if ($error_msg !== ''): ?>
    <div class="alert alert-error">
        <p><?= htmlspecialchars($error_msg) ?></p>
    </div>
<?php endif; ?>

<div class="toolbar">
    <p><strong><?= count($leads) ?></strong> von <strong><?= $totalLeads ?></strong> Treffern</p>
    <div>
        <button type="button" class="btn-print" onclick="window.print()">Liste drucken</button>
        <a class="btn btn-secondary" href="research_import.php">CSV Import</a>
        <a class="btn btn-secondary" href="research_seed.php">Starterliste Mannheim importieren</a>
        <a class="btn" href="research_create.php">Neuen Eintrag</a>
    </div>
</div>

<section class="filter-card">
    <form method="GET" action="research.php">
        <div class="filter-grid">
            <div>
                <label for="q">Suche</label>
                <input type="text" id="q" name="q" placeholder="Firma, Ort, Sektor, Notiz" value="<?= htmlspecialchars($q) ?>">
            </div>
            <div>
                <label for="sector">Sektor</label>
                <select id="sector" name="sector">
                    <option value="">Alle Sektoren</option>
                    <?php foreach ($sectorOptions as $opt): ?>
                        <option value="<?= htmlspecialchars($opt['sector']) ?>" <?= $sector === $opt['sector'] ? 'selected' : '' ?>><?= htmlspecialchars($opt['sector']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="ihk_status">IHK-Status</label>
                <select id="ihk_status" name="ihk_status">
                    <option value="">Alle IHK-Status</option>
                    <?php foreach ($ihkOptions as $opt): ?>
                        <option value="<?= htmlspecialchars($opt['ihk_status']) ?>" <?= $ihk_status === $opt['ihk_status'] ? 'selected' : '' ?>><?= htmlspecialchars($opt['ihk_status']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="min_rating">Min. Rating</label>
                <select id="min_rating" name="min_rating">
                    <option value="">Alle Ratings</option>
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <option value="<?= $i ?>" <?= ((int)($min_rating ?? 0) === $i) ? 'selected' : '' ?>>ab <?= $i ?>/5</option>
                    <?php endfor; ?>
                </select>
            </div>
        </div>

        <div class="filter-actions">
            <button type="submit">Filtern</button>
            <a class="btn btn-secondary" href="research.php">Zurücksetzen</a>
        </div>
    </form>
</section>

<?php if (empty($leads)): ?>
    <div class="empty-state">
        <h3>Noch keine Rechercheeintraege</h3>
        <p>Importiere die Starterliste fuer Mannheim oder lege den ersten eigenen Eintrag an.</p>
        <a class="btn" href="research_seed.php">Starterliste importieren</a>
    </div>
<?php else: ?>
    <nav class="mobile-sort-bar" aria-label="Sortierung Praktikumsliste">
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('lead_id', $sort)])) ?>">Rang<?= sortIndicator('lead_id', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('company', $sort)])) ?>">Unternehmen<?= sortIndicator('company', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('location', $sort)])) ?>">Ort<?= sortIndicator('location', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('distance_km', $sort)])) ?>">Entfernung<?= sortIndicator('distance_km', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('sector', $sort)])) ?>">Sektor<?= sortIndicator('sector', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('ihk_status', $sort)])) ?>">IHK-Status<?= sortIndicator('ihk_status', $sort) ?></a>
        <a class="mobile-sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('rating', $sort)])) ?>">Rating<?= sortIndicator('rating', $sort) ?></a>
    </nav>

    <div class="mobile-list mobile-list-research" aria-label="Praktikumsliste mobil">
        <?php foreach ($leads as $lead): ?>
            <form method="POST" action="research_view.php" class="mobile-card-form">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= (int)$lead['lead_id'] ?>">
                <button type="submit" class="mobile-card" aria-label="Details zu <?= htmlspecialchars($lead['company']) ?>">
                    <div class="mobile-card-head">
                        <h3><?= htmlspecialchars($lead['company']) ?></h3>
                        <span class="mobile-card-rank">Rang <?= (int)$lead['lead_id'] ?></span>
                    </div>
                    <p class="mobile-card-title"><?= htmlspecialchars($lead['location']) ?></p>
                    <div class="mobile-card-facts">
                        <span>Distanz: <?= $lead['distance_km'] !== null ? number_format((float)$lead['distance_km'], 1, ',', '.') . ' km' : '-' ?></span>
                        <span>Sektor: <?= htmlspecialchars($lead['sector'] ?: '-') ?></span>
                    </div>
                    <div class="mobile-card-meta">
                        <span class="ihk-badge <?= getIhkBadgeClass((string)$lead['ihk_status']) ?>">
                            <?= htmlspecialchars($lead['ihk_status'] ?: '-') ?>
                        </span>
                        <span class="rating-pill"><?= (int)$lead['rating'] ?> / 5</span>
                        <span class="mobile-card-cta">Details ansehen</span>
                    </div>
                </button>
            </form>
        <?php endforeach; ?>
    </div>

    <div class="table-wrapper research-table-wrapper desktop-table-view">
        <table class="data-table research-table">
            <thead>
                <tr>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('lead_id', $sort)])) ?>">Rang<?= sortIndicator('lead_id', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('company', $sort)])) ?>">Unternehmen / Behoerde<?= sortIndicator('company', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('location', $sort)])) ?>">Ort<?= sortIndicator('location', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('distance_km', $sort)])) ?>">Entfernung ca. (km)<?= sortIndicator('distance_km', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('sector', $sort)])) ?>">Sektor<?= sortIndicator('sector', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('public_service', $sort)])) ?>">Oeffentlicher Dienst<?= sortIndicator('public_service', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('utility_company', $sort)])) ?>">Stadtwerke / Versorger<?= sortIndicator('utility_company', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('ihk_status', $sort)])) ?>">IHK-Status<?= sortIndicator('ihk_status', $sort) ?></a></th>
                    <th><a class="sort-link" href="?<?= htmlspecialchars(queryWith(['sort' => nextSort('rating', $sort)])) ?>">Rating (1-5)<?= sortIndicator('rating', $sort) ?></a></th>
                    <th>Aktionen</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($leads as $lead): ?>
                    <tr>
                        <td data-label="Rang"><?= (int)$lead['lead_id'] ?></td>
                        <td data-label="Unternehmen / Behoerde">
                            <strong><?= htmlspecialchars($lead['company']) ?></strong>
                            <?php
                            $rawSource = trim((string)$lead['source_url']);
                            $sourceScheme = strtolower((string)parse_url($rawSource, PHP_URL_SCHEME));
                            $sourceSafe = $rawSource !== '' && in_array($sourceScheme, ['http', 'https'], true);
                            ?>
                            <?php if ($sourceSafe): ?>
                                <br><a href="<?= htmlspecialchars($rawSource) ?>" target="_blank" rel="noopener noreferrer">Quelle</a>
                            <?php elseif ($rawSource !== ''): ?>
                                <br><?= htmlspecialchars($rawSource) ?> (Link blockiert)
                            <?php endif; ?>
                        </td>
                        <td data-label="Ort"><?= htmlspecialchars($lead['location']) ?></td>
                        <td data-label="Entfernung ca. (km)"><?= $lead['distance_km'] !== null ? number_format((float)$lead['distance_km'], 1, ',', '.') . ' km' : '-' ?></td>
                        <td data-label="Sektor"><?= htmlspecialchars($lead['sector'] ?? '-') ?></td>
                        <td data-label="Oeffentlicher Dienst"><?= htmlspecialchars($lead['public_service'] ?: '-') ?></td>
                        <td data-label="Stadtwerke / Versorger"><?= htmlspecialchars($lead['utility_company'] ?: '-') ?></td>
                        <td data-label="IHK-Status">
                            <span class="ihk-badge <?= getIhkBadgeClass((string)$lead['ihk_status']) ?>">
                                <?= htmlspecialchars($lead['ihk_status'] ?: '-') ?>
                            </span>
                        </td>
                        <td data-label="Rating (1-5)"><span class="rating-pill"><?= (int)$lead['rating'] ?> / 5</span></td>
                        <td data-label="Aktionen">
                            <form method="POST" action="research_view.php" class="inline-action-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int)$lead['lead_id'] ?>">
                                <button type="submit" class="btn-link">Details</button>
                            </form>
                            <span class="action-sep">|</span>
                            <a href="create.php?lead_id=<?= (int)$lead['lead_id'] ?>">Als Bewerbung</a>
                            <span class="action-sep">|</span>
                            <a href="research_edit.php?id=<?= (int)$lead['lead_id'] ?>">Bearbeiten</a>
                            <form method="POST" action="research_delete.php" style="display:inline;" onsubmit="return confirm('Eintrag wirklich loeschen?');">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int)$lead['lead_id'] ?>">
                                <button type="submit" class="btn-delete">Loeschen</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>