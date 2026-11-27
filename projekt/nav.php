<?php
$portalVeze = [
    ['index.php', 'Početna', ['index']],
    ['news.php', 'Vijesti', ['news', 'article']],
    ['research.php', 'Istraživanje', ['research']],
    ['forum.php', 'Forum', ['forum']],
    ['contact.php', 'Kontakt', ['contact']],
];
if (in_array($uloga, ['administrator', 'urednik'], true)) {
    $portalVeze[] = [
        $uloga === 'administrator' ? 'admin.php' : 'news_admin.php',
        'Upravljačka ploča',
        ['admin', 'news_admin', 'forum_admin', 'quiz_admin', 'research_admin', 'users_admin', 'contact_admin'],
    ];
}
?>
<nav class="site-nav" aria-label="Glavna navigacija">
    <ul>
        <?php foreach ($portalVeze as [$adresa, $naziv, $stranice]): ?>
            <li><a href="<?= $adresa ?>" <?= in_array($portalStranica, $stranice, true) ? 'class="active" aria-current="' . ($portalStranica . '.php' === $adresa ? 'page' : 'location') . '"' : '' ?>><?= $naziv ?></a></li>
        <?php endforeach; ?>
    </ul>
</nav>
