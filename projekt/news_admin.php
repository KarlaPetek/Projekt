<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/news_helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';
$poruka = $_SESSION['cms_poruka'] ?? '';
unset($_SESSION['cms_poruka']);
$prikazKategorija = ($_GET['prikaz'] ?? '') === 'kategorije';
$spreman = false;
$prenesenaSlika = null;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$zapisDostupan = !$id;
$obrazac = ['naslov' => '', 'sazetak' => '', 'sadrzaj' => '', 'kategorija_id' => '',
            'naslovna_slika' => '', 'naslovna_slika_alt' => '', 'status' => 'skica'];

try {
    $veza = baza();
    $racun = $veza->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id WHERE k.id = ? AND k.aktivan = 1'
    );
    $racun->execute([$_SESSION['user_id']]);
    $adminUloga = $racun->fetchColumn();
    if (!in_array($adminUloga, ['administrator', 'urednik'], true)) {
        http_response_code(403);
        $greska = 'CMS je dostupan urednicima i administratorima.';
    } else {
        $administrator = $adminUloga === 'administrator';
        $mozeUpravljatiKategorijama = $administrator;
        if ($id) {
            $upit = $veza->prepare('SELECT * FROM vijesti WHERE id = ?');
            $upit->execute([$id]);
            $vijest = $upit->fetch(PDO::FETCH_ASSOC);
            if (!$vijest) {
                http_response_code(404);
                $greska = 'Vijest nije pronađena.';
            } elseif (!$administrator && (int) $vijest['autor_id'] !== (int) $_SESSION['user_id']) {
                http_response_code(403);
                $greska = 'Urednik može uređivati samo vlastite vijesti.';
            } else {
                $obrazac = $vijest;
                $zapisDostupan = true;
            }
        }

        if (!$greska && $_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!validanZahtjev()) {
                http_response_code(400);
                $greska = 'Neispravan zahtjev. Osvježi stranicu.';
            } elseif ($adminUloga === 'urednik' &&
                in_array(polje('radnja'), ['obrisi', 'uredi_kategoriju', 'obrisi_kategoriju'], true)) {
                http_response_code(403);
                $greska = 'Urednik može dodavati kategorije te dodavati i uređivati vlastite vijesti.';
            } elseif (in_array(polje('radnja'), ['kategorija', 'uredi_kategoriju', 'obrisi_kategoriju'], true)) {
                $radnjaKategorije = polje('radnja');
                $naziv = trim(polje('naziv'));
                $idKategorije = filter_var(polje('id_kategorije'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($radnjaKategorije !== 'kategorija' && !$idKategorije) {
                    $greska = 'Odaberi valjanu kategoriju.';
                } elseif ($radnjaKategorije !== 'obrisi_kategoriju' && ($naziv === '' || mb_strlen($naziv) > 100)) {
                    $greska = 'Unesi naziv kategorije do 100 znakova.';
                } elseif ($radnjaKategorije === 'kategorija') {
                    $upit = $veza->prepare('INSERT INTO kategorije (naziv) VALUES (?)');
                    $upit->execute([$naziv]);
                    $_SESSION['cms_poruka'] = 'Kategorija je dodana.';
                } elseif ($radnjaKategorije === 'uredi_kategoriju') {
                    $upit = $veza->prepare('UPDATE kategorije SET naziv = ? WHERE id = ?');
                    $upit->execute([$naziv, $idKategorije]);
                    $_SESSION['cms_poruka'] = $upit->rowCount() ? 'Kategorija je preimenovana.' : 'Naziv kategorije nije promijenjen.';
                } else {
                    $upit = $veza->prepare('DELETE FROM kategorije WHERE id = ?');
                    $upit->execute([$idKategorije]);
                    $_SESSION['cms_poruka'] = $upit->rowCount() ? 'Kategorija je obrisana.' : 'Kategorija više ne postoji.';
                }
            } elseif (polje('radnja') === 'obrisi' && $id) {
                $upit = $veza->prepare('DELETE FROM vijesti WHERE id = ?');
                $upit->execute([$id]);
                $_SESSION['cms_poruka'] = 'Vijest je obrisana.';
            } elseif (in_array(polje('radnja'), ['skica', 'objavljeno'], true)) {
                $prethodniSadrzaj = $obrazac['sadrzaj'];
                foreach (['naslov', 'sazetak', 'sadrzaj', 'kategorija_id', 'naslovna_slika_alt'] as $kljuc) {
                    $obrazac[$kljuc] = trim(polje($kljuc));
                }
                $status = polje('radnja');
                $sadrzajZaBazu = $id && $obrazac['sadrzaj'] === trim(sadrzajZaUredivanje($prethodniSadrzaj))
                    ? $prethodniSadrzaj
                    : OBLIKOVANI_SADRZAJ_VIJESTI . $obrazac['sadrzaj'];
                $kategorijaId = filter_var($obrazac['kategorija_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $kategorija = $veza->prepare('SELECT id FROM kategorije WHERE id = ?');
                $kategorija->execute([$kategorijaId ?: 0]);
                $slika = $obrazac['naslovna_slika'];
                $datoteka = $_FILES['nova_slika'] ?? null;
                $imaPrijenos = is_array($datoteka) && ($datoteka['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                if ($obrazac['naslov'] === '' || mb_strlen($obrazac['naslov']) > 200 || !$kategorija->fetchColumn()) {
                    $greska = 'Unesi naslov do 200 znakova i odaberi kategoriju.';
                } elseif ($status === 'objavljeno' && ($obrazac['sazetak'] === '' || $obrazac['sadrzaj'] === '')) {
                    $greska = 'Za objavu su potrebni sažetak i sadržaj.';
                } elseif (strlen($obrazac['sazetak']) > 65535 || strlen($sadrzajZaBazu) > 16777215) {
                    $greska = 'Sažetak ili sadržaj je predugačak.';
                } elseif (mb_strlen($obrazac['naslovna_slika_alt']) > 255) {
                    $greska = 'Opis slike može sadržavati do 255 znakova.';
                } elseif ($imaPrijenos) {
                    try {
                        $prenesenaSlika = prenesiSlikuVijesti($datoteka);
                        $slika = $prenesenaSlika;
                    } catch (RuntimeException $e) {
                        $greska = $e->getMessage();
                    }
                }

                if (!$greska) {
                    $podaci = [$obrazac['naslov'], $obrazac['sazetak'], $sadrzajZaBazu, $kategorijaId,
                               $slika === '' ? null : $slika, $obrazac['naslovna_slika_alt'], $status];
                    if ($id) {
                        $upit = $veza->prepare(
                            "UPDATE vijesti SET naslov = ?, sazetak = ?, sadrzaj = ?, kategorija_id = ?,
                             naslovna_slika = ?, naslovna_slika_alt = ?, status = ?,
                             objavljeno_at = CASE WHEN ? = 'objavljeno'
                                                  THEN COALESCE(objavljeno_at, CURRENT_TIMESTAMP) ELSE NULL END
                             WHERE id = ?"
                        );
                        $upit->execute([...$podaci, $status, $id]);
                    } else {
                        $upit = $veza->prepare(
                            "INSERT INTO vijesti (naslov, sazetak, sadrzaj, kategorija_id, naslovna_slika,
                             naslovna_slika_alt, status, autor_id, objavljeno_at)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, IF(? = 'objavljeno', CURRENT_TIMESTAMP, NULL))"
                        );
                        $upit->execute([...$podaci, $_SESSION['user_id'], $status]);
                    }
                    $prenesenaSlika = null;
                    $_SESSION['cms_poruka'] = $status === 'objavljeno' ? 'Vijest je objavljena.' : 'Skica je spremljena.';
                }
            } else {
                http_response_code(400);
                $greska = 'Odaberi valjanu radnju.';
            }

            if (!$greska) {
                header('Location: ' . (isset($radnjaKategorije) ? 'news_admin.php?prikaz=kategorije' : 'news_admin.php'), true, 303);
                exit;
            }
        }

        if ($zapisDostupan) {
            $kategorije = $veza->query('SELECT id, naziv FROM kategorije ORDER BY naziv')->fetchAll(PDO::FETCH_ASSOC);
            $upit = $veza->prepare(
                'SELECT v.id, v.naslov, v.status, k.naziv AS kategorija FROM vijesti v
                 JOIN kategorije k ON k.id = v.kategorija_id
                 WHERE (? = 1 OR v.autor_id = ?) ORDER BY v.azurirano_at DESC, v.id DESC'
            );
            $upit->execute([(int) $administrator, (int) $_SESSION['user_id']]);
            $vijesti = $upit->fetchAll(PDO::FETCH_ASSOC);
            $spreman = true;
        }
    }
} catch (PDOException $e) {
    if ($prenesenaSlika !== null) {
        @unlink(__DIR__ . '/' . $prenesenaSlika);
    }
    $kodBaze = (int) ($e->errorInfo[1] ?? 0);
    $radnja = polje('radnja');
    if ($kodBaze === 1062 && in_array($radnja, ['kategorija', 'uredi_kategoriju'], true)) {
        $_SESSION['cms_greska'] = 'Kategorija s tim nazivom već postoji.';
        header('Location: news_admin.php?prikaz=kategorije', true, 303);
        exit;
    }
    if ($kodBaze === 1451 && $radnja === 'obrisi_kategoriju') {
        $_SESSION['cms_greska'] = 'Kategorija se koristi u vijestima. Prvo ih premjesti u drugu kategoriju.';
        header('Location: news_admin.php?prikaz=kategorije', true, 303);
        exit;
    }
    http_response_code(500);
    $greska = 'CMS nije mogao učitati ili spremiti podatke. Pokušaj ponovno.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
$greskaKategorije = $spreman ? ($_SESSION['cms_greska'] ?? '') : '';
unset($_SESSION['cms_greska']);
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if ($spreman): ?>
        <?php
        $adminStranica = $prikazKategorija ? 'kategorije' : 'vijesti';
        require __DIR__ . '/admin_nav.php';
        ?>
    <?php endif; ?>
    <div class="admin-content">
    <h2><?= $prikazKategorija ? 'Kategorije vijesti' : 'Upravljanje vijestima' ?></h2>
    <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= tekstVijesti($greska) ?></p><?php endif; ?>
    <?php if ($greskaKategorije): ?><p class="auth-alert auth-error" role="alert"><?= tekstVijesti($greskaKategorije) ?></p><?php endif; ?>
    <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= tekstVijesti($poruka) ?></p><?php endif; ?>

    <?php if ($spreman && $prikazKategorija): ?>
            <section class="news-card category-manager" id="kategorije">
                <h3>Dodaj kategoriju</h3>
                <form method="post" action="news_admin.php?prikaz=kategorije" class="cms-category-add">
                    <input type="hidden" name="csrf" value="<?= tekstVijesti($_SESSION['csrf']) ?>">
                    <label for="nova-kategorija">Nova kategorija</label>
                    <div>
                        <input id="nova-kategorija" name="naziv" maxlength="100" required>
                        <button class="cms-category-button cms-category-primary" type="submit" name="radnja" value="kategorija">Dodaj</button>
                    </div>
                </form>

                <h3>Postojeće kategorije (<?= count($kategorije) ?>)</h3>
                <?php if ($kategorije): ?>
                    <ul class="cms-category-list">
                        <?php foreach ($kategorije as $stavka): ?>
                            <li>
                                <?php if ($mozeUpravljatiKategorijama): ?>
                                <details>
                                    <summary>
                                        <span><?= tekstVijesti($stavka['naziv']) ?></span>
                                        <span class="cms-category-button cms-category-toggle">
                                            <span>Uredi</span><span>Zatvori</span>
                                        </span>
                                    </summary>
                                    <form method="post" action="news_admin.php?prikaz=kategorije" class="cms-category-edit">
                                        <input type="hidden" name="csrf" value="<?= tekstVijesti($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="id_kategorije" value="<?= (int) $stavka['id'] ?>">
                                        <label>Naziv kategorije
                                            <input name="naziv" maxlength="100" required value="<?= tekstVijesti($stavka['naziv']) ?>">
                                        </label>
                                        <div class="cms-actions">
                                            <button class="cms-category-button cms-category-primary" type="submit" name="radnja" value="uredi_kategoriju">Spremi naziv</button>
                                            <button class="cms-category-button cms-category-danger" type="submit" name="radnja" value="obrisi_kategoriju" formnovalidate
                                                    onclick="return confirm('Trajno obrisati ovu kategoriju?')">Obriši</button>
                                        </div>
                                    </form>
                                </details>
                                <?php else: ?>
                                    <span><?= tekstVijesti($stavka['naziv']) ?></span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

            </section>
    <?php elseif ($spreman): ?>
        <div class="news-grid cms-grid">
            <section class="news-card">
                <h3><?= $id ? 'Uredi vijest' : 'Nova vijest' ?></h3>
                <?php if ($id): ?><p><a href="news_admin.php">Nova vijest</a></p><?php endif; ?>
                <?php if ($kategorije): ?>
                    <form method="post" enctype="multipart/form-data" class="auth-form">
                        <input type="hidden" name="csrf" value="<?= tekstVijesti($_SESSION['csrf']) ?>">
                        <label>Naslov <input name="naslov" maxlength="200" required value="<?= tekstVijesti($obrazac['naslov']) ?>"></label>
                        <label>Kategorija
                            <select name="kategorija_id" required>
                                <option value="">Odaberi kategoriju</option>
                                <?php foreach ($kategorije as $stavka): ?>
                                    <option value="<?= (int) $stavka['id'] ?>" <?= (int) $obrazac['kategorija_id'] === (int) $stavka['id'] ? 'selected' : '' ?>>
                                        <?= tekstVijesti($stavka['naziv']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Sažetak <textarea name="sazetak" rows="3"><?= tekstVijesti($obrazac['sazetak']) ?></textarea></label>
                        <div>
                            <label for="sadrzaj-vijesti">Sadržaj</label>
                            <div class="cms-actions" id="oblikovanje-vijesti" role="group" aria-label="Oblikovanje sadržaja" hidden>
                                <button type="button" data-format="bold">Podebljano</button>
                                <button type="button" data-format="italic">Kurziv</button>
                                <button type="button" data-format="heading">Podnaslov</button>
                                <button type="button" data-format="list">Popis</button>
                            </div>
                            <textarea id="sadrzaj-vijesti" name="sadrzaj" rows="10"><?= "\n" . tekstVijesti(sadrzajZaUredivanje($obrazac['sadrzaj'])) ?></textarea>
                        </div>
                        <label><?= $obrazac['naslovna_slika'] ? 'Zamijeni naslovnu sliku' : 'Učitaj naslovnu sliku' ?>
                            <input type="file" name="nova_slika" accept=".jpg,.jpeg,.png,.webp">
                            <small>JPG, PNG ili WebP · do 2 MB</small>
                        </label>
                        <label>Opis slike <input name="naslovna_slika_alt" maxlength="255" value="<?= tekstVijesti($obrazac['naslovna_slika_alt']) ?>"></label>
                        <div class="cms-actions">
                            <?php if ($obrazac['status'] === 'objavljeno'): ?>
                                <button class="auth-button" type="submit" name="radnja" value="objavljeno">Spremi objavu</button>
                                <button class="auth-button" type="submit" name="radnja" value="skica">Povuci u skice</button>
                            <?php else: ?>
                                <button class="auth-button" type="submit" name="radnja" value="skica">Spremi skicu</button>
                                <button class="auth-button" type="submit" name="radnja" value="objavljeno">Objavi</button>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if ($id && $adminUloga !== 'urednik'): ?>
                        <details class="cms-delete">
                            <summary>Brisanje vijesti</summary>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= tekstVijesti($_SESSION['csrf']) ?>">
                                <button type="submit" name="radnja" value="obrisi">Trajno obriši vijest</button>
                            </form>
                        </details>
                    <?php endif; ?>
                <?php else: ?>
                    <p><a href="news_admin.php?prikaz=kategorije">Dodaj kategoriju</a> za unos prve vijesti.</p>
                <?php endif; ?>
            </section>

            <section class="news-card cms-sidebar">
                <h3><?= $administrator ? 'Sve vijesti' : 'Moje vijesti' ?></h3>
                <?php if (!$vijesti): ?><p>Još nema unesenih vijesti.</p><?php endif; ?>
                <ul>
                    <?php foreach ($vijesti as $stavka): ?>
                        <li>
                            <a href="news_admin.php?id=<?= (int) $stavka['id'] ?>"><?= tekstVijesti($stavka['naslov']) ?></a>
                            <span class="news-meta"><?= tekstVijesti($stavka['kategorija']) ?> · <?= $stavka['status'] === 'objavljeno' ? 'Objavljeno' : 'Skica' ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>
    <?php endif; ?>
    </div>
</main>

<script src="news_editor.js" defer></script>
<?php require __DIR__ . '/footer.php'; ?>
