<?php
require_once __DIR__ . '/news_helpers.php';

$trazi = trim(is_string($_GET['q'] ?? null) ? $_GET['q'] : '');
$kategorija = filter_input(INPUT_GET, 'kategorija', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$stranicaVijesti = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$greskaVijesti = false;

try {
    $veza = baza();
    $kategorije = $veza->query('SELECT id, naziv FROM kategorije ORDER BY naziv')->fetchAll(PDO::FETCH_ASSOC);
    $rezultat = popisObjavljenihVijesti($veza, $trazi, $kategorija, $stranicaVijesti);
    $vijesti = $rezultat['vijesti'];
    $stranicaVijesti = $rezultat['stranica'];
    $brojStranica = $rezultat['broj_stranica'];
    $ukupno = $rezultat['ukupno'];
} catch (PDOException $e) {
    http_response_code(503);
    $greskaVijesti = true;
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page news-listing">
    <h1 class="magazine-page-title">Vijesti</h1>
    <?php if ($greskaVijesti): ?>
        <p role="alert">Vijesti trenutačno nisu dostupne. Pokušaj ponovno kasnije.</p>
    <?php else: ?>
        <form class="news-filters" id="news-filters" method="get">
            <label>Pretraži vijesti
                <input type="search" name="q" maxlength="200" placeholder="Naslov ili sadržaj vijesti"
                       value="<?= tekstVijesti($trazi) ?>">
            </label>
            <label>Kategorija
                <select name="kategorija">
                    <option value="0">Sve kategorije</option>
                    <?php foreach ($kategorije as $stavka): ?>
                        <option value="<?= (int) $stavka['id'] ?>" <?= $kategorija === (int) $stavka['id'] ? 'selected' : '' ?>>
                            <?= tekstVijesti($stavka['naziv']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button class="auth-button" type="submit">Pretraži</button>
        </form>

        <div class="news-results-toolbar">
            <p id="news-results-count" role="status" tabindex="-1">Broj rezultata: <?= $ukupno ?></p>
            <a id="news-clear-filters" href="news.php" <?= $trazi !== '' || $kategorija ? '' : 'hidden' ?>>Poništi filtre</a>
        </div>
        <div id="news-results">
            <?php if (!$vijesti): ?>
                <p><?= $trazi !== '' || $kategorija ? 'Nema vijesti koje odgovaraju pretrazi.' : 'Još nema objavljenih vijesti.' ?></p>
            <?php endif; ?>

        <div class="news-grid news-list-grid">
            <?php foreach ($vijesti as $vijest): ?>
                <?php require __DIR__ . '/news_card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($brojStranica > 1): ?>
            <div class="news-pagination" role="navigation" aria-label="Stranice vijesti">
                <?php if ($stranicaVijesti > 1): ?>
                    <a href="?<?= tekstVijesti(http_build_query(['q' => $trazi, 'kategorija' => $kategorija, 'page' => $stranicaVijesti - 1])) ?>">Prethodna</a>
                <?php endif; ?>
                <span>Stranica <?= $stranicaVijesti ?> od <?= $brojStranica ?></span>
                <?php if ($stranicaVijesti < $brojStranica): ?>
                    <a href="?<?= tekstVijesti(http_build_query(['q' => $trazi, 'kategorija' => $kategorija, 'page' => $stranicaVijesti + 1])) ?>">Sljedeća</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<script src="news_filters.js?v=4" defer></script>
<?php require __DIR__ . '/footer.php'; ?>
