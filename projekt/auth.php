<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

if (isset($_SESSION['user_id'])) {
    require_once __DIR__ . '/db.php';
    try {
        $sesijskiUpit = baza()->prepare(
            'SELECT k.korisnicko_ime, k.verzija_sesije, u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id
             WHERE k.id = ? AND k.aktivan = 1'
        );
        $sesijskiUpit->execute([$_SESSION['user_id']]);
        $sesijskiRacun = $sesijskiUpit->fetch(PDO::FETCH_ASSOC);
        if ($sesijskiRacun && (int) $sesijskiRacun['verzija_sesije'] === (int) ($_SESSION['verzija_sesije'] ?? 0)) {
            $_SESSION['username'] = $sesijskiRacun['korisnicko_ime'];
            $_SESSION['role'] = $sesijskiRacun['naziv'];
        } else {
            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['role'], $_SESSION['verzija_sesije']);
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
    } catch (PDOException $e) {
        // Privremeni prekid veze s bazom ne poništava postojeću sesiju.
    }
}

function validanZahtjev(): bool
{
    return isset($_POST['csrf']) && is_string($_POST['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function polje(string $ime): string
{
    return is_string($_POST[$ime] ?? null) ? $_POST[$ime] : '';
}
