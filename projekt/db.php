<?php
function baza(): PDO
{
    return new PDO(
        'mysql:host=127.0.0.1;dbname=baza_projekt;charset=utf8mb4',
        getenv('PROJEKT_DB_USER') ?: 'root',
        getenv('PROJEKT_DB_PASSWORD') ?: '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => false]
    );
}
