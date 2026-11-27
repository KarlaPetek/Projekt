<?php
require_once __DIR__ . '/forum_helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';
$poruka = $_SESSION['forum_moderacija'] ?? '';
unset($_SESSION['forum_moderacija']);
$racun = false;
$teme = $komentari = [];

try {
    $veza = baza();
    $racun = forumRacun($veza);
    if (!forumMozeModerirati($racun)) {
        http_response_code(403);
        $greska = 'Za moderiranje foruma potrebna je uloga urednika ili administratora.';
    } else {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = filter_var(polje('id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $vrsta = polje('vrsta');
            $radnja = polje('radnja');
            $razlog = trim(polje('razlog'));
            $zakljucavanje = in_array($radnja, ['0', '1'], true);
            if (!validanZahtjev() || !$id || !in_array($vrsta, ['tema', 'komentar'], true) ||
                ($zakljucavanje && $vrsta !== 'tema') ||
                (!$zakljucavanje && !in_array($radnja, ['odobren', 'odbijen', 'skriven'], true))) {
                http_response_code(400);
                $greska = 'Zahtjev nije valjan.';
            } elseif (($radnja === 'odbijen' && $razlog === '') || mb_strlen($razlog) > 1000) {
                $greska = 'Za odbijanje upiši razlog do 1000 znakova.';
            } else {
                $tablica = $vrsta === 'tema' ? 'forum_teme' : 'forum_komentari';
                $stupac = $zakljucavanje ? 'zakljucana' : 'status';
                $veza->beginTransaction();
                $upit = $veza->prepare("SELECT $stupac FROM $tablica WHERE id = ? FOR UPDATE");
                $upit->execute([$id]);
                $prethodno = $upit->fetchColumn();
                if ($prethodno === false) {
                    $veza->rollBack();
                    http_response_code(404);
                    $greska = 'Zapis nije pronađen.';
                } else {
                    if ((string) $prethodno !== $radnja) {
                        $upit = $veza->prepare("UPDATE $tablica SET $stupac = ? WHERE id = ?");
                        $upit->execute([$radnja, $id]);
                        $upit = $veza->prepare(
                            'INSERT INTO forum_moderacija
                             (tema_id, komentar_id, moderirao_korisnik_id, promjena, prethodna_vrijednost, nova_vrijednost, razlog)
                             VALUES (?, ?, ?, ?, ?, ?, ?)'
                        );
                        $upit->execute([$vrsta === 'tema' ? $id : null, $vrsta === 'komentar' ? $id : null,
                                        $racun['id'], $stupac, (string) $prethodno, $radnja, $razlog ?: null]);
                    }
                    $veza->commit();
                    $_SESSION['forum_moderacija'] = 'Odluka je spremljena.';
                    header('Location: forum_admin.php', true, 303);
                    exit;
                }
            }
        }

        $teme = $veza->query(
            "SELECT t.id, t.naslov, t.status, t.zakljucana, k.korisnicko_ime AS autor, c.tekst
             FROM forum_teme t JOIN korisnici k ON k.id = t.autor_id
             LEFT JOIN forum_komentari c ON c.id = (SELECT MIN(p.id) FROM forum_komentari p WHERE p.tema_id = t.id)
             ORDER BY (t.status = 'na_cekanju') DESC, t.id DESC LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
        $komentari = $veza->query(
            "SELECT c.id, c.tekst, c.status, t.naslov, COALESCE(k.korisnicko_ime, c.ime_gosta) AS autor
             FROM forum_komentari c JOIN forum_teme t ON t.id = c.tema_id
             LEFT JOIN korisnici k ON k.id = c.autor_id
             WHERE t.status = 'odobren' ORDER BY (c.status = 'na_cekanju') DESC, c.id DESC LIMIT 100"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    if (isset($veza) && $veza->inTransaction()) {
        $veza->rollBack();
    }
    http_response_code(503);
    $greska = 'Moderiranje trenutačno nije dostupno.';
}

$statusi = ['na_cekanju' => 'Na čekanju', 'odobren' => 'Odobreno', 'odbijen' => 'Odbijeno', 'skriven' => 'Skriveno'];
require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if (forumMozeModerirati($racun)): ?>
        <?php $adminUloga = $racun['uloga']; $adminStranica = 'forum'; require __DIR__ . '/admin_nav.php'; ?>
    <?php endif; ?>
    <div class="admin-content">
        <h2>Moderiranje foruma</h2>
        <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= forumTekst($greska) ?></p><?php endif; ?>
        <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= forumTekst($poruka) ?></p><?php endif; ?>
        <?php if (forumMozeModerirati($racun)): ?>
            <div class="news-grid">
                <?php foreach (['tema' => ['Teme', $teme], 'komentar' => ['Objave', $komentari]] as $vrsta => [$oznaka, $stavke]): ?>
                    <section class="news-card">
                        <h3><?= $oznaka ?></h3>
                        <?php if (!$stavke): ?><p>Još nema zapisa.</p><?php endif; ?>
                        <?php foreach ($stavke as $stavka): ?>
                            <details <?= $stavka['status'] === 'na_cekanju' ? 'open' : '' ?>>
                                <summary><?= forumTekst($stavka['naslov']) ?> · <?= $statusi[$stavka['status']] ?>
                                    <?= !empty($stavka['zakljucana']) ? ' · Zaključana' : '' ?></summary>
                                <p><?= forumTekst($stavka['autor']) ?></p>
                                <p><?= nl2br(forumTekst($stavka['tekst']), false) ?></p>
                                <form method="post" class="auth-form">
                                    <input type="hidden" name="csrf" value="<?= forumTekst($_SESSION['csrf']) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $stavka['id'] ?>">
                                    <input type="hidden" name="vrsta" value="<?= $vrsta ?>">
                                    <label>Razlog odluke (obvezan za odbijanje)
                                        <input name="razlog" maxlength="1000">
                                    </label>
                                    <div class="cms-actions">
                                        <button type="submit" name="radnja" value="odobren">Odobri</button>
                                        <button type="submit" name="radnja" value="odbijen">Odbij</button>
                                        <button type="submit" name="radnja" value="skriven">Sakrij</button>
                                        <?php if ($vrsta === 'tema'): ?>
                                            <button type="submit" name="radnja" value="<?= $stavka['zakljucana'] ? '0' : '1' ?>">
                                                <?= $stavka['zakljucana'] ? 'Otključaj' : 'Zaključaj' ?>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </details>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
