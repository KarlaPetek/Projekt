<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/research_sources.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';
$poruka = $_SESSION['izvor_poruka'] ?? '';
unset($_SESSION['izvor_poruka']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$obrazac = ['naslov' => '', 'autor' => '', 'url' => '', 'godina_objave' => '', 'stav' => '', 'glavni_argument' => ''];
$izvori = null;
$administrator = false;

try {
    $veza = baza();
    $upit = $veza->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $administrator = $upit->fetchColumn() === 'administrator';
    if (!$administrator) {
        http_response_code(403);
        $greska = 'Istraživačke izvore uređuje administrator.';
    } elseif ($id === false) {
        http_response_code(400);
        $greska = 'Oznaka izvora nije valjana.';
    } else {
        if ($id !== null) {
            $upit = $veza->prepare('SELECT * FROM istrazivacki_izvori WHERE id = ?');
            $upit->execute([$id]);
            $zapis = $upit->fetch(PDO::FETCH_ASSOC);
            if ($zapis) {
                $obrazac = $zapis;
            } else {
                http_response_code(404);
                $greska = 'Izvor nije pronađen.';
            }
        }

        if (!$greska) {
            $izvori = $veza->query(
                'SELECT id, naslov, godina_objave FROM istrazivacki_izvori ORDER BY godina_objave DESC, id DESC'
            )->fetchAll(PDO::FETCH_ASSOC);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!validanZahtjev()) {
                    http_response_code(403);
                    $greska = 'Osvježi stranicu i pokušaj ponovno.';
                } else {
                    foreach (['naslov', 'autor', 'url', 'godina_objave', 'stav', 'glavni_argument'] as $polje) {
                        $obrazac[$polje] = trim(polje($polje));
                    }
                    $godina = filter_var($obrazac['godina_objave'], FILTER_VALIDATE_INT, [
                        'options' => ['min_range' => 1900, 'max_range' => (int) date('Y')],
                    ]);

                    if ($obrazac['naslov'] === '' || mb_strlen($obrazac['naslov']) > 255 ||
                        mb_strlen($obrazac['autor']) > 180 || mb_strlen($obrazac['glavni_argument']) > 2000) {
                        $greska = 'Unesi naslov do 255 znakova, autora do 180 i argument do 2000 znakova.';
                    } elseif (!$godina || !valjanaPoveznicaIzvora($obrazac['url'])) {
                        $greska = 'Unesi godinu objave i valjanu HTTP ili HTTPS poveznicu.';
                    } elseif ($obrazac['stav'] !== '' && !isset(STAVOVI_IZVORA[$obrazac['stav']])) {
                        $greska = 'Odaberi valjani stav.';
                    } else {
                        $vrijednosti = [$obrazac['naslov'], $obrazac['autor'] ?: null, $obrazac['url'], $godina,
                                        $obrazac['stav'] ?: null, $obrazac['glavni_argument'] ?: null];
                        if ($id === null) {
                            $upit = $veza->prepare(
                                'INSERT INTO istrazivacki_izvori (naslov, autor, url, godina_objave, stav, glavni_argument)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );
                        } else {
                            $upit = $veza->prepare(
                                'UPDATE istrazivacki_izvori SET naslov = ?, autor = ?, url = ?, godina_objave = ?,
                                 stav = ?, glavni_argument = ? WHERE id = ?'
                            );
                            $vrijednosti[] = $id;
                        }
                        $upit->execute($vrijednosti);
                        $_SESSION['izvor_poruka'] = 'Istraživački izvor je spremljen.';
                        header('Location: research_admin.php', true, 303);
                        exit;
                    }
                }
            }
        }
    }
} catch (PDOException $e) {
    http_response_code(503);
    $greska = 'Istraživačke izvore trenutačno nije moguće učitati ili spremiti.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if ($administrator): ?>
        <?php $adminUloga = 'administrator'; $adminStranica = 'izvori'; require __DIR__ . '/admin_nav.php'; ?>
    <?php endif; ?>
    <div class="admin-content">
        <h2>Istraživački izvori</h2>
        <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= htmlspecialchars($greska) ?></p><?php endif; ?>
        <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= htmlspecialchars($poruka) ?></p><?php endif; ?>
        <?php if ($izvori !== null): ?>
            <div class="news-grid cms-grid">
                <section class="news-card">
                    <h3><?= $id ? 'Uredi izvor' : 'Novi izvor' ?></h3>
                    <?php if ($id): ?><p><a href="research_admin.php">Dodaj novi izvor</a></p><?php endif; ?>
                    <form method="post" class="auth-form">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                        <label>Naslov <input name="naslov" maxlength="255" required value="<?= htmlspecialchars($obrazac['naslov']) ?>"></label>
                        <label>Autor ili organizacija <input name="autor" maxlength="180" value="<?= htmlspecialchars($obrazac['autor'] ?? '') ?>"></label>
                        <label>Poveznica <input type="url" name="url" maxlength="2048" required value="<?= htmlspecialchars($obrazac['url']) ?>"></label>
                        <label>Godina objave <input type="number" name="godina_objave" min="1900" max="<?= date('Y') ?>" required value="<?= htmlspecialchars((string) $obrazac['godina_objave']) ?>"></label>
                        <label>Stav izvora prema PHP-u
                            <select name="stav">
                                <option value="">Još nije klasificiran</option>
                                <?php foreach (STAVOVI_IZVORA as $kod => $naziv): ?>
                                    <option value="<?= $kod ?>" <?= $kod === $obrazac['stav'] ? 'selected' : '' ?>><?= $naziv ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label>Glavni argument <textarea name="glavni_argument" rows="4" maxlength="2000"><?= "\n" . htmlspecialchars($obrazac['glavni_argument'] ?? '') ?></textarea></label>
                        <button class="auth-button" type="submit">Spremi izvor</button>
                    </form>
                </section>
                <section class="news-card">
                    <h3>Spremljeni izvori</h3>
                    <?php if (!$izvori): ?><p>Još nema spremljenih izvora.</p><?php endif; ?>
                    <ul>
                        <?php foreach ($izvori as $izvor): ?>
                            <li><a href="?id=<?= (int) $izvor['id'] ?>"><?= htmlspecialchars($izvor['naslov']) ?></a>
                                · <?= (int) $izvor['godina_objave'] ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a href="research.php#istrazivacki-izvori">Otvori javni popis izvora</a>
                </section>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
