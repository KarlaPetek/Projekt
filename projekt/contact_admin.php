<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/contact_helpers.php';

$obavijest = ($_GET['neprocitano'] ?? null) === '1';
if (!isset($_SESSION['user_id'])) {
    if ($obavijest) {
        http_response_code(401);
        exit;
    }
    header('Location: login.php');
    exit;
}

header('Cache-Control: no-store');
$administrator = false;
$greska = '';
$poruke = [];
$poruka = false;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$stranica = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;

try {
    $veza = baza();
    $upit = $veza->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $administrator = $upit->fetchColumn() === 'administrator';
    if ($obavijest) {
        if (!$administrator) {
            http_response_code(403);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit;
        }
        $broj = brojNeprocitanihPoruka($veza);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['neprocitano' => $broj]);
        exit;
    }
    if (!$administrator) {
        http_response_code(403);
        $greska = 'Kontaktne poruke dostupne su administratoru.';
    } elseif ($id === false) {
        http_response_code(404);
        $greska = 'Poruka nije pronađena.';
    } elseif ($id) {
        $upit = $veza->prepare('SELECT * FROM kontakt_poruke WHERE id = ?');
        $upit->execute([$id]);
        $poruka = $upit->fetch(PDO::FETCH_ASSOC);
        if (!$poruka) {
            http_response_code(404);
            $greska = 'Poruka nije pronađena.';
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!validanZahtjev()) {
                http_response_code(403);
                $greska = 'Osvježi stranicu i pokušaj ponovno.';
            } else {
                $upit = $veza->prepare(
                    'UPDATE kontakt_poruke SET procitano_at = COALESCE(procitano_at, CURRENT_TIMESTAMP) WHERE id = ?'
                );
                $upit->execute([$id]);
                header('Location: contact_admin.php?id=' . $id, true, 303);
                exit;
            }
        }
    } else {
        $brojStranica = max(1, (int) ceil((int) $veza->query('SELECT COUNT(*) FROM kontakt_poruke')->fetchColumn() / 25));
        $stranica = min($stranica, $brojStranica);
        $pomak = ($stranica - 1) * 25;
        $poruke = $veza->query(
            "SELECT id, ime, predmet, zaprimljeno_at, procitano_at FROM kontakt_poruke
             ORDER BY (procitano_at IS NULL) DESC, id DESC LIMIT 25 OFFSET $pomak"
        )->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    http_response_code(503);
    if ($obavijest) {
        exit;
    }
    $greska = 'Kontaktne poruke trenutačno nisu dostupne.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if ($administrator): ?>
        <?php $adminUloga = 'administrator'; $adminStranica = 'kontakt'; require __DIR__ . '/admin_nav.php'; ?>
    <?php endif; ?>
    <div class="admin-content">
        <h2>Kontaktne poruke</h2>
        <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= htmlspecialchars($greska) ?></p><?php endif; ?>
        <?php if ($poruka): ?>
            <p><a href="contact_admin.php">&larr; Sve poruke</a></p>
            <article class="news-card">
                <h3><?= htmlspecialchars($poruka['predmet']) ?></h3>
                <p>Od: <?= htmlspecialchars($poruka['ime']) ?> · <?= htmlspecialchars($poruka['email']) ?></p>
                <p class="news-meta"><?= htmlspecialchars($poruka['zaprimljeno_at']) ?></p>
                <p><?= nl2br(htmlspecialchars($poruka['tekst']), false) ?></p>
                <div class="contact-message-actions">
                    <?php if (filter_var($poruka['email'], FILTER_VALIDATE_EMAIL)): ?>
                        <?php
                        $primatelj = str_replace('%40', '@', rawurlencode($poruka['email']));
                        $predmetOdgovora = preg_match('/^Re:\s*/i', $poruka['predmet']) ? $poruka['predmet'] : 'Re: ' . $poruka['predmet'];
                        $predmetOdgovora = str_replace(["\r", "\n"], ' ', $predmetOdgovora);
                        ?>
                        <a class="cms-category-button cms-category-primary" href="mailto:<?= htmlspecialchars($primatelj) ?>?subject=<?= rawurlencode($predmetOdgovora) ?>">Odgovori e-poštom</a>
                    <?php endif; ?>
                    <?php if ($poruka['procitano_at'] === null): ?>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                            <button class="cms-category-button" type="submit">Označi kao pročitano</button>
                        </form>
                    <?php else: ?>
                        <span class="news-meta">Pročitano</span>
                    <?php endif; ?>
                </div>
            </article>
        <?php elseif ($administrator && !$greska): ?>
            <?php if (!$poruke): ?><p>Još nema zaprimljenih poruka.</p><?php endif; ?>
            <ul>
                <?php foreach ($poruke as $stavka): ?>
                    <li>
                        <a href="?id=<?= (int) $stavka['id'] ?>"><?= htmlspecialchars($stavka['predmet']) ?></a>
                        · <?= htmlspecialchars($stavka['ime']) ?> · <?= htmlspecialchars($stavka['zaprimljeno_at']) ?>
                        <?php if ($stavka['procitano_at'] === null): ?> · <strong>Nepročitano</strong><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($brojStranica > 1): ?>
                <div class="news-pagination" role="navigation" aria-label="Stranice poruka">
                    <?php if ($stranica > 1): ?><a href="?page=<?= $stranica - 1 ?>">Prethodna</a><?php endif; ?>
                    <span>Stranica <?= $stranica ?> od <?= $brojStranica ?></span>
                    <?php if ($stranica < $brojStranica): ?><a href="?page=<?= $stranica + 1 ?>">Sljedeća</a><?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
