<?php
require_once __DIR__ . '/news_helpers.php';
require_once __DIR__ . '/research_findings.php';

$idVijesti = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$vijest = false;
$greskaVijesti = false;
$rasprava = false;
$forumDostupan = true;

try {
    if ($idVijesti) {
        $veza = baza();
        $vijest = objavljenaVijest($veza, $idVijesti);
    }
    if (!$vijest) {
        http_response_code(404);
    }
} catch (PDOException $e) {
    http_response_code(503);
    $greskaVijesti = true;
}

if ($vijest) {
    try {
        $upit = $veza->prepare(
            "SELECT id, status FROM forum_teme WHERE vijest_id = ? AND status IN ('odobren', 'na_cekanju')
             ORDER BY (status = 'odobren') DESC, id LIMIT 1"
        );
        $upit->execute([$idVijesti]);
        $rasprava = $upit->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $forumDostupan = false;
    }
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page news-article">
    <a href="news.php">&larr; Sve vijesti</a>
    <?php if ($greskaVijesti): ?>
        <h2>Vijest trenutačno nije dostupna</h2>
    <?php elseif (!$vijest): ?>
        <h2>Vijest nije pronađena</h2>
    <?php else: ?>
        <article>
            <h2><?= tekstVijesti($vijest['naslov']) ?></h2>
            <p class="news-meta"><?= tekstVijesti($vijest['kategorija']) ?> · <?= tekstVijesti($vijest['autor']) ?> · <?= date('d.m.Y.', strtotime($vijest['objavljeno_at'])) ?></p>
            <p><strong><?= tekstVijesti($vijest['sazetak']) ?></strong></p>
            <?php if (slikaVijesti($vijest['naslovna_slika'])): ?>
                <img src="<?= tekstVijesti($vijest['naslovna_slika']) ?>" alt="<?= tekstVijesti($vijest['naslovna_slika_alt']) ?>">
            <?php endif; ?>
            <div class="news-body"><?= prikaziSadrzajVijesti($vijest['sadrzaj']) ?></div>
            <?php if ($vijest['kategorija'] === KATEGORIJA_DIPLOMSKOG_RADA): ?>
                <p><a href="research.php#nalazi-diplomskog">Metodologija i nalazi diplomskog rada</a></p>
            <?php endif; ?>
        </article>
        <?php if ($forumDostupan): ?>
            <section aria-labelledby="rasprava-o-vijesti">
                <h3 id="rasprava-o-vijesti">Rasprava o vijesti</h3>
                <?php if ($rasprava && $rasprava['status'] === 'odobren'): ?>
                    <a href="forum.php?id=<?= (int) $rasprava['id'] ?>">Otvori raspravu na forumu</a>
                <?php elseif ($rasprava): ?>
                    <p>Rasprava čeka odobrenje.</p>
                <?php elseif ($prijavljen): ?>
                    <a href="forum.php?vijest=<?= (int) $idVijesti ?>#nova-tema">Pokreni raspravu</a>
                <?php else: ?>
                    <a href="login.php">Prijavi se za pokretanje rasprave</a>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
