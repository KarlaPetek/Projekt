<?php
require_once __DIR__ . '/forum_helpers.php';
require_once __DIR__ . '/news_helpers.php';

header('Cache-Control: no-store');

$greska = '';
$poruka = $_SESSION['forum_poruka'] ?? '';
unset($_SESSION['forum_poruka']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$vijestId = filter_input(INPUT_GET, 'vijest', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$povezanaVijest = false;
$tema = false;
$teme = null;
$racun = false;
$naslov = '';
$tekst = '';
$gost = '';

try {
    $veza = baza();
    $racun = forumRacun($veza);
    $upis = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($id === false || ($id === null && $vijestId === false)) {
        http_response_code(404);
        $greska = 'Tema nije pronađena.';
    } elseif ($id !== null) {
        if ($upis) {
            $veza->beginTransaction();
        }
        $upit = $veza->prepare(
            "SELECT t.id, t.naslov, t.vijest_id, t.zakljucana, t.datum_kreiranja, k.korisnicko_ime
             FROM forum_teme t JOIN korisnici k ON k.id = t.autor_id
             WHERE t.id = ? AND t.status = 'odobren'" . ($upis ? ' FOR UPDATE' : '')
        );
        $upit->execute([$id]);
        $tema = $upit->fetch(PDO::FETCH_ASSOC);
        if (!$tema) {
            http_response_code(404);
            $greska = 'Tema nije pronađena.';
        }
    } elseif ($vijestId) {
        if ($upis) {
            $veza->beginTransaction();
        }
        $upit = $veza->prepare(
            'SELECT id, naslov FROM vijesti v WHERE id = ? AND ' . OBJAVLJENE_VIJESTI . ($upis ? ' FOR UPDATE' : '')
        );
        $upit->execute([$vijestId]);
        $povezanaVijest = $upit->fetch(PDO::FETCH_ASSOC);
        if (!$povezanaVijest) {
            http_response_code(404);
            $greska = 'Objavljena vijest nije pronađena.';
        } else {
            $upit = $veza->prepare(
                "SELECT id, status FROM forum_teme WHERE vijest_id = ? AND status IN ('odobren', 'na_cekanju')
                 ORDER BY (status = 'odobren') DESC, id LIMIT 1"
            );
            $upit->execute([$vijestId]);
            $postojecaTema = $upit->fetch(PDO::FETCH_ASSOC);
            if ($postojecaTema && $postojecaTema['status'] === 'odobren') {
                if ($veza->inTransaction()) {
                    $veza->rollBack();
                }
                header('Location: forum.php?id=' . (int) $postojecaTema['id'], true, 303);
                exit;
            }
            if ($postojecaTema) {
                $greska = 'Rasprava o ovoj vijesti već čeka odobrenje.';
            }
            $naslov = $povezanaVijest['naslov'];
        }
    }

    if ($upis && !$greska) {
        $naslov = $povezanaVijest ? $povezanaVijest['naslov'] : trim(polje('naslov'));
        $tekst = trim(polje('tekst'));
        $gost = trim(polje('ime_gosta'));
        $uredivanje = polje('radnja') === 'uredi';
        if (!validanZahtjev() || polje('kontakt_url') !== '') {
            http_response_code(400);
            $greska = 'Zahtjev nije valjan. Osvježi stranicu i pokušaj ponovno.';
        } elseif ($id === null && !$racun) {
            http_response_code(403);
            $greska = 'Za otvaranje teme potrebna je prijava.';
        } elseif ($tema && $tema['zakljucana']) {
            $greska = 'Tema je zaključana.';
        } elseif (!$uredivanje && time() - ($_SESSION['forum_zadnja_objava'] ?? 0) < 20) {
            $greska = 'Pričekaj 20 sekundi između objava.';
        } elseif ($tekst === '' || mb_strlen($tekst) > 4000) {
            $greska = 'Upiši tekst do 4000 znakova.';
        } elseif ($uredivanje) {
            $komentarId = filter_var(polje('komentar_id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$tema || !$racun || !$komentarId) {
                http_response_code(403);
                $greska = 'Uređivati možeš samo vlastite objave.';
            } else {
                $upit = $veza->prepare(
                    "SELECT tekst FROM forum_komentari
                     WHERE id = ? AND tema_id = ? AND autor_id = ? AND status IN ('odobren', 'na_cekanju', 'odbijen')
                     FOR UPDATE"
                );
                $upit->execute([$komentarId, $id, $racun['id']]);
                $stariTekst = $upit->fetchColumn();
                if ($stariTekst === false) {
                    http_response_code(403);
                    $greska = 'Ovu objavu ne možeš urediti.';
                } else {
                    if ($tekst !== $stariTekst) {
                        $upit = $veza->prepare("UPDATE forum_komentari SET tekst = ?, status = 'na_cekanju' WHERE id = ?");
                        $upit->execute([$tekst, $komentarId]);
                    }
                    $veza->commit();
                    $_SESSION['forum_poruka'] = $tekst === $stariTekst
                        ? 'Tekst objave nije promijenjen.'
                        : 'Izmjena je poslana na odobrenje.';
                    header('Location: forum.php?id=' . $id . '#objava-' . $komentarId, true, 303);
                    exit;
                }
            }
        } elseif ($id === null && ($naslov === '' || mb_strlen($naslov) > 200)) {
            $greska = 'Upiši naslov teme do 200 znakova.';
        } elseif (!$racun && ($gost === '' || mb_strlen($gost) > 60)) {
            $greska = 'Upiši ime za prikaz do 60 znakova.';
        } else {
            $novaTema = $id === null;
            if ($novaTema) {
                if (!$veza->inTransaction()) {
                    $veza->beginTransaction();
                }
                $upit = $veza->prepare('INSERT INTO forum_teme (naslov, autor_id, vijest_id) VALUES (?, ?, ?)');
                $upit->execute([$naslov, $racun['id'], $povezanaVijest['id'] ?? null]);
                $id = (int) $veza->lastInsertId();
            }
            $upit = $veza->prepare(
                'INSERT INTO forum_komentari (tema_id, autor_id, ime_gosta, uloga_pri_objavi_id, tekst, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $upit->execute([$id, $racun['id'] ?? null, $racun ? null : $gost,
                            $racun['uloga_id'] ?? null, $tekst, $novaTema ? 'odobren' : 'na_cekanju']);
            $veza->commit();
            $_SESSION['forum_zadnja_objava'] = time();
            $_SESSION['forum_poruka'] = $novaTema ? 'Tema je poslana na odobrenje.' : 'Odgovor je poslan na odobrenje.';
            $odrediste = $novaTema && $povezanaVijest ? 'article.php?id=' . $vijestId . '#rasprava-o-vijesti'
                : 'forum.php' . ($novaTema ? '' : '?id=' . $id);
            if ($novaTema && $povezanaVijest) {
                unset($_SESSION['forum_poruka']);
            }
            header('Location: ' . $odrediste, true, 303);
            exit;
        }
    }
    if ($veza->inTransaction()) {
        $veza->rollBack();
    }

    if ($tema) {
        if ($tema['vijest_id']) {
            $povezanaVijest = objavljenaVijest($veza, (int) $tema['vijest_id']);
        }
        $upit = $veza->prepare(
            "SELECT c.id, c.tekst, c.status, c.datum_kreiranja, COALESCE(k.korisnicko_ime, c.ime_gosta) AS autor,
                    c.autor_id, k.aktivan AS autor_aktivan, YEAR(k.datum_registracije) AS clan_od,
                    CASE WHEN k.aktivan = 1 AND k.javna_slika = 1 THEN k.profilna_slika END AS javna_putanja
             FROM forum_komentari c LEFT JOIN korisnici k ON k.id = c.autor_id
             WHERE c.tema_id = ? AND (c.status = 'odobren' OR
                   (c.autor_id = ? AND c.status IN ('na_cekanju', 'odbijen'))) ORDER BY c.id"
        );
        $upit->execute([$id, $racun['id'] ?? null]);
        $komentari = $upit->fetchAll(PDO::FETCH_ASSOC);
    } elseif ($id === null) {
        $teme = $veza->query(
            "SELECT t.id, t.naslov, t.datum_kreiranja, t.zakljucana, k.korisnicko_ime, t.autor_id, k.aktivan AS autor_aktivan
             FROM forum_teme t JOIN korisnici k ON k.id = t.autor_id
             WHERE t.status = 'odobren' ORDER BY t.id DESC LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    if (isset($veza) && $veza->inTransaction()) {
        $veza->rollBack();
    }
    $tema = false;
    http_response_code(503);
    $greska = 'Forum trenutačno nije dostupan.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="news-page forum-page">
    <?php $mozePisati = ($tema && !$tema['zakljucana']) || ($teme !== null && $racun &&
        (!$vijestId || ($povezanaVijest && empty($postojecaTema)))); ?>
    <h1 class="magazine-page-title"><?= $tema ? forumTekst($tema['naslov']) : 'Forum' ?></h1>
    <?php if ($mozePisati): ?>
        <a class="forum-compose-link" href="#nova-tema"><?= $tema ? 'Odgovori na temu' : 'Otvori novu temu' ?></a>
    <?php elseif ($teme !== null && !$racun && !$vijestId): ?>
        <a class="forum-compose-link" href="login.php">Prijavi se za otvaranje teme</a>
    <?php endif; ?>
    <?php if ($id !== null || $vijestId): ?><p><a href="forum.php">&larr; Sve teme</a></p><?php endif; ?>
    <?php if ($povezanaVijest): ?>
        <p>Vijest: <a href="article.php?id=<?= (int) $povezanaVijest['id'] ?>"><?= forumTekst($povezanaVijest['naslov']) ?></a></p>
    <?php endif; ?>
    <?php if (forumMozeModerirati($racun)): ?><p><a href="forum_admin.php">Moderiranje foruma</a></p><?php endif; ?>
    <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= forumTekst($greska) ?></p><?php endif; ?>
    <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= forumTekst($poruka) ?></p><?php endif; ?>
    <?php if ($teme !== null && !$vijestId): ?>
        <?php if (!$teme): ?><p>Još nema objavljenih tema.</p><?php endif; ?>
        <?php foreach ($teme as $stavka): ?>
            <article class="news-card forum-topic">
                <h3><a href="forum.php?id=<?= (int) $stavka['id'] ?>"><?= forumTekst($stavka['naslov']) ?></a></h3>
                <p class="news-meta">
                    <?php if ($stavka['autor_aktivan']): ?>
                        <a href="public_profile.php?id=<?= (int) $stavka['autor_id'] ?>"><?= forumTekst($stavka['korisnicko_ime']) ?></a>
                    <?php else: ?>
                        <?= forumTekst($stavka['korisnicko_ime']) ?>
                    <?php endif; ?>
                    · <?= forumTekst($stavka['datum_kreiranja']) ?>
                    <?= $stavka['zakljucana'] ? ' · Zaključana' : '' ?></p>
            </article>
        <?php endforeach; ?>
    <?php elseif ($tema): ?>
        <?php foreach ($komentari as $komentar): ?>
            <?php
            $putanjaSlike = $komentar['javna_putanja'] ?? '';
            $prikaziSliku = preg_match('~\Aimages/profiles/[a-f0-9]{32}\.(jpg|png|webp)\z~', $putanjaSlike)
                && is_file(__DIR__ . '/' . $putanjaSlike);
            $idObjave = (int) $komentar['id'];
            ?>
            <article class="forum-post" id="objava-<?= $idObjave ?>">
                <div class="forum-author">
                    <?php if ($prikaziSliku): ?>
                        <img class="profile-avatar-img" src="profile_photo.php?id=<?= (int) $komentar['autor_id'] ?>"
                             alt="" width="56" height="56" loading="lazy">
                    <?php else: ?>
                        <div class="profile-avatar" aria-hidden="true">👤</div>
                    <?php endif; ?>
                    <h3>
                    <?php if ($komentar['autor_aktivan']): ?>
                        <a href="public_profile.php?id=<?= (int) $komentar['autor_id'] ?>"><?= forumTekst($komentar['autor']) ?></a>
                    <?php else: ?>
                        <?= forumTekst($komentar['autor']) ?>
                    <?php endif; ?>
                    </h3>
                    <?php if ($komentar['autor_aktivan'] && $komentar['clan_od']): ?>
                        <p>Član od <?= (int) $komentar['clan_od'] ?>.</p>
                    <?php elseif ($komentar['autor_id'] === null): ?>
                        <p>Gost</p>
                    <?php endif; ?>
                </div>
                <div class="forum-post-content">
                <p class="news-meta forum-post-meta">
                    <time datetime="<?= forumTekst(str_replace(' ', 'T', $komentar['datum_kreiranja'])) ?>">
                        <?= date('d.m.Y. H:i', strtotime($komentar['datum_kreiranja'])) ?>
                    </time>
                    <?php if ($komentar['status'] === 'na_cekanju'): ?> · Na čekanju<?php endif; ?>
                    <?php if ($komentar['status'] === 'odbijen'): ?> · Odbijeno<?php endif; ?>
                </p>
                <div class="forum-post-text"><?= forumTekst($komentar['tekst']) ?></div>
                <?php if ($racun && (int) $komentar['autor_id'] === (int) $racun['id'] && !$tema['zakljucana']): ?>
                    <?php $ponoviUredivanje = !empty($uredivanje) && $greska && (int) ($komentarId ?? 0) === (int) $komentar['id']; ?>
                    <details <?= $ponoviUredivanje ? 'open' : '' ?>>
                        <summary>Uredi objavu</summary>
                        <form method="post" class="auth-form">
                            <input type="hidden" name="csrf" value="<?= forumTekst($_SESSION['csrf']) ?>">
                            <input type="hidden" name="komentar_id" value="<?= (int) $komentar['id'] ?>">
                            <label>Tekst <textarea name="tekst" rows="5" maxlength="4000" required><?= "\n" . forumTekst($ponoviUredivanje ? $tekst : $komentar['tekst']) ?></textarea></label>
                            <button class="auth-button" type="submit" name="radnja" value="uredi">Pošalji izmjenu na odobrenje</button>
                        </form>
                    </details>
                <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($mozePisati): ?>
        <section class="news-card forum-compose" id="nova-tema">
            <h3><?= $tema ? 'Odgovori na temu' : 'Otvori novu temu' ?></h3>
            <p>Objava će biti vidljiva nakon odobrenja.</p>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf" value="<?= forumTekst($_SESSION['csrf']) ?>">
                <div hidden><label>Web-stranica <input name="kontakt_url" tabindex="-1" autocomplete="off"></label></div>
                <?php if (!$tema && !$povezanaVijest): ?>
                    <label>Naslov <input name="naslov" maxlength="200" required value="<?= forumTekst($naslov) ?>"></label>
                <?php elseif (!$racun): ?>
                    <label>Ime za prikaz <input name="ime_gosta" maxlength="60" required value="<?= forumTekst($gost) ?>"></label>
                <?php endif; ?>
                <label>Tekst <textarea name="tekst" rows="5" maxlength="4000" required><?= "\n" . forumTekst(empty($uredivanje) ? $tekst : '') ?></textarea></label>
                <button class="auth-button" type="submit">Pošalji na odobrenje</button>
            </form>
        </section>
    <?php elseif ($tema && $tema['zakljucana']): ?>
        <p>Tema je zaključana.</p>
    <?php elseif ($teme !== null && !$racun && (!$vijestId || $povezanaVijest)): ?>
        <p><a href="login.php">Prijavi se za otvaranje nove teme</a>.</p>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/footer.php'; ?>
