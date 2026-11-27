<?php
require_once __DIR__ . '/auth.php';
date_default_timezone_set('Europe/Zagreb');

$portalStranica = basename($_SERVER['SCRIPT_NAME'], '.php');
$portalNaslovi = [
    'index' => 'Početna',
    'news' => 'Vijesti',
    'article' => 'Članak',
    'forum' => 'Forum',
    'research' => 'Istraživanje',
    'contact' => 'Kontakt',
    'login' => 'Prijava',
    'register' => 'Registracija',
    'profile' => 'Moj profil',
    'public_profile' => 'Profil korisnika',
    'privacy' => 'Privatnost',
    'change_password' => 'Promjena lozinke',
    'admin' => 'Upravljačka ploča',
    'news_admin' => !empty($prikazKategorija) ? 'Kategorije vijesti' : 'Upravljanje vijestima',
    'users_admin' => 'Korisnici',
    'contact_admin' => 'Kontaktne poruke',
    'forum_admin' => 'Moderiranje foruma',
    'quiz_admin' => 'Upravljanje kvizom',
    'research_admin' => 'Istraživački izvori',
];

$prijavljen = isset($_SESSION['user_id']);

$korisnik = $prijavljen ? $_SESSION['username'] : 'gost';

$uloga = $prijavljen ? ($_SESSION['role'] ?? 'user') : 'guest';
$neprocitanePoruke = 0;
if ($uloga === 'administrator') {
    require_once __DIR__ . '/contact_helpers.php';
    try {
        $neprocitanePoruke = brojNeprocitanihPoruka(baza());
    } catch (PDOException $e) {
        // Zaglavlje ostaje dostupno kad se broj poruka ne može dohvatiti.
    }
}
?>

<!DOCTYPE html>
<html lang="hr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $portalNaslovi[$portalStranica] ?? 'Portal' ?> · PHP kroz vrijeme</title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>

<body>
<a class="skip-link" href="#glavni-sadrzaj">Preskoči na sadržaj</a>

<header class="site-header" id="vrh" tabindex="-1">

    <a class="site-brand" href="index.php">
        <img src="images/php-logo.png" alt="" width="56">
        <span>PHP kroz vrijeme</span>
    </a>

    <?php if (!$prijavljen): ?>
        <div class="site-account-links">
            <a href="login.php">Prijava</a>
            <a class="site-register" href="register.php">Registracija</a>
        </div>
    <?php else: ?>
    <div class="site-account">
        <?php if ($uloga === 'administrator'): ?>
            <a class="site-inbox" href="contact_admin.php" id="site-inbox"
               aria-label="Kontaktne poruke, nepročitano: <?= $neprocitanePoruke ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path d="m4 7 8 6 8-6"/>
                </svg>
                <span class="site-inbox-count" <?= $neprocitanePoruke ? '' : 'hidden' ?>><?= $neprocitanePoruke > 99 ? '99+' : $neprocitanePoruke ?></span>
            </a>
            <script src="contact_notifications.js" defer></script>
        <?php endif; ?>
<details class="user-menu">

    <summary class="user-menu-trigger">

        <svg viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.8"
             stroke-linecap="round" stroke-linejoin="round"
             aria-hidden="true">
            <circle cx="12" cy="8" r="4"/>
            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
        </svg>

        <span>
            <strong><?= htmlspecialchars($korisnik, ENT_QUOTES, 'UTF-8') ?></strong>
        </span>

        <svg class="menu-arrow" viewBox="0 0 24 24"
             fill="none" stroke="currentColor"
             stroke-width="2" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
        </svg>

    </summary>

    <ul class="user-dropdown">

            <li class="dropdown-header">
                <span>KORISNIČKI RAČUN</span>
                <strong>
                    <?= htmlspecialchars($korisnik, ENT_QUOTES, 'UTF-8') ?>
                </strong>
            </li>

            <li>
                <a href="profile.php">
                    <svg viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8"
                         aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/>
                        <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                    </svg>
                    Moj profil
                </a>
            </li>

            <?php if ($uloga === 'administrator'): ?>

                <li>
                    <a href="admin.php">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        Upravljačka ploča
                    </a>
                </li>

            <?php endif; ?>

            <?php if ($uloga === 'urednik'): ?>
                <li><a href="news_admin.php">Upravljanje vijestima</a></li>
            <?php endif; ?>

            <?php if ($uloga === 'urednik'): ?>
                <li><a href="quiz_admin.php">Upravljanje kvizom</a></li>
            <?php endif; ?>

            <li class="dropdown-divider"></li>

            <li>
                <form method="post" action="logout.php">

                    <input type="hidden" name="csrf"
                           value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">

                    <button type="submit" class="logout-button">
                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.8"
                             stroke-linecap="round"
                             stroke-linejoin="round"
                             aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path d="m16 17 5-5-5-5"/>
                            <path d="M21 12H9"/>
                        </svg>
                        Odjava
                    </button>

                </form>
            </li>

    </ul>

</details>


    </div>
    <?php endif; ?>

</header>
