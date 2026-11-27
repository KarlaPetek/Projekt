<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$opcije = [
    'javno_ime' => 'Ime',
    'javno_prezime' => 'Prezime',
    'javno_mjesto' => 'Mjesto stanovanja',
    'javni_opis' => 'Opis profila',
    'javna_slika' => 'Profilna fotografija',
];

$greska = '';
$postavke = false;
$uspjeh = $_SESSION['poruka_privatnost'] ?? '';
unset($_SESSION['poruka_privatnost']);

try {
    $baza = baza();
    $upit = $baza->prepare(
        'SELECT javno_ime, javno_prezime, javno_mjesto, javni_opis, javna_slika
         FROM korisnici
         WHERE id = ? AND aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    $postavke = $upit->fetch(PDO::FETCH_ASSOC);

    if (!$postavke) {
        header('Location: login.php');
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validanZahtjev()) {
            $greska = 'Neispravan zahtjev. Osvježi stranicu.';
        } else {
            $promjena = $baza->prepare(
                'UPDATE korisnici
                 SET javno_ime = ?, javno_prezime = ?, javno_mjesto = ?,
                     javni_opis = ?, javna_slika = ?
                 WHERE id = ? AND aktivan = 1'
            );
            $promjena->execute([
                (int) (polje('javno_ime') === '1'),
                (int) (polje('javno_prezime') === '1'),
                (int) (polje('javno_mjesto') === '1'),
                (int) (polje('javni_opis') === '1'),
                (int) (polje('javna_slika') === '1'),
                $_SESSION['user_id'],
            ]);

            $_SESSION['poruka_privatnost'] = 'Postavke privatnosti su spremljene.';
            header('Location: privacy.php', true, 303);
            exit;
        }
    }
} catch (PDOException $e) {
    $greska = 'Postavke privatnosti trenutačno nisu dostupne.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="security-page">
    <section class="security-card">
        <div class="security-header">
            <h2>Postavke privatnosti</h2>
            <p>Odaberi koje podatke dopuštaš prikazivati na svojem javnom profilu.</p>
        </div>

        <div class="security-content">
            <?php if ($greska): ?>
                <p class="auth-alert auth-error" role="alert">
                    <?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php elseif ($uspjeh): ?>
                <p class="auth-alert auth-success" role="status">
                    <?= htmlspecialchars($uspjeh, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($postavke): ?>
                <form method="post" class="auth-form">
                    <input type="hidden" name="csrf"
                           value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <fieldset>
                        <legend>Javno vidljivi podaci</legend>
                        <?php foreach ($opcije as $polje => $naziv): ?>
                            <div>
                                <label>
                                    <input type="checkbox" name="<?= $polje ?>" value="1"
                                           <?= $postavke[$polje] ? 'checked' : '' ?>>
                                    <?= $naziv ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </fieldset>

                    <p>Korisničko ime je javno. E-mail adresa ostaje privatna.</p>
                    <button type="submit" class="auth-button">Spremi postavke</button>
                </form>
            <?php endif; ?>

            <a href="profile.php" class="security-back">&larr; Povratak na profil</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/footer.php'; ?>
