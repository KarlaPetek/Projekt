<?php
require_once __DIR__ . '/news_helpers.php';

try {
    $najnovije = array_slice(popisObjavljenihVijesti(baza(), '', 0, 1)['vijesti'], 0, 2);
    $greskaVijesti = false;
} catch (PDOException $e) {
    $najnovije = [];
    $greskaVijesti = true;
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="home-main">
    <section class="hero">
        <div class="hero-content">
            <h1>PHP kroz vrijeme</h1>
            <p>Zašto PHP prati glas zastarjelog jezika? Istraži što o tome govore izvori, kako se jezik mijenjao i gdje se danas koristi.</p>
            <div class="hero-actions">
                <a href="research.php#sazetak-nalaza" class="hero-button">Istraži nalaze</a>
                <a href="research.php#php-kviz" class="hero-button hero-secondary">Isprobaj kviz</a>
            </div>
        </div>
    </section>

    <section class="info-cards" id="o-projektu">
        <div class="info-card">
            <div class="card-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M2 21v-2a4 4 0 0 1 4-4h6a4 4 0 0 1 4 4v2M16 3.13a4 4 0 0 1 0 7.75M22 21v-2a4 4 0 0 0-3-3.87"/>
                </svg>
            </div>
            <div class="card-text">
                <h2>Vijesti i rasprave</h2>
                <p>Prati novosti iz PHP svijeta i pridruži se raspravi o jeziku i njegovoj primjeni.</p>
                <div class="home-card-links"><a href="news.php">Vijesti</a><a href="forum.php">Forum</a></div>
            </div>
        </div>
        <div class="info-card">
            <div class="card-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m12 2 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 17l9 5 9-5"/>
                </svg>
            </div>
            <div class="card-text">
                <h2>O projektu</h2>
                <p>Ova web-aplikacija izrađuje se u sklopu diplomskog rada o percepciji zastarjelosti programskog jezika PHP. Cilj je prikazati njegov razvoj, analizirati aktualnu upotrebu i usporediti ga s drugim tehnologijama.</p>
            </div>
        </div>
    </section>

    <section class="magazine-section home-latest" aria-labelledby="najnovije-vijesti">
        <div class="magazine-section-heading">
            <h2 id="najnovije-vijesti">Najnovije vijesti</h2>
            <a class="magazine-text-link" href="news.php">Sve vijesti <span aria-hidden="true">→</span></a>
        </div>
        <?php if ($najnovije): ?>
            <div class="news-grid home-latest-grid">
                <?php foreach ($najnovije as $vijest): ?>
                    <?php require __DIR__ . '/news_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p><?= $greskaVijesti ? 'Vijesti trenutačno nisu dostupne.' : 'Još nema objavljenih vijesti.' ?></p>
        <?php endif; ?>
    </section>

</main>
<?php require __DIR__ . '/footer.php'; ?>
