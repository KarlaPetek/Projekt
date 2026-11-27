<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$greska = '';

try {
    $upit = baza()->prepare(
        'SELECT u.naziv FROM korisnici k JOIN uloge u ON u.id = k.uloga_id
         WHERE k.id = ? AND k.aktivan = 1'
    );
    $upit->execute([$_SESSION['user_id']]);
    if ($upit->fetchColumn() !== 'administrator') {
        http_response_code(403);
        $greska = 'Upravljačka ploča dostupna je administratorima.';
    }
} catch (PDOException $e) {
    http_response_code(503);
    $greska = 'Upravljačka ploča trenutačno nije dostupna.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page admin-layout">
    <?php if (!$greska): ?>
        <?php
        $adminUloga = 'administrator';
        $adminStranica = 'pregled';
        require __DIR__ . '/admin_nav.php';
        ?>
    <?php endif; ?>
    <div class="admin-content">
    <h2>Upravljačka ploča</h2>
    <?php if ($greska): ?>
        <p class="auth-alert auth-error" role="alert"><?= htmlspecialchars($greska, ENT_QUOTES, 'UTF-8') ?></p>
    <?php else: ?>
        <div class="admin-dashboard">
            <section class="news-card">
                <h3><a href="contact_admin.php">Kontaktne poruke</a></h3>
                <p>Pregledaj poruke s kontaktnog obrasca.</p>
            </section>
            <section class="news-card">
                <h3><a href="research_admin.php">Istraživački izvori</a></h3>
                <p>Dodaj i klasificiraj izvore o PHP-u.</p>
            </section>
            <section class="news-card">
                <h3><a href="users_admin.php">Upravljanje korisnicima</a></h3>
                <p>Uređuj profile, uloge i status računa.</p>
            </section>
            <section class="news-card">
                <h3><a href="quiz_admin.php">Upravljanje kvizom</a></h3>
                <p>Dodaj ili uredi pitanja za PHP kviz.</p>
            </section>
            <section class="news-card">
                <h3><a href="news_admin.php">Upravljanje vijestima</a></h3>
                <p>Uređuj vijesti, upravljaj skicama i dodaj kategorije.</p>
            </section>
            <section class="news-card">
                <h3><a href="forum_admin.php">Moderiranje foruma</a></h3>
                <p>Pregledaj teme i objave koje čekaju odobrenje.</p>
            </section>
        </div>
    <?php endif; ?>
    </div>
</main>

<?php require __DIR__ . '/footer.php'; ?>
