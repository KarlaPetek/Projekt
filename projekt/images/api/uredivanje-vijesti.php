<?php
require_once dirname(__DIR__) . '/auth.php';

function apiPodaciVijesti(mixed $unos): ?array
{
    if (!$unos instanceof stdClass) {
        return null;
    }

    $podaci = get_object_vars($unos);
    $polja = ['naslov', 'sazetak', 'sadrzaj', 'kategorija_id', 'status'];
    if (count($podaci) !== count($polja) || array_diff($polja, array_keys($podaci))) {
        return null;
    }
    foreach (['naslov', 'sazetak', 'sadrzaj', 'status'] as $polje) {
        if (!is_string($podaci[$polje])) {
            return null;
        }
        $podaci[$polje] = trim($podaci[$polje]);
    }

    if ($podaci['naslov'] === '' || mb_strlen($podaci['naslov']) > 200 ||
        strlen($podaci['sazetak']) > 65535 || strlen($podaci['sadrzaj']) > 1000000 ||
        !is_int($podaci['kategorija_id']) || $podaci['kategorija_id'] < 1 || $podaci['kategorija_id'] > 4294967295 ||
        !in_array($podaci['status'], ['skica', 'objavljeno'], true)) {
        return null;
    }
    if ($podaci['status'] === 'objavljeno' && ($podaci['sazetak'] === '' || $podaci['sadrzaj'] === '')) {
        return null;
    }

    return $podaci;
}

function apiOvlastZaVijesti(PDO $veza): string
{
    header('Cache-Control: no-store');
    if (!isset($_SESSION['user_id'])) {
        apiOdgovor(401, ['greska' => 'Potrebna je prijava.'], 'json');
    }
    $upit = $veza->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $uloga = $upit->fetchColumn();
    if (!in_array($uloga, ['administrator', 'urednik'], true)) {
        apiOdgovor(403, ['greska' => 'Potrebna je uloga urednika ili administratora.'], 'json');
    }

    return $uloga;
}

function apiUrediVijest(string $metoda, ?int $id, bool $token): never
{
    try {
        $veza = baza();
        $uloga = apiOvlastZaVijesti($veza);
        $autor = (int) $_SESSION['user_id'];
        if ($token) {
            apiOdgovor(200, ['csrf' => $_SESSION['csrf']], 'json');
        }
        $csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf'], $csrf)) {
            apiOdgovor(403, ['greska' => 'Nedostaje valjani X-CSRF-Token.'], 'json');
        }
        if (($metoda === 'POST' && $id !== null) || ($metoda !== 'POST' && $id === null)) {
            apiOdgovor(400, ['greska' => 'POST se šalje bez id-a, a PUT i DELETE s id-em.'], 'json');
        }
        if ($metoda === 'DELETE') {
            if ($uloga === 'urednik') {
                apiOdgovor(403, ['greska' => 'Urednik nema ovlast za brisanje vijesti.'], 'json');
            }
            $upit = $veza->prepare('DELETE FROM vijesti WHERE id = ?');
            $upit->execute([$id]);
            if (!$upit->rowCount()) {
                apiOdgovor(404, ['greska' => 'Vijest nije pronađena.'], 'json');
            }
            http_response_code(204);
            exit;
        }

        if ($metoda === 'PUT' && $uloga === 'urednik') {
            $upit = $veza->prepare('SELECT autor_id FROM vijesti WHERE id = ?');
            $upit->execute([$id]);
            $vlasnik = $upit->fetchColumn();
            if ($vlasnik === false) {
                apiOdgovor(404, ['greska' => 'Vijest nije pronađena.'], 'json');
            }
            if ((int) $vlasnik !== $autor) {
                apiOdgovor(403, ['greska' => 'Urednik može uređivati samo vlastite vijesti.'], 'json');
            }
        }

        $vrsta = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));
        if ($vrsta !== 'application/json') {
            apiOdgovor(415, ['greska' => 'Pošalji sadržaj kao application/json.'], 'json');
        }
        $tijelo = file_get_contents('php://input', false, null, 0, 7000001);
        if ($tijelo === false || strlen($tijelo) > 7000000) {
            apiOdgovor(413, ['greska' => 'Tijelo zahtjeva je preveliko.'], 'json');
        }
        try {
            $unos = json_decode($tijelo, false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            apiOdgovor(400, ['greska' => 'Tijelo zahtjeva nije valjani JSON.'], 'json');
        }
        $vijest = apiPodaciVijesti($unos);
        if ($vijest === null) {
            apiOdgovor(422, ['greska' => 'Provjeri naslov, sažetak, sadržaj, kategorija_id i status.'], 'json');
        }
        $kategorija = $veza->prepare('SELECT id FROM kategorije WHERE id = ?');
        $kategorija->execute([$vijest['kategorija_id']]);
        if (!$kategorija->fetchColumn()) {
            apiOdgovor(422, ['greska' => 'Kategorija ne postoji.'], 'json');
        }

        $podaci = [$vijest['naslov'], $vijest['sazetak'], OBLIKOVANI_SADRZAJ_VIJESTI . $vijest['sadrzaj'],
                   $vijest['kategorija_id'], $vijest['status']];
        if ($metoda === 'POST') {
            $upit = $veza->prepare(
                "INSERT INTO vijesti (naslov, sazetak, sadrzaj, kategorija_id, status, autor_id, objavljeno_at)
                 VALUES (?, ?, ?, ?, ?, ?, IF(? = 'objavljeno', CURRENT_TIMESTAMP, NULL))"
            );
            $upit->execute([...$podaci, $autor, $vijest['status']]);
            $id = (int) $veza->lastInsertId();
            if ($vijest['status'] === 'objavljeno') {
                header('Location: vijesti.php?id=' . $id);
            }
            apiOdgovor(201, ['id' => $id, 'status' => $vijest['status']], 'json');
        }

        $upit = $veza->prepare(
            "UPDATE vijesti SET naslov = ?, sazetak = ?, sadrzaj = ?, kategorija_id = ?, status = ?,
             objavljeno_at = IF(? = 'objavljeno', COALESCE(objavljeno_at, CURRENT_TIMESTAMP), NULL)
             WHERE id = ?"
        );
        $upit->execute([...$podaci, $vijest['status'], $id]);
        if (!$upit->rowCount()) {
            $postoji = $veza->prepare('SELECT id FROM vijesti WHERE id = ?');
            $postoji->execute([$id]);
            if (!$postoji->fetchColumn()) {
                apiOdgovor(404, ['greska' => 'Vijest nije pronađena.'], 'json');
            }
        }
        apiOdgovor(200, ['id' => $id, 'status' => $vijest['status']], 'json');
    } catch (PDOException $e) {
        $kod = (int) ($e->errorInfo[1] ?? 0);
        if ($kod === 1451 || $kod === 1452) {
            apiOdgovor(409, ['greska' => 'Operacija je u sukobu s povezanim zapisima.'], 'json');
        }
        apiOdgovor(503, ['greska' => 'Spremanje vijesti trenutačno nije dostupno.'], 'json');
    }
}
