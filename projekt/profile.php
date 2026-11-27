<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php', true, 303);
    exit;
}

function prikazi($vrijednost): string
{
    return htmlspecialchars((string) ($vrijednost ?? ''), ENT_QUOTES, 'UTF-8');
}

function brojZnakova(string $tekst): int
{
    $broj = preg_match_all('/./us', $tekst);
    return $broj === false ? 100000 : $broj;
}

function oznakaMjesta(?array $mjesto): string
{
    if (!$mjesto || empty($mjesto['naziv'])) {
        return '';
    }
    return (string) $mjesto['naziv'];
}

$greska = '';

try {
    $pdo = baza();
    $upit = $pdo->prepare(
        'SELECT k.id, k.korisnicko_ime, k.email, k.ime, k.prezime,
                k.opis_profila, k.mjesto_id, k.profilna_slika,
                u.naziv AS uloga,
                m.naziv, m.postanski_broj, m.zupanija
         FROM korisnici k
         JOIN uloge u ON u.id = k.uloga_id
         LEFT JOIN mjesta m ON m.id = k.mjesto_id
         WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $profil = $upit->fetch(PDO::FETCH_ASSOC);

    if (!$profil) {
        http_response_code(403);
        exit('Korisnički račun nije dostupan.');
    }
} catch (PDOException $e) {
    http_response_code(503);
    exit('Nije moguće učitati profil. Provjeri jesu li dodana polja ime, prezime, opis_profila i mjesto_id.');
}

$unos = [
    'ime' => $profil['ime'] ?? '',
    'prezime' => $profil['prezime'] ?? '',
    'opis_profila' => $profil['opis_profila'] ?? '',
    'mjesto_id' => $profil['mjesto_id'] ?? '',
    'mjesto_pretraga' => oznakaMjesta($profil),
    'postanski_broj' => $profil['postanski_broj'] ?? '',
    'zupanija' => $profil['zupanija'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $unos['ime'] = trim(polje('ime'));
    $unos['prezime'] = trim(polje('prezime'));
    $unos['opis_profila'] = trim(polje('opis_profila'));
    $unos['mjesto_id'] = trim(polje('mjesto_id'));
    $unos['mjesto_pretraga'] = trim(polje('mjesto_pretraga'));
    $unos['postanski_broj'] = '';
    $unos['zupanija'] = '';
    $odabranoMjesto = null;
    $ukloniSliku = isset($_POST['ukloni_sliku']) && $_POST['ukloni_sliku'] === '1';
    $datoteka = $_FILES['slika'] ?? null;
    $imaNoveSlike = is_array($datoteka) && ($datoteka['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if (!validanZahtjev()) {
        $greska = 'Zahtjev nije valjan. Osvježi stranicu i pokušaj ponovno.';
    } elseif (brojZnakova($unos['ime']) > 60 || brojZnakova($unos['prezime']) > 60) {
        $greska = 'Ime i prezime mogu imati najviše 60 znakova.';
    } elseif (brojZnakova($unos['opis_profila']) > 500) {
        $greska = 'Opis profila može imati najviše 500 znakova.';
    } elseif ($unos['mjesto_id'] === '' && $unos['mjesto_pretraga'] !== '') {
        $greska = 'Odaberi mjesto iz ponuđenih rezultata pretrage.';
    } elseif ($unos['mjesto_id'] !== '' && !ctype_digit($unos['mjesto_id'])) {
        $greska = 'Nevaljan odabir mjesta.';
    } elseif ($ukloniSliku && $imaNoveSlike) {
        $greska = 'Odaberi novu fotografiju ili uklanjanje postojeće, ne oboje.';
    }

    if ($greska === '' && $unos['mjesto_id'] !== '') {
        try {
            $provjeraMjesta = $pdo->prepare(
                'SELECT id, naziv, postanski_broj, zupanija FROM mjesta WHERE id = ?'
            );
            $provjeraMjesta->execute([(int) $unos['mjesto_id']]);
            $odabranoMjesto = $provjeraMjesta->fetch(PDO::FETCH_ASSOC);
            if (!$odabranoMjesto || oznakaMjesta($odabranoMjesto) !== $unos['mjesto_pretraga']) {
                $greska = 'Odaberi valjano mjesto iz ponuđenih rezultata.';
            } else {
                $unos['postanski_broj'] = $odabranoMjesto['postanski_broj'];
                $unos['zupanija'] = $odabranoMjesto['zupanija'];
            }
        } catch (PDOException $e) {
            $greska = 'Trenutačno nije moguće provjeriti mjesto.';
        }
    }

    $novaPutanja = null;
    if ($greska === '' && $imaNoveSlike) {
        if (!isset($datoteka['error']) || $datoteka['error'] !== UPLOAD_ERR_OK) {
            $greska = 'Fotografija nije učitana. Pokušaj ponovno.';
        } elseif ($datoteka['size'] > 2 * 1024 * 1024) {
            $greska = 'Fotografija mora biti manja od 2 MB.';
        } elseif (!is_uploaded_file($datoteka['tmp_name'])) {
            $greska = 'Nevaljana učitana datoteka.';
        } else {
            $provjeraSlike = @getimagesize($datoteka['tmp_name']);
            $tipSlike = (new finfo(FILEINFO_MIME_TYPE))->file($datoteka['tmp_name']);
            $dozvoljeno = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp'
            ];
            if (!$provjeraSlike || !isset($dozvoljeno[$tipSlike]) ||
                $provjeraSlike['mime'] !== $tipSlike ||
                $provjeraSlike[0] > 4000 || $provjeraSlike[1] > 4000) {
                $greska = 'Dopuštene su valjane JPG, PNG ili WebP fotografije do 4000 × 4000 piksela.';
            } else {
                $mapa = __DIR__ . '/images/profiles';
                if (!is_dir($mapa) && !mkdir($mapa, 0755, true) && !is_dir($mapa)) {
                    $greska = 'Nije moguće napraviti mapu za fotografije.';
                } else {
                    $imeDatoteke = bin2hex(random_bytes(16)) . '.' . $dozvoljeno[$tipSlike];
                    $novaPutanja = 'images/profiles/' . $imeDatoteke;
                    if (!move_uploaded_file($datoteka['tmp_name'], $mapa . '/' . $imeDatoteke)) {
                        $greska = 'Nije moguće spremiti fotografiju.';
                        $novaPutanja = null;
                    }
                }
            }
        }
    }

    if ($greska === '') {
        $slikaZaBazu = $novaPutanja ?? ($ukloniSliku ? null : $profil['profilna_slika']);
        try {
            $spremi = $pdo->prepare(
                'UPDATE korisnici
                 SET ime = ?, prezime = ?, opis_profila = ?, mjesto_id = ?, profilna_slika = ?
                 WHERE id = ? AND aktivan = 1'
            );
            $spremi->execute([
                $unos['ime'] !== '' ? $unos['ime'] : null,
                $unos['prezime'] !== '' ? $unos['prezime'] : null,
                $unos['opis_profila'] !== '' ? $unos['opis_profila'] : null,
                $unos['mjesto_id'] !== '' ? (int) $unos['mjesto_id'] : null,
                $slikaZaBazu,
                $_SESSION['user_id'],
            ]);

            $staraPutanja = (string) ($profil['profilna_slika'] ?? '');
            if (($novaPutanja !== null || $ukloniSliku) &&
                preg_match('~^images/profiles/[a-f0-9]{32}\.(jpg|png|webp)$~', $staraPutanja)) {
                @unlink(__DIR__ . '/' . $staraPutanja);
            }

            header('Location: profile.php?spremljeno=1', true, 303);
            exit;
        } catch (PDOException $e) {
            if ($novaPutanja !== null) {
                @unlink(__DIR__ . '/' . $novaPutanja);
            }
            $greska = 'Spremanje profila trenutačno nije uspjelo.';
        }
    }
}

require 'header.php';
require 'nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="profile-page">
    <section class="profile-card">
        <div class="profile-top">
            <?php if (!empty($profil['profilna_slika'])): ?>
                <img class="profile-avatar-img" src="profile_photo.php?id=<?= (int) $_SESSION['user_id'] ?>" alt="Profilna fotografija">
            <?php else: ?>
                <div class="profile-avatar" aria-hidden="true">👤</div>
            <?php endif; ?>
            <div>
                <h2><?= prikazi($profil['korisnicko_ime']) ?></h2>
                <p>Moj korisnički profil · <?= prikazi(ucfirst($profil['uloga'])) ?></p>
            </div>
        </div>

        <div class="profile-content">
            <h3>Uredi profil</h3>
            <p class="profile-intro">Unesi podatke koje želiš podijeliti. Sva polja nisu obavezna.</p>

            <?php if (isset($_GET['spremljeno'])): ?>
                <p class="profile-message success" role="status">Promjene su uspješno spremljene.</p>
            <?php endif; ?>
            <?php if ($greska !== ''): ?>
                <p class="profile-message error" role="alert"><?= prikazi($greska) ?></p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="profile-form">
                <input type="hidden" name="csrf" value="<?= prikazi($_SESSION['csrf']) ?>">

                <div class="profile-grid">
                    <div class="profile-field">
                        <label for="ime">Ime</label>
                        <input id="ime" name="ime" maxlength="60" value="<?= prikazi($unos['ime']) ?>" placeholder="Ime">
                    </div>
                    <div class="profile-field">
                        <label for="prezime">Prezime</label>
                        <input id="prezime" name="prezime" maxlength="60" value="<?= prikazi($unos['prezime']) ?>" placeholder="Prezime">
                    </div>
                </div>

                <div class="profile-field place-wrapper" id="place-wrapper">
                    <label for="mjesto-pretraga">Naselje / mjesto stanovanja</label>
                    <input id="mjesto-pretraga" name="mjesto_pretraga" autocomplete="off"
                           placeholder="Upiši barem 2 slova..."
                           value="<?= prikazi($unos['mjesto_pretraga']) ?>"
                           aria-describedby="mjesto-uputa">
                    <input type="hidden" name="mjesto_id" id="mjesto-id" value="<?= prikazi($unos['mjesto_id']) ?>">
                    <ul class="place-results" id="mjesta-rezultati"></ul>
                    <small id="mjesto-uputa">Odaberi jedan od ponuđenih rezultata.</small>
                </div>

                <div class="profile-grid">
                    <div class="profile-field">
                        <label for="postanski-broj">Poštanski broj</label>
                        <input id="postanski-broj" value="<?= prikazi($unos['postanski_broj']) ?>" readonly>
                    </div>
                    <div class="profile-field">
                        <label for="zupanija">Županija</label>
                        <input id="zupanija" value="<?= prikazi($unos['zupanija']) ?>" readonly>
                    </div>
                </div>

                <div class="profile-field">
                    <label for="opis-profila">O meni</label>
                    <textarea id="opis-profila" name="opis_profila" maxlength="500" rows="4"
                              placeholder="Napiši nekoliko riječi o sebi..."><?= prikazi($unos['opis_profila']) ?></textarea>
                </div>

                <div class="profile-field">
                    <label for="slika">Profilna fotografija</label>
                    <input id="slika" name="slika" type="file" accept="image/jpeg,image/png,image/webp">
                    <small>JPG, PNG ili WebP · najviše 2 MB</small>
                    <?php if (!empty($profil['profilna_slika'])): ?>
                        <label class="profile-remove"><input type="checkbox" name="ukloni_sliku" value="1"> Ukloni postojeću fotografiju</label>
                    <?php endif; ?>
                </div>

                <div class="profile-readonly">
                    <strong>Podaci računa:</strong>
                    <?= prikazi($profil['korisnicko_ime']) ?> · <?= prikazi($profil['email']) ?>
                </div>
                <button class="profile-save" type="submit">Spremi promjene</button>
            </form>
            <div class="profile-links">
            <a href="change_password.php" class="security-back">Promijeni lozinku</a>
            <a href="privacy.php" class="security-back">Postavke privatnosti</a>
            <a href="public_profile.php?id=<?= (int) $_SESSION['user_id'] ?>" class="security-back">Moj javni profil</a>
            </div>
        </div>
    </section>
</main>

<script src="profile_place.js" defer></script>
<?php require 'footer.php'; ?>
