<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

$polja = [
    'ime' => ['Ime', 100],
    'email' => ['E-mail za odgovor', 254],
    'predmet' => ['Predmet', 180],
    'tekst' => ['Poruka', 4000],
];
$unos = array_fill_keys(array_keys($polja), '');
$greska = '';
$poslano = !empty($_SESSION['kontakt_poslano']);
unset($_SESSION['kontakt_poslano']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($polja as $kljuc => [$oznaka, $maksimum]) {
        $unos[$kljuc] = trim(polje($kljuc));
        if ($unos[$kljuc] === '' || mb_strlen($unos[$kljuc]) > $maksimum) {
            $greska = 'Ispuni sva polja unutar dopuštene duljine.';
        }
    }

    if (!validanZahtjev() || polje('kontakt_url') !== '') {
        http_response_code(400);
        $greska = 'Osvježi stranicu i pokušaj ponovno.';
    } elseif (!filter_var($unos['email'], FILTER_VALIDATE_EMAIL) || strlen($unos['email']) > 254) {
        $greska = 'Upiši valjanu e-mail adresu za odgovor.';
    } elseif (time() - ($_SESSION['kontakt_zadnja_poruka'] ?? 0) < 30) {
        $greska = 'Pričekaj 30 sekundi prije slanja sljedeće poruke.';
    } elseif (!$greska) {
        try {
            $upit = baza()->prepare('INSERT INTO kontakt_poruke (ime, email, predmet, tekst) VALUES (?, ?, ?, ?)');
            $upit->execute(array_values($unos));
            $_SESSION['kontakt_zadnja_poruka'] = time();
            $_SESSION['kontakt_poslano'] = true;
            header('Location: contact.php', true, 303);
            exit;
        } catch (PDOException $e) {
            http_response_code(503);
            $greska = 'Poruku trenutačno nije moguće spremiti. Pokušaj ponovno kasnije.';
        }
    }
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="security-page">
    <section class="security-card">
        <div class="security-header">
            <h2>Kontakt</h2>
            <p>Pošalji pitanje ili komentar o portalu i diplomskom radu.</p>
        </div>
        <div class="security-content">
            <?php if ($greska): ?><p class="auth-alert auth-error" role="alert"><?= htmlspecialchars($greska) ?></p><?php endif; ?>
            <?php if ($poslano): ?><p class="auth-alert auth-success" role="status">Poruka je zaprimljena. Hvala!</p><?php endif; ?>
            <form method="post" class="auth-form">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                <div hidden><label>Web-stranica <input name="kontakt_url" tabindex="-1" autocomplete="off"></label></div>
                <?php foreach ($polja as $kljuc => [$oznaka, $maksimum]): ?>
                    <div class="auth-field">
                        <label for="kontakt-<?= $kljuc ?>"><?= $oznaka ?></label>
                        <?php if ($kljuc === 'tekst'): ?>
                            <textarea id="kontakt-tekst" name="tekst" rows="6" maxlength="<?= $maksimum ?>" required><?= "\n" . htmlspecialchars($unos[$kljuc]) ?></textarea>
                        <?php else: ?>
                            <input id="kontakt-<?= $kljuc ?>" name="<?= $kljuc ?>" maxlength="<?= $maksimum ?>"
                                   type="<?= $kljuc === 'email' ? 'email' : 'text' ?>"
                                   <?= $kljuc === 'email' ? 'autocomplete="email"' : ($kljuc === 'ime' ? 'autocomplete="name"' : '') ?>
                                   value="<?= htmlspecialchars($unos[$kljuc]) ?>" required>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <button class="auth-button" type="submit">Pošalji poruku</button>
            </form>
        </div>
    </section>
</main>
<?php require __DIR__ . '/footer.php'; ?>
