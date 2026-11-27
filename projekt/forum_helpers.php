<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

function forumTekst(?string $vrijednost): string
{
    return htmlspecialchars($vrijednost ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function forumRacun(PDO $veza): array|false
{
    if (!isset($_SESSION['user_id'])) {
        return false;
    }
    $upit = $veza->prepare(
        'SELECT k.id, k.uloga_id, u.naziv AS uloga FROM korisnici k JOIN uloge u ON u.id = k.uloga_id
         WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    return $upit->fetch(PDO::FETCH_ASSOC);
}

function forumMozeModerirati(array|false $racun): bool
{
    return $racun && in_array($racun['uloga'], ['administrator', 'urednik'], true);
}
