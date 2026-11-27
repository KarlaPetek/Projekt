<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';
$greska = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validanZahtjev()) {
        $greska = 'Osvježi stranicu i pokušaj ponovno.';
    } else {
        try {
            $upit = baza()->prepare('SELECT k.id, k.korisnicko_ime, k.lozinka_hash, k.verzija_sesije, u.naziv FROM korisnici k JOIN uloge u ON u.id=k.uloga_id WHERE k.korisnicko_ime=? AND k.aktivan=1');
            $upit->execute([trim(polje('ime'))]);
            $red = $upit->fetch(PDO::FETCH_ASSOC);
            if ($red && password_verify(polje('lozinka'), $red['lozinka_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $red['id'];
                $_SESSION['username'] = $red['korisnicko_ime'];
                $_SESSION['role'] = $red['naziv'];
                $_SESSION['verzija_sesije'] = (int) $red['verzija_sesije'];
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
                header('Location: index.php', true, 303);
                exit;
            }
            $greska = 'Provjeri korisničko ime i lozinku.';
        } catch (PDOException $e) {
            $greska = 'Prijava trenutačno nije dostupna.';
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

            <h2>Dobrodošli natrag!</h2>

            <p>
                Prijavi se i nastavi istraživati razvoj,
                povijest i suvremenu primjenu PHP-a.
            </p>

            <p class="auth-info-bottom">
                Razvoj • Istraživanje • Zajednica
            </p>
        </div>

        <div class="auth-card">

            <span class="auth-overline">KORISNIČKI RAČUN</span>

            <h2>Prijava</h2>

            <p class="auth-description">
                Unesi svoje podatke za pristup računu.
            </p>

            <?php if (isset($_GET['registriran'])): ?>
                <p class="auth-alert auth-success" role="status">
                    Registracija je uspjela!
                    Sada se možeš prijaviti.
                </p>
            <?php endif; ?>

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
                           placeholder="Unesi korisničko ime"
                           autocomplete="username"
                           value="<?= htmlspecialchars(trim(polje('ime')), ENT_QUOTES, 'UTF-8') ?>"
                           required>
                </div>

                <div class="auth-field">
                    <label for="lozinka">Lozinka</label>
                    <input type="password"
                           id="lozinka"
                           name="lozinka"
                           placeholder="Unesi lozinku"
                           autocomplete="current-password"
                           required>
                </div>

                <button type="submit" class="auth-button">
                    Prijavi se &rarr;
                </button>

            </form>

            <p class="auth-switch">
                Nemaš račun?
                <a href="register.php">Registriraj se</a>
            </p>

        </div>

    </section>

</main>

<?php require 'footer.php'; ?>
