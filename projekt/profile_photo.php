<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$putanja = false;

try {
    if ($id) {
        $upit = baza()->prepare(
            'SELECT profilna_slika FROM korisnici
             WHERE id = ? AND aktivan = 1 AND (javna_slika = 1 OR id = ?)'
        );
        $upit->execute([$id, $_SESSION['user_id'] ?? 0]);
        $putanja = $upit->fetchColumn();
    }
} catch (PDOException $e) {
    http_response_code(503);
    exit;
}

if (!is_string($putanja) || !preg_match('~\Aimages/profiles/[a-f0-9]{32}\.(jpg|png|webp)\z~', $putanja, $podudaranje)) {
    http_response_code(404);
    exit;
}

$datoteka = @fopen(__DIR__ . '/' . $putanja, 'rb');
if (!$datoteka) {
    http_response_code(404);
    exit;
}

$tipovi = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
header('Content-Type: ' . $tipovi[$podudaranje[1]]);
session_write_close();
fpassthru($datoteka);
fclose($datoteka);
