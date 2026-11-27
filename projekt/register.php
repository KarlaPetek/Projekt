<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
$greska = '';
$ime = trim(polje('ime'));
$email = trim(polje('email'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lozinka = polje('lozinka');
    if (!validanZahtjev()) {
        $greska = 'Osvježi stranicu i pokušaj ponovno.';
    } elseif (!preg_match('/^[\p{L}\p{N}_.-]{3,60}$/u', $ime)) {
        $greska = 'Korisničko ime mora imati 3 do 60 slova, brojeva, točaka, crtica ili podvlaka.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $greska = 'Upiši valjanu e-mail adresu.';
    } elseif (strlen($lozinka) < 8 || strlen($lozinka) > 72 || strpos($lozinka, "\0") !== false) {
        $greska = 'Lozinka mora imati između 8 i 72 bajta.';
    } elseif ($lozinka !== polje('potvrda')) {
        $greska = 'Lozinke se razlikuju.';
    } else {
        try {
            $upit = baza()->prepare("INSERT INTO korisnici (korisnicko_ime,email,lozinka_hash,uloga_id) VALUES (?,?,?,(SELECT id FROM uloge WHERE naziv='korisnik'))");
            $upit->execute([$ime, $email, password_hash($lozinka, PASSWORD_DEFAULT)]);
            header('Location: login.php?registriran=1', true, 303);
            exit;
        } catch (PDOException $e) {
            $greska = ($e->errorInfo[1] ?? 0) == 1062 ? 'Korisničko ime ili e-mail već se koristi.' : 'Registracija trenutačno nije dostupna.';
        }
    }
}
require 'header.php';
require 'nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="auth-page">

    <section class="auth-shell">

        <div class="auth-info">
            <span class="auth-tag">PHP KROZ VRIJEME</span>

            <div class="auth-logo">PHP<span>.</span></div>

            <h2>Postani dio zajednice!</h2>

            <p>
                Izradi korisnički račun i pridruži se
                istraživanju razvoja, primjene i
                budućnosti programskog jezika PHP.
            </p>

            <p class="auth-info-bottom">
                Razvoj • Istraživanje • Zajednica
            </p>
        </div>

        <div class="auth-card">

            <span class="auth-overline">NOVI KORISNIČKI RAČUN</span>

            <h2>Registracija</h2>

            <p class="auth-description">
                Ispuni obrazac za izradu korisničkog računa.
            </p>

            <?php if ($greska): ?>
                <p class="auth-alert auth-error" role="alert">
                    <?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="post" class="auth-form">

                <input type="hidden" name="csrf"
                       value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="auth-field">
                    <label for="ime">Korisničko ime</label>
                    <input type="text"
                           id="ime"
                           name="ime"
                           maxlength="60"
                           placeholder="Odaberi korisničko ime"
                           autocomplete="username"
                           value="<?= htmlspecialchars($ime, ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="auth-field">
                    <label for="email">E-mail adresa</label>
                    <input type="email"
                           id="email"
                           name="email"
                           maxlength="254"
                           placeholder="primjer@email.com"
                           autocomplete="email"
                           value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="auth-field">
                    <label for="lozinka">Lozinka</label>
                    <input type="password"
                           id="lozinka"
                           name="lozinka"
                           minlength="8"
                           placeholder="Najmanje 8 znakova"
                           autocomplete="new-password"
                           required>
                </div>

                <div class="auth-field">
                    <label for="potvrda">Potvrdi lozinku</label>
                    <input type="password"
                           id="potvrda"
                           name="potvrda"
                           placeholder="Ponovno unesi lozinku"
                           autocomplete="new-password"
                           required>
                </div>

                <button type="submit" class="auth-button">
                    Registriraj se &rarr;
                </button>

            </form>

            <p class="auth-switch">
                Već imaš račun?
                <a href="login.php">Prijavi se</a>
            </p>

        </div>

    </section>

</main>

<?php require 'footer.php'; ?>