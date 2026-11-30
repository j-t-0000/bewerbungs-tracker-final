<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/csrf.php';


if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: research.php');
    exit;
}

// CSRF-Token prüfen
$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
error_log('CSRF-Block: research_delete.php');
header('Location: research.php?error=csrf_failed');
exit;
}

$user_id = $_SESSION['user_id'];
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if ($id) {
    $stmt = $pdo->prepare('DELETE FROM internship_leads WHERE lead_id = :id AND user_id = :user_id');
    $stmt->execute([':id' => $id, ':user_id' => $user_id]);
}

header('Location: research.php?success=deleted');
exit;
