<?php
require_once __DIR__ . '/db.php';

function brojNeprocitanihPoruka(PDO $veza): int
{
    return (int) $veza->query(
        'SELECT COUNT(*) FROM kontakt_poruke WHERE procitano_at IS NULL'
    )->fetchColumn();
}
