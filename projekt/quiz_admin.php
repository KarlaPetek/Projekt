<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';
$poruka = $_SESSION['kviz_poruka'] ?? '';
unset($_SESSION['kviz_poruka']);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$polja = ['pitanje' => 'Pitanje', 'odgovor_1' => 'Odgovor 1', 'odgovor_2' => 'Odgovor 2', 'odgovor_3' => 'Odgovor 3'];
$obrazac = array_fill_keys(array_keys($polja), '') + ['tocni' => 1, 'objasnjenje' => ''];
$pitanja = null;
$adminUloga = null;

try {
    $veza = baza();
    $upit = $veza->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $adminUloga = $upit->fetchColumn();
    if (!in_array($adminUloga, ['administrator', 'urednik'], true)) {
        http_response_code(403);
        $greska = 'Kviz mogu uređivati administratori i urednici.';
    } else {
        if ($id === false) {
            http_response_code(400);
            $greska = 'Oznaka pitanja nije valjana.';
        } elseif ($id !== null) {
            $upit = $veza->prepare('SELECT * FROM kviz_pitanja WHERE id = ?');
            $upit->execute([$id]);
            $zapis = $upit->fetch(PDO::FETCH_ASSOC);
            if ($zapis) {
                $obrazac = $zapis;
            } else {
                http_response_code(404);
                $greska = 'Pitanje nije pronađeno.';
            }
        }

        if (!$greska) {
            $pitanja = $veza->query('SELECT id, pitanje FROM kviz_pitanja ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                if (!validanZahtjev()) {
                    http_response_code(403);
                    $greska = 'Neispravan zahtjev. Osvježi stranicu i pokušaj ponovno.';
                } else {
                    foreach ($polja as $polje => $oznaka) {
                        $obrazac[$polje] = trim(polje($polje));
                        if ($obrazac[$polje] === '' || mb_strlen($obrazac[$polje]) > 255) {
                            $greska = 'Pitanje i svi odgovori moraju imati od 1 do 255 znakova.';
                        }
                    }
                    $obrazac['tocni'] = polje('tocni');
                    $obrazac['objasnjenje'] = trim(polje('objasnjenje'));
                    if (!in_array($obrazac['tocni'], ['1', '2', '3'], true) ||
                        $obrazac['objasnjenje'] === '' || mb_strlen($obrazac['objasnjenje']) > 2000) {
                        $greska = 'Označi točan odgovor i napiši objašnjenje do 2000 znakova.';
                    }
                    if (!$greska) {
                        $vrijednosti = [$obrazac['pitanje'], $obrazac['odgovor_1'], $obrazac['odgovor_2'],
                                        $obrazac['odgovor_3'], $obrazac['tocni'], $obrazac['objasnjenje']];
                        if ($id === null) {
                            $upit = $veza->prepare(
                                'INSERT INTO kviz_pitanja (pitanje, odgovor_1, odgovor_2, odgovor_3, tocni, objasnjenje)
                                 VALUES (?, ?, ?, ?, ?, ?)'
                            );
                        } else {
                            $upit = $veza->prepare(
                                'UPDATE kviz_pitanja SET pitanje = ?, odgovor_1 = ?, odgovor_2 = ?, odgovor_3 = ?,
                                 tocni = ?, objasnjenje = ? WHERE id = ?'
                            );
                            $vrijednosti[] = $id;
                        }
                        $upit->execute($vrijednosti);
                        $_SESSION['kviz_poruka'] = $id === null ? 'Pitanje je dodano.' : 'Pitanje je spremljeno.';
                        header('Location: quiz_admin.php', true, 303);
                        exit;
                    }
                }
            }
        }
    }
} catch (PDOException $e) {
    http_response_code(503);
    $greska = 'Pitanja trenutačno nije moguće učitati ili spremiti.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if (in_array($adminUloga, ['administrator', 'urednik'], true)): ?>
        <?php
        $adminStranica = 'kviz';
        require __DIR__ . '/admin_nav.php';
        ?>
    <?php endif; ?>
    <div class="admin-content">
    <h2>Upravljanje kvizom</h2>
    <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= htmlspecialchars($greska) ?></p><?php endif; ?>
    <?php if ($poruka): ?><p class="auth-alert auth-success" role="status"><?= htmlspecialchars($poruka) ?></p><?php endif; ?>
    <?php if ($pitanja !== null): ?>
        <div class="news-grid cms-grid">
            <section class="news-card">
                <h3><?= $id ? 'Uredi pitanje' : 'Novo pitanje' ?></h3>
                <?php if ($id): ?><p><a href="quiz_admin.php">Dodaj novo pitanje</a></p><?php endif; ?>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                    <?php foreach ($polja as $polje => $oznaka): ?>
                        <label><?= $oznaka ?>
                            <input name="<?= $polje ?>" maxlength="255" required value="<?= htmlspecialchars($obrazac[$polje]) ?>">
                        </label>
                    <?php endforeach; ?>
                    <label>Točan odgovor
                        <select name="tocni" required>
                            <?php for ($i = 1; $i <= 3; $i++): ?>
                                <option value="<?= $i ?>" <?= $i === (int) $obrazac['tocni'] ? 'selected' : '' ?>>Odgovor <?= $i ?></option>
                            <?php endfor; ?>
                        </select>
                    </label>
                    <label>Objašnjenje
                        <textarea name="objasnjenje" rows="4" maxlength="2000" required><?= "\n" . htmlspecialchars($obrazac['objasnjenje']) ?></textarea>
                    </label>
                    <button class="auth-button" type="submit">Spremi pitanje</button>
                </form>
            </section>
            <section class="news-card">
                <h3>Postojeća pitanja</h3>
                <ol>
                    <?php foreach ($pitanja as $stavka): ?>
                        <li><a href="quiz_admin.php?id=<?= (int) $stavka['id'] ?>"><?= htmlspecialchars($stavka['pitanje']) ?></a></li>
                    <?php endforeach; ?>
                </ol>
                <a href="research.php#php-kviz">Otvori javni kviz</a>
            </section>
        </div>
    <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/footer.php'; ?>
