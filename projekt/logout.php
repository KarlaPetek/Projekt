<?php
require_once __DIR__ . '/auth.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validanZahtjev()) {
    http_response_code(403);
    exit('Za odjavu koristi izbornik korisnika.');
}
$_SESSION = [];
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header('Location: index.php', true, 303);
exit;
