<nav class="admin-side-nav" aria-label="Administracija">
    <?php if ($adminUloga === 'administrator'): ?>
        <a href="admin.php" <?= $adminStranica === 'pregled' ? 'aria-current="page"' : '' ?>>Pregled ploče</a>
    <?php endif; ?>
    <span class="side-heading">Sadržaj</span>
    <a href="news_admin.php" <?= $adminStranica === 'vijesti' ? 'aria-current="page"' : '' ?>>Vijesti</a>
    <a href="news_admin.php?prikaz=kategorije" <?= $adminStranica === 'kategorije' ? 'aria-current="page"' : '' ?>>Kategorije vijesti</a>
    <a href="quiz_admin.php" <?= $adminStranica === 'kviz' ? 'aria-current="page"' : '' ?>>Pitanja za kviz</a>
    <?php if ($adminUloga === 'administrator'): ?>
        <a href="research_admin.php" <?= $adminStranica === 'izvori' ? 'aria-current="page"' : '' ?>>Istraživački izvori</a>
    <?php endif; ?>
    <span class="side-heading">Zajednica</span>
    <a href="forum_admin.php" <?= $adminStranica === 'forum' ? 'aria-current="page"' : '' ?>>Moderiranje foruma</a>
    <?php if ($adminUloga === 'administrator'): ?>
        <a href="contact_admin.php" <?= $adminStranica === 'kontakt' ? 'aria-current="page"' : '' ?>>Kontaktne poruke</a>
        <a href="users_admin.php" <?= $adminStranica === 'korisnici' ? 'aria-current="page"' : '' ?>>Korisnici</a>
    <?php endif; ?>
</nav>
