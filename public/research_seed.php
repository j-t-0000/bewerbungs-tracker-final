<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$seedData = [
    ['Stadt Mannheim - IT Service', 'Mannheim', 5.0, 'Oeffentlicher Dienst', 'Ja', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.mannheim.de', 'Ausbildung/Praktikum FISI regelmaessig pruefen.'],
    ['Universitaetsmedizin Mannheim', 'Mannheim', 6.5, 'Oeffentlicher Dienst', 'Ja', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.umm.de', 'IT Infrastruktur und Support fuer Klinikbetrieb.'],
    ['MVV Energie AG', 'Mannheim', 6.0, 'Kommunaler Versorger', 'Nein', 'Ja', 'Offen - vorab klaeren', 4, 'https://www.mvv.de', 'Fokus auf Netzbetrieb, Rechenzentrum, Security.'],
    ['Rhein-Neckar-Verkehr GmbH (rnv)', 'Mannheim', 7.0, 'Nahverkehr', 'Nein', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.rnv-online.de', 'IT fuer Leitstelle und Betriebs-IT interessant.'],
    ['BASF SE', 'Ludwigshafen', 10.0, 'Industrie', 'Nein', 'Nein', 'Offen - vorab klaeren', 4, 'https://www.basf.com', 'Sehr grosses IT Umfeld, frueh bewerben.'],
    ['FUCHS SE', 'Mannheim', 8.5, 'Industrie', 'Nein', 'Nein', 'Rueckmeldung ausstehend', 3, 'https://www.fuchs.com', 'Mittelstand mit eigener IT-Abteilung.'],
    ['Suedzucker AG', 'Mannheim', 8.0, 'Industrie', 'Nein', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.suedzucker.de', 'ERP/Infra/Support Rollen beobachten.'],
    ['John Deere GmbH & Co. KG', 'Mannheim', 8.5, 'Industrie', 'Nein', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.deere.de', 'Internationales Umfeld, Englisch hilfreich.'],
    ['Stadtwerke Heidelberg', 'Heidelberg', 24.0, 'Kommunaler Versorger', 'Nein', 'Ja', 'Offen - vorab klaeren', 3, 'https://www.swhd.de', 'Pendelbar per OePNV, Zeitfenster pruefen.'],
    ['Kreisverwaltung Rhein-Neckar-Kreis', 'Heidelberg', 24.0, 'Oeffentlicher Dienst', 'Ja', 'Nein', 'Offen - vorab klaeren', 3, 'https://www.rhein-neckar-kreis.de', 'Kommunale IT mit stabilen Prozessen.'],
];

$existsStmt = $pdo->prepare('SELECT COUNT(*) FROM internship_leads WHERE user_id = :user_id AND company = :company AND location = :location');
$insertStmt = $pdo->prepare('INSERT INTO internship_leads (user_id, company, location, distance_km, sector, public_service, utility_company, ihk_status, rating, source_url, notes) VALUES (:user_id, :company, :location, :distance_km, :sector, :public_service, :utility_company, :ihk_status, :rating, :source_url, :notes)');

foreach ($seedData as $row) {
    [$company, $location, $distance_km, $sector, $public_service, $utility_company, $ihk_status, $rating, $source_url, $notes] = $row;

    $existsStmt->execute([
        ':user_id' => $user_id,
        ':company' => $company,
        ':location' => $location,
    ]);

    if ((int)$existsStmt->fetchColumn() > 0) {
        continue;
    }

    $insertStmt->execute([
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
}

header('Location: research.php?success=seeded');
exit;
