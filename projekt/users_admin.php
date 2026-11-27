<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

header('Cache-Control: no-store');
$greska = '';
$poruka = $_SESSION['korisnici_poruka'] ?? '';
unset($_SESSION['korisnici_poruka']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$mojId = (int) $_SESSION['user_id'];
$korisnici = null;
$profil = false;
$polja = ['korisnicko_ime' => 'Korisničko ime', 'email' => 'E-mail', 'ime' => 'Ime', 'prezime' => 'Prezime'];
$privatnost = ['javno_ime' => 'Ime', 'javno_prezime' => 'Prezime', 'javno_mjesto' => 'Mjesto',
               'javni_opis' => 'Opis', 'javna_slika' => 'Fotografija'];

function korisnikHtml(mixed $vrijednost): string
{
    return htmlspecialchars((string) $vrijednost, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function obrisiDatotekuProfila(?string $putanja): void
{
    if ($putanja && preg_match('~\Aimages/profiles/[a-f0-9]{32}\.(jpg|png|webp)\z~', $putanja)) {
        @unlink(__DIR__ . '/' . $putanja);
    }
}

try {
    $veza = baza();
    $upis = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($upis) {
        $veza->beginTransaction();
        $veza->query("SELECT id FROM uloge WHERE naziv = 'administrator' FOR UPDATE")->fetchColumn();
    }
    $upit = $veza->prepare(
        'SELECT k.uloga_id FROM korisnici k JOIN uloge u ON u.id = k.uloga_id
         WHERE k.id = ? AND k.aktivan = 1 AND u.naziv = ?'
    );
    $upit->execute([$mojId, 'administrator']);
    $adminUlogaId = (int) $upit->fetchColumn();
    if (!$adminUlogaId) {
        http_response_code(403);
        $greska = 'Upravljanje korisnicima dostupno je administratorima.';
    } elseif ($upis && (!$id || !validanZahtjev())) {
        http_response_code(403);
        $greska = 'Neispravan zahtjev. Osvježi stranicu i pokušaj ponovno.';
    } elseif ($id === false) {
        http_response_code(400);
        $greska = 'Oznaka korisnika nije valjana.';
    } elseif ($id) {
        $upit = $veza->prepare(
            'SELECT k.id, k.korisnicko_ime, k.email, k.ime, k.prezime, k.opis_profila, k.mjesto_id, k.profilna_slika,
                    k.uloga_id, k.aktivan, k.javno_ime, k.javno_prezime, k.javno_mjesto, k.javni_opis, k.javna_slika,
                    m.naziv AS mjesto
             FROM korisnici k LEFT JOIN mjesta m ON m.id = k.mjesto_id WHERE k.id = ?' . ($upis ? ' FOR UPDATE' : '')
        );
        $upit->execute([$id]);
        $profil = $upit->fetch(PDO::FETCH_ASSOC);
        if (!$profil) {
            http_response_code(404);
            $greska = 'Korisnik nije pronađen.';
        } else {
            $uloge = $veza->query('SELECT id, naziv FROM uloge ORDER BY naziv')->fetchAll(PDO::FETCH_KEY_PAIR);
        }
    }

    if ($adminUlogaId && !$greska) {
        if (!$id) {
            $korisnici = $veza->query(
                'SELECT k.id, k.korisnicko_ime, k.aktivan, u.naziv AS uloga
                 FROM korisnici k JOIN uloge u ON u.id = k.uloga_id ORDER BY k.korisnicko_ime'
            )->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($upis && polje('radnja') === 'obrisi') {
            if ($id === $mojId) {
                $greska = 'Vlastiti administratorski račun ne možeš obrisati.';
            } else {
                $upit = $veza->prepare('DELETE FROM korisnici WHERE id = ?');
                $upit->execute([$id]);
                $veza->commit();
                obrisiDatotekuProfila($profil['profilna_slika']);
                $_SESSION['korisnici_poruka'] = 'Korisnički račun je obrisan.';
                header('Location: users_admin.php', true, 303);
                exit;
            }
        } elseif ($upis && polje('radnja') === 'lozinka') {
            $novaLozinka = polje('nova_lozinka');
            if ($id === $mojId) {
                $greska = 'Za vlastiti račun koristi obrazac Promijeni lozinku.';
            } elseif (strlen($novaLozinka) < 8 || strlen($novaLozinka) > 72 || str_contains($novaLozinka, "\0")) {
                $greska = 'Nova lozinka mora imati između 8 i 72 bajta.';
            } elseif ($novaLozinka !== polje('potvrda_lozinke')) {
                $greska = 'Lozinke se ne podudaraju.';
            } else {
                $upit = $veza->prepare(
                    'UPDATE korisnici SET lozinka_hash = ?, verzija_sesije = verzija_sesije + 1 WHERE id = ?'
                );
                $upit->execute([password_hash($novaLozinka, PASSWORD_DEFAULT), $id]);
                $veza->commit();
                $_SESSION['korisnici_poruka'] = 'Nova lozinka je postavljena.';
                header('Location: users_admin.php?id=' . $id, true, 303);
                exit;
            }
        } elseif ($upis && polje('radnja') === 'spremi') {
            foreach (array_keys($polja) as $polje) {
                $profil[$polje] = trim(polje($polje));
            }
            $profil['opis_profila'] = trim(polje('opis_profila'));
            $ulogaId = filter_var(polje('uloga_id'), FILTER_VALIDATE_INT);
            $aktivan = (int) (polje('aktivan') === '1');
            $mjesto = polje('mjesto_id');
            $mjestoId = $mjesto === '' ? null : filter_var($mjesto, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $nazivMjesta = trim(polje('mjesto'));
            if ($mjestoId) {
                $upit = $veza->prepare('SELECT naziv FROM mjesta WHERE id = ?');
                $upit->execute([$mjestoId]);
                $nazivIzBaze = $upit->fetchColumn();
                if ($nazivIzBaze === false || $nazivIzBaze !== $nazivMjesta) {
                    $mjestoId = false;
                }
            }
            if (!preg_match('/\A[\p{L}\p{N}_.-]{3,60}\z/u', $profil['korisnicko_ime']) ||
                !filter_var($profil['email'], FILTER_VALIDATE_EMAIL) || strlen($profil['email']) > 254) {
                $greska = 'Unesi valjano korisničko ime i e-mail adresu.';
            } elseif (mb_strlen($profil['ime']) > 60 || mb_strlen($profil['prezime']) > 60 ||
                      mb_strlen($profil['opis_profila']) > 500) {
                $greska = 'Ime i prezime mogu imati do 60 znakova, a opis do 500.';
            } elseif (!isset($uloge[$ulogaId]) || ($id === $mojId && (!$aktivan || $ulogaId !== $adminUlogaId))) {
                $greska = 'Odaberi valjanu ulogu. Vlastiti račun mora ostati aktivan administrator.';
            } elseif ($mjestoId === false || ($mjestoId === null && $nazivMjesta !== '')) {
                $greska = 'Odaberi mjesto iz rezultata pretraživanja ili ostavi prazno polje.';
            } else {
                $upit = $veza->prepare(
                    'UPDATE korisnici SET korisnicko_ime = ?, email = ?, ime = ?, prezime = ?, opis_profila = ?,
                     mjesto_id = ?, uloga_id = ?, aktivan = ?,
                     profilna_slika = IF(? = 1, NULL, profilna_slika),
                     javno_ime = ?, javno_prezime = ?, javno_mjesto = ?, javni_opis = ?, javna_slika = ?
                     WHERE id = ?'
                );
                $upit->execute([
                    $profil['korisnicko_ime'], $profil['email'], $profil['ime'] ?: null,
                    $profil['prezime'] ?: null, $profil['opis_profila'] ?: null, $mjestoId, $ulogaId, $aktivan,
                    (int) (polje('ukloni_sliku') === '1'),
                    ...array_map(static fn (string $polje): int => (int) (polje($polje) === '1'), array_keys($privatnost)),
                    $id,
                ]);
                $veza->commit();
                if (polje('ukloni_sliku') === '1') {
                    obrisiDatotekuProfila($profil['profilna_slika']);
                }
                $_SESSION['korisnici_poruka'] = 'Korisnički profil je spremljen.';
                header('Location: users_admin.php?id=' . $id, true, 303);
                exit;
            }
        } elseif ($upis) {
            http_response_code(400);
            $greska = 'Odaberi valjanu radnju.';
        }
    }
} catch (PDOException $e) {
    $greska = match ((int) ($e->errorInfo[1] ?? 0)) {
        1062 => 'Korisničko ime ili e-mail već se koristi.',
        1451 => 'Račun ima povezane vijesti ili zapise na forumu. Možeš ga deaktivirati ili prvo riješiti povezane zapise.',
        default => 'Upravljanje korisnicima trenutačno nije dostupno.',
    };
}
if (isset($veza) && $veza->inTransaction()) {
    $veza->rollBack();
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if (!empty($adminUlogaId)): ?>
        <?php $adminUloga = 'administrator'; $adminStranica = 'korisnici'; require __DIR__ . '/admin_nav.php'; ?>
    <?php endif; ?>
    <div class="admin-content">
        <h2>Upravljanje korisnicima</h2>
        <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= korisnikHtml($greska) ?></p><?php endif; ?>
        <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= korisnikHtml($poruka) ?></p><?php endif; ?>
        <?php if ($korisnici !== null): ?>
            <ul>
                <?php foreach ($korisnici as $racun): ?>
                    <li><a href="?id=<?= (int) $racun['id'] ?>"><?= korisnikHtml($racun['korisnicko_ime']) ?></a>
                        · <?= korisnikHtml($racun['uloga']) ?> · <?= $racun['aktivan'] ? 'Aktivan' : 'Deaktiviran' ?></li>
                <?php endforeach; ?>
            </ul>
        <?php elseif ($profil): ?>
            <p><a href="users_admin.php">Svi korisnici</a></p>
            <section class="news-card">
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= korisnikHtml($_SESSION['csrf']) ?>">
                    <?php foreach ($polja as $polje => $oznaka): ?>
                        <label><?= $oznaka ?>
                            <input name="<?= $polje ?>" value="<?= korisnikHtml($profil[$polje]) ?>"
                                   <?= $polje === 'email' ? 'type="email" maxlength="254" required' : 'maxlength="60"' ?>
                                   <?= $polje === 'korisnicko_ime' ? 'required' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                    <label>Opis profila <textarea name="opis_profila" rows="4" maxlength="500"><?= "\n" . korisnikHtml($profil['opis_profila']) ?></textarea></label>
                    <div id="place-wrapper" class="place-wrapper">
                        <label for="mjesto-pretraga">Mjesto stanovanja</label>
                        <input name="mjesto" id="mjesto-pretraga" autocomplete="off" value="<?= korisnikHtml($profil['mjesto']) ?>">
                        <input type="hidden" name="mjesto_id" id="mjesto-id" value="<?= korisnikHtml($profil['mjesto_id']) ?>">
                        <ul id="mjesta-rezultati" class="place-results"></ul>
                    </div>
                    <label>Uloga
                        <select name="uloga_id">
                            <?php foreach ($uloge as $ulogaId => $naziv): ?>
                                <option value="<?= (int) $ulogaId ?>" <?= (int) $profil['uloga_id'] === (int) $ulogaId ? 'selected' : '' ?>><?= korisnikHtml($naziv) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label><input type="checkbox" name="aktivan" value="1" <?= $profil['aktivan'] ? 'checked' : '' ?>> Aktivan račun</label>
                    <?php if ($profil['profilna_slika']): ?>
                        <label><input type="checkbox" name="ukloni_sliku" value="1"> Ukloni profilnu fotografiju</label>
                    <?php endif; ?>
                    <fieldset>
                        <legend>Javno vidljivi podaci</legend>
                        <?php foreach ($privatnost as $polje => $oznaka): ?>
                            <label><input type="checkbox" name="<?= $polje ?>" value="1" <?= $profil[$polje] ? 'checked' : '' ?>> <?= $oznaka ?></label>
                        <?php endforeach; ?>
                    </fieldset>
                    <button class="auth-button" type="submit" name="radnja" value="spremi">Spremi promjene</button>
                </form>
                <?php if ($id !== $mojId): ?>
                    <details class="cms-delete" <?= $greska && polje('radnja') === 'lozinka' ? 'open' : '' ?>>
                        <summary>Postavi novu lozinku</summary>
                        <form method="post" class="auth-form">
                            <input type="hidden" name="csrf" value="<?= korisnikHtml($_SESSION['csrf']) ?>">
                            <label>Nova lozinka
                                <input type="password" name="nova_lozinka" autocomplete="new-password" minlength="8" required>
                            </label>
                            <label>Ponovi novu lozinku
                                <input type="password" name="potvrda_lozinke" autocomplete="new-password" minlength="8" required>
                            </label>
                            <button class="auth-button" type="submit" name="radnja" value="lozinka">Postavi lozinku</button>
                        </form>
                    </details>
                    <form class="cms-delete" method="post" onsubmit="return confirm('Trajno obrisati korisnički račun?')">
                        <input type="hidden" name="csrf" value="<?= korisnikHtml($_SESSION['csrf']) ?>">
                        <button class="cms-category-button cms-category-danger" type="submit" name="radnja" value="obrisi">Obriši korisnički račun</button>
                    </form>
                <?php else: ?>
                    <p><a href="change_password.php">Promijeni vlastitu lozinku</a></p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>
<?php if ($profil): ?><script src="profile_place.js" defer></script><?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
