<?php
require_once __DIR__ . '/db.php';

const OBJAVLJENE_VIJESTI = "v.status = 'objavljeno' AND v.objavljeno_at <= CURRENT_TIMESTAMP";
const OBLIKOVANI_SADRZAJ_VIJESTI = "<!-- php-kroz-vrijeme:oblikovani-tekst -->\n";

function popisObjavljenihVijesti(PDO $veza, string $trazi, int $kategorija, int $stranica): array
{
    $poStranici = 6;
    $uvjet = OBJAVLJENE_VIJESTI;
    $parametri = [];
    if ($trazi !== '') {
        $duljinaOznake = strlen(OBLIKOVANI_SADRZAJ_VIJESTI);
        $uvjet .= ' AND (LOCATE(?, v.naslov) > 0 OR LOCATE(?, v.sazetak) > 0 OR LOCATE(?, CASE
            WHEN LEFT(v.sadrzaj, ?) = ? THEN SUBSTRING(v.sadrzaj, ?) ELSE v.sadrzaj END) > 0)';
        $parametri = [$trazi, $trazi, $trazi, $duljinaOznake, OBLIKOVANI_SADRZAJ_VIJESTI, $duljinaOznake + 1];
    }
    if ($kategorija) {
        $uvjet .= ' AND v.kategorija_id = ?';
        $parametri[] = $kategorija;
    }

    $brojanje = $veza->prepare("SELECT COUNT(*) FROM vijesti v WHERE $uvjet");
    $brojanje->execute($parametri);
    $ukupno = (int) $brojanje->fetchColumn();
    $brojStranica = max(1, (int) ceil($ukupno / $poStranici));
    $stranica = min($stranica, $brojStranica);
    $pomak = ($stranica - 1) * $poStranici;

    $upit = $veza->prepare(
        "SELECT v.id, v.naslov, v.sazetak, v.naslovna_slika, v.naslovna_slika_alt,
                v.objavljeno_at, k.naziv AS kategorija, a.korisnicko_ime AS autor
         FROM vijesti v JOIN kategorije k ON k.id = v.kategorija_id
         JOIN korisnici a ON a.id = v.autor_id
         WHERE $uvjet ORDER BY v.objavljeno_at DESC, v.id DESC
         LIMIT $poStranici OFFSET $pomak"
    );
    $upit->execute($parametri);

    return [
        'vijesti' => $upit->fetchAll(PDO::FETCH_ASSOC),
        'stranica' => $stranica,
        'broj_stranica' => $brojStranica,
        'ukupno' => $ukupno,
    ];
}

function objavljenaVijest(PDO $veza, int $id): array|false
{
    $upit = $veza->prepare(
        'SELECT v.id, v.naslov, v.sazetak, v.sadrzaj, v.naslovna_slika, v.naslovna_slika_alt,
                v.objavljeno_at, k.naziv AS kategorija, a.korisnicko_ime AS autor
         FROM vijesti v JOIN kategorije k ON k.id = v.kategorija_id
         JOIN korisnici a ON a.id = v.autor_id
         WHERE v.id = ? AND ' . OBJAVLJENE_VIJESTI
    );
    $upit->execute([$id]);
    return $upit->fetch(PDO::FETCH_ASSOC);
}

function tekstVijesti(?string $tekst): string
{
    return htmlspecialchars($tekst ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sadrzajZaUredivanje(string $sadrzaj): string
{
    return str_starts_with($sadrzaj, OBLIKOVANI_SADRZAJ_VIJESTI)
        ? substr($sadrzaj, strlen(OBLIKOVANI_SADRZAJ_VIJESTI))
        : $sadrzaj;
}

function oblikujRedakVijesti(string $redak): string
{
    return preg_replace_callback(
        '~\*\*([^*]+)\*\*|\*([^*]+)\*~u',
        static fn (array $dio): string => isset($dio[2])
            ? '<em>' . $dio[2] . '</em>'
            : '<strong>' . $dio[1] . '</strong>',
        tekstVijesti($redak)
    ) ?? tekstVijesti($redak);
}

function prikaziSadrzajVijesti(string $sadrzaj): string
{
    if (!str_starts_with($sadrzaj, OBLIKOVANI_SADRZAJ_VIJESTI)) {
        return '<p>' . nl2br(tekstVijesti($sadrzaj), false) . '</p>';
    }

    $html = [];
    $stavke = [];
    foreach (preg_split('~\r\n|\n|\r~', sadrzajZaUredivanje($sadrzaj)) as $redak) {
        if (str_starts_with($redak, '- ')) {
            $stavke[] = '<li>' . oblikujRedakVijesti(substr($redak, 2)) . '</li>';
            continue;
        }
        if ($stavke) {
            $html[] = '<ul>' . implode('', $stavke) . '</ul>';
            $stavke = [];
        }
        if (str_starts_with($redak, '## ')) {
            $html[] = '<h3>' . oblikujRedakVijesti(substr($redak, 3)) . '</h3>';
        } elseif (trim($redak) !== '') {
            $html[] = '<p>' . oblikujRedakVijesti($redak) . '</p>';
        }
    }
    if ($stavke) {
        $html[] = '<ul>' . implode('', $stavke) . '</ul>';
    }

    return implode("\n", $html);
}

function slikaVijesti(?string $putanja): bool
{
    return $putanja !== null
        && preg_match('~\A(?:images|uploads)/(?:[\w-]+/)*[\w.-]+\.(?:jpe?g|png|webp|gif)\z~i', $putanja) === 1;
}

function prenesiSlikuVijesti(array $datoteka): string
{
    if (($datoteka['error'] ?? null) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Prijenos slike nije uspio. Najveća dopuštena veličina je 2 MB.');
    }

    $privremena = $datoteka['tmp_name'] ?? '';
    if (!is_string($privremena) || !is_uploaded_file($privremena) ||
        ($datoteka['size'] ?? 0) < 1 || $datoteka['size'] > 2 * 1024 * 1024) {
        throw new RuntimeException('Odaberi sliku veličine do 2 MB.');
    }

    $tip = (new finfo(FILEINFO_MIME_TYPE))->file($privremena);
    $nastavci = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($nastavci[$tip]) || @getimagesize($privremena) === false) {
        throw new RuntimeException('Odaberi ispravnu JPG, PNG ili WebP sliku.');
    }

    $mapa = __DIR__ . '/images/vijesti';
    if (!is_dir($mapa) && !@mkdir($mapa, 0755) && !is_dir($mapa)) {
        throw new RuntimeException('Mapa za naslovne slike nije dostupna.');
    }

    $naziv = bin2hex(random_bytes(16)) . '.' . $nastavci[$tip];
    if (!move_uploaded_file($privremena, $mapa . '/' . $naziv)) {
        throw new RuntimeException('Prijenos naslovne slike nije uspio.');
    }

    return 'images/vijesti/' . $naziv;
}
