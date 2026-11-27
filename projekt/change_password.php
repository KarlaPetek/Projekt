
<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

/* Samo prijavljeni korisnici */

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';
$uspjeh = $_SESSION['poruka_lozinka'] ?? '';
unset($_SESSION['poruka_lozinka']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stara = polje('stara_lozinka');
    $nova = polje('nova_lozinka');
    $potvrda = polje('potvrda_lozinke');

    if (!validanZahtjev()) {
        $greska = 'Neispravan zahtjev. Osvježi stranicu.';
    } elseif (strlen($nova) < 8 || strlen($nova) > 72) {
        $greska = 'Nova lozinka mora imati između 8 i 72 bajta.';
    } elseif ($nova !== $potvrda) {
        $greska = 'Nove lozinke se ne podudaraju.';
    } else {

        try {
            $upit = baza()->prepare(
                'SELECT lozinka_hash
                 FROM korisnici
                 WHERE id = ? AND aktivan = 1'
            );

            $upit->execute([$_SESSION['user_id']]);
            $korisnik = $upit->fetch(PDO::FETCH_ASSOC);

            if (!$korisnik ||
                !password_verify($stara, $korisnik['lozinka_hash'])) {

                $greska = 'Trenutačna lozinka nije ispravna.';

            } elseif (password_verify($nova, $korisnik['lozinka_hash'])) {

                $greska = 'Nova lozinka mora biti različita od stare.';

            } else {

                $noviHash = password_hash($nova, PASSWORD_DEFAULT);

                $promjena = baza()->prepare(
                    'UPDATE korisnici
                     SET lozinka_hash = ?
                     WHERE id = ? AND lozinka_hash = ? AND aktivan = 1'
                );

                $promjena->execute([
                    $noviHash,
                    $_SESSION['user_id'],
                    $korisnik['lozinka_hash']
                ]);

                if ($promjena->rowCount() !== 1) {
                    $greska = 'Lozinka nije promijenjena. Pokušaj ponovno.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['csrf'] = bin2hex(random_bytes(32));
                    $_SESSION['poruka_lozinka'] =
                        'Lozinka je uspješno promijenjena.';

                    header('Location: change_password.php', true, 303);
                    exit;
                }
            }

        } catch (PDOException $e) {
            $greska = 'Promjena lozinke trenutačno nije dostupna.';
        }
    }
}

require 'header.php';
require 'nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="security-page">

    <section class="security-card">

        <div class="security-header">
            <h2>Promjena lozinke</h2>
            <p>
                Za sigurnost računa potrebno je potvrditi
                trenutačnu lozinku.
            </p>
        </div>

        <div class="security-content">

            <?php if ($greska): ?>
                <p class="auth-alert auth-error" role="alert">
                    <?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($uspjeh): ?>
                <p class="auth-alert auth-success" role="status">
                    <?= htmlspecialchars($uspjeh, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="post" class="auth-form">

                <input type="hidden" name="csrf"
                       value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="auth-field">
                    <label for="stara">Trenutačna lozinka</label>
                    <input type="password"
                           id="stara"
                           name="stara_lozinka"
                           autocomplete="current-password"
                           required>
                </div>

                <div class="auth-field">
                    <label for="nova">Nova lozinka</label>
                    <input type="password"
                           id="nova"
                           name="nova_lozinka"
                           autocomplete="new-password"
                           minlength="8"
                           required>
                </div>

                <div class="auth-field">
                    <label for="potvrda">Potvrdi novu lozinku</label>
                    <input type="password"
                           id="potvrda"
                           name="potvrda_lozinke"
                           autocomplete="new-password"
                           minlength="8"
                           required>
                </div>

                <button type="submit" class="auth-button">
                    Spremi novu lozinku
                </button>

            </form>

            <a href="profile.php" class="security-back">
                &larr; Povratak na profil
            </a>

        </div>

    </section>

</main>

<?php require 'footer.php'; ?>
