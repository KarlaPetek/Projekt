<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['greska' => 'Prijava je potrebna.']);
    exit;
}

$tekst = $_GET['q'] ?? '';
if (!is_string($tekst)) {
    http_response_code(400);
    echo json_encode([]);
    exit;
}
$tekst = trim($tekst);

if (!preg_match('/^.{2}/us', $tekst)) {
    echo json_encode([]);
    exit;
}
if (strlen($tekst) > 240) {
    http_response_code(400);
    echo json_encode([]);
    exit;
}

try {
    $upit = baza()->prepare(
        'SELECT id, naziv, postanski_broj, zupanija
         FROM mjesta
         WHERE naziv LIKE ?
         ORDER BY naziv, postanski_broj, zupanija
         LIMIT 15'
    );
    $upit->execute(['%' . $tekst . '%']);
    echo json_encode($upit->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['greska' => 'Pretraživanje trenutačno nije dostupno.']);
}
