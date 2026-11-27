<?php
require_once __DIR__ . '/php_releases.php';
[$izdanja, $staraKopija] = dohvatiPhpIzdanja();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/research_sources.php';
require_once __DIR__ . '/research_findings.php';

try {
    $kvizPitanja = baza()->query(
        'SELECT id, pitanje, odgovor_1, odgovor_2, odgovor_3, tocni, objasnjenje
         FROM kviz_pitanja ORDER BY id'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $kvizPitanja = [];
}

$odabraniStav = $_GET['stav'] ?? '';
$odabraniStav = is_string($odabraniStav) && isset(STAVOVI_IZVORA[$odabraniStav]) ? $odabraniStav : '';
$odabranaGodina = filter_input(INPUT_GET, 'godina', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1900, 'max_range' => (int) date('Y')],
]) ?: 0;
$izvoriNedostupni = false;
$kategorijaDiplomskog = 0;

try {
    $vezaIzvora = baza();
    $upitKategorije = $vezaIzvora->prepare('SELECT id FROM kategorije WHERE naziv = ?');
    $upitKategorije->execute([KATEGORIJA_DIPLOMSKOG_RADA]);
    $kategorijaDiplomskog = (int) $upitKategorije->fetchColumn();
    $godineIzvora = $vezaIzvora->query(
        'SELECT DISTINCT godina_objave FROM istrazivacki_izvori ORDER BY godina_objave DESC'
    )->fetchAll(PDO::FETCH_COLUMN);
    $upitIzvora = $vezaIzvora->prepare(
        'SELECT naslov, autor, url, godina_objave, stav, glavni_argument FROM istrazivacki_izvori
         WHERE (? = 0 OR godina_objave = ?) AND (? = \'\' OR stav = ?)
         ORDER BY godina_objave DESC, id DESC'
    );
    $upitIzvora->execute([$odabranaGodina, $odabranaGodina, $odabraniStav, $odabraniStav]);
    $istrazivackiIzvori = $upitIzvora->fetchAll(PDO::FETCH_ASSOC);
    $brojPoStavu = array_fill_keys(array_keys(STAVOVI_IZVORA), 0) + ['neklasificiran' => 0];
    $brojPoGodini = [];
    foreach ($istrazivackiIzvori as $izvor) {
        $godina = (int) $izvor['godina_objave'];
        $stav = $izvor['stav'] ?? 'neklasificiran';
        $brojPoGodini[$godina] = ($brojPoGodini[$godina] ?? 0) + 1;
        $brojPoStavu[$stav]++;
    }
    ksort($brojPoGodini);
} catch (PDOException $e) {
    $izvoriNedostupni = true;
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>

<main id="glavni-sadrzaj" tabindex="-1" class="news-page research-page">
    <h1 class="magazine-page-title">Istraživanje</h1>
    <p>Zašto se tvrdnje o zastarjelosti PHP-a ponavljaju i kako se uspoređuju s njegovom stvarnom primjenom?</p>
    <nav class="section-shortcuts" aria-label="Odjeljci istraživanja">
        <a href="#sazetak-nalaza">Sažetak nalaza</a>
        <a href="#zakljucak-istrazivanja">Zaključak</a>
        <a href="#istrazivacki-izvori">Izvori i grafikoni</a>
        <a href="#povijest-php">Vremenska crta</a>
        <a href="#php-kviz">Kviz</a>
    </nav>
    <?php require __DIR__ . '/research_thesis_section.php'; ?>
    <details class="research-panel" id="povijest-php">
        <summary><h3>Vremenska crta razvoja PHP-a</h3></summary>
        <div class="research-panel-content">
        <p>Kako je PHP od alata za osobne stranice postao jezik za razvoj web-aplikacija.</p>
        <ol class="research-timeline" role="list">
            <li>
                <time datetime="1995">1995.</time>
                <h4>Prva javna objava PHP Tools</h4>
                <p>Rasmus Lerdorf objavio je izvorni kod alata koji je započeo kao skup skripti za praćenje posjeta njegovu internetskom životopisu.</p>
                <a href="https://www.php.net/manual/en/history.php.php">Povijest PHP Tools</a>
            </li>
            <li>
                <time datetime="1998">1998.</time>
                <h4>PHP 3</h4>
                <p>Jezik je dobio prepisani parser i proširivu arhitekturu. Naziv PHP dobio je značenje PHP: Hypertext Preprocessor.</p>
                <a href="https://www.php.net/manual/en/history.php.php">Povijest PHP-a 3</a>
            </li>
            <li>
                <time datetime="2000">2000.</time>
                <h4>PHP 4</h4>
                <p>Zend Engine postao je temelj jezika, a ugrađena podrška za sesije olakšala je pamćenje stanja korisnika između zahtjeva.</p>
                <a href="https://www.php.net/manual/en/history.php.php">Povijest PHP-a 4</a>
            </li>
            <li>
                <time datetime="2004">2004.</time>
                <h4>PHP 5</h4>
                <p>Zend Engine II donio je novi objektni model, uključujući vidljivost članova klasa i sučelja.</p>
                <a href="https://www.php.net/manual/en/history.php.php">Povijest PHP-a 5</a>
            </li>
            <li>
                <time datetime="2015">2015.</time>
                <h4>PHP 7</h4>
                <p>Unaprijeđeni Zend Engine ubrzao je izvršavanje i smanjio potrošnju memorije. Jezik je dobio deklaracije skalarnih i povratnih tipova.</p>
                <a href="https://www.php.net/releases/7_0_0.php">Objava PHP-a 7.0</a>
            </li>
            <li>
                <time datetime="2020">2020.</time>
                <h4>PHP 8.0</h4>
                <p>Dodani su imenovani argumenti, unijski tipovi, atributi i JIT kompilacija.</p>
                <a href="https://www.php.net/releases/8.0/en.php">Objava PHP-a 8.0</a>
            </li>
            <li>
                <time datetime="2024">2024.</time>
                <h4>PHP 8.4</h4>
                <p>Dodani su pristupnici svojstava (property hooks) i mogućnost zasebnog određivanja vidljivosti za čitanje i pisanje svojstava.</p>
                <a href="https://www.php.net/releases/8.4/en.php">Objava PHP-a 8.4</a>
            </li>
        </ol>
        </div>
    </details>
    <details class="research-panel" id="mit-ili-stvarnost">
        <summary><h3>Mit ili stvarnost?</h3></summary>
        <div class="research-panel-content">
        <div class="news-grid">
            <article class="news-card">
                <h4>„PHP nema deklaracije tipova.”</h4>
                <p><strong>Mit.</strong> PHP omogućuje deklariranje tipova parametara, povratnih vrijednosti i svojstava klasa. Unijski tipovi omogućuju da vrijednost pripada jednom od više dopuštenih tipova.</p>
                <a href="https://www.php.net/manual/en/language.types.declarations.php">Deklaracije tipova u PHP-u</a>
            </article>
            <article class="news-card">
                <h4>„PHP se može izvršavati iz naredbenog retka.”</h4>
                <p><strong>Stvarnost.</strong> PHP ima sučelje naredbenog retka (CLI). Njime se mogu pokretati skripte za obradu podataka i automatizaciju bez web-poslužitelja.</p>
                <a href="https://www.php.net/manual/en/features.commandline.php">PHP u naredbenom retku</a>
            </article>
            <article class="news-card">
                <h4>„JIT ubrzava svaku PHP aplikaciju.”</h4>
                <p><strong>Ovisi o opterećenju.</strong> Tim PHP-a zabilježio je dobitke na sintetičkim testovima i kod nekih dugotrajnih procesa. Pri uvođenju JIT-a u PHP 8.0 performanse tipičnih aplikacija bile su usporedive s PHP-om 7.4.</p>
                <a href="https://www.php.net/releases/8.0/en.php#jit">Rezultati JIT-a u objavi PHP-a 8.0</a>
            </article>
            <article class="news-card">
                <h4>„Stara verzija PHP-a može ostati bez zakrpa.”</h4>
                <p><strong>Stvarnost.</strong> Nakon završetka aktivne podrške slijedi razdoblje sigurnosne podrške za kritične probleme. Kad i ono završi, ta verzija više ne prima službene zakrpe.</p>
                <a href="https://www.php.net/supported-versions.php">Rokovi podrške za verzije PHP-a</a>
            </article>
        </div>
        </div>
    </details>
    <details class="research-panel" id="php-kviz">
        <summary><h3 id="php-kviz-naslov">Kratki PHP kviz</h3></summary>
        <section class="research-panel-content research-quiz" id="research-quiz" aria-labelledby="php-kviz-naslov">
        <p>Odaberi jedan odgovor. Nakon svakog pitanja vidjet ćeš objašnjenje, a na kraju broj bodova i ocjenu od 1 do 5.</p>
        <p id="quiz-progress" hidden></p>
        <progress id="quiz-meter" aria-label="Odgovorena pitanja" max="<?= max(1, count($kvizPitanja)) ?>" value="0" hidden></progress>
        <?php if (!$kvizPitanja): ?><p>Pitanja trenutačno nisu dostupna.</p><?php endif; ?>
        <?php foreach ($kvizPitanja as $redniBroj => $pitanje): ?>
            <fieldset data-php-quiz>
                <legend><?= $redniBroj + 1 ?>. <?= htmlspecialchars($pitanje['pitanje']) ?></legend>
                <?php for ($broj = 1; $broj <= 3; $broj++): ?>
                    <label>
                        <input type="radio" name="php-kviz-<?= (int) $pitanje['id'] ?>"
                               <?= $broj === (int) $pitanje['tocni'] ? 'data-correct' : '' ?>>
                        <?= htmlspecialchars($pitanje['odgovor_' . $broj]) ?>
                    </label>
                <?php endfor; ?>
                <p class="quiz-feedback" role="status"></p>
                <p data-explanation hidden><?= htmlspecialchars($pitanje['objasnjenje']) ?></p>
            </fieldset>
        <?php endforeach; ?>
        <p id="quiz-result" role="status" hidden></p>
        <button id="quiz-next" class="auth-button" type="button" hidden>Sljedeće pitanje</button>
        <button id="quiz-restart" class="auth-button" type="button" hidden>Igraj ponovno</button>
        <p class="quiz-practice"><a href="https://www.w3schools.com/php/php_exercises.asp">Vježbaj PHP na W3Schoolsu ↗</a></p>
        <noscript><p>Za prikaz jednog pitanja po koraku i provjeru odgovora uključi JavaScript.</p></noscript>
        </section>
    </details>
    <details class="research-panel" id="istrazivacki-izvori" <?= $odabranaGodina || $odabraniStav ? 'open' : '' ?>>
        <summary><h3>Istraživački izvori</h3></summary>
        <div class="research-panel-content">
        <?php if ($izvoriNedostupni): ?>
            <p>Izvori trenutačno nisu dostupni.</p>
        <?php elseif (!$godineIzvora): ?>
            <p>Još nema unesenih istraživačkih izvora.</p>
        <?php else: ?>
            <form action="research.php#istrazivacki-izvori" method="get" class="news-filters">
                <label>Godina objave
                    <select name="godina">
                        <option value="0">Sve godine</option>
                        <?php foreach ($godineIzvora as $godina): ?>
                            <option value="<?= (int) $godina ?>" <?= $odabranaGodina === (int) $godina ? 'selected' : '' ?>><?= (int) $godina ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Stav prema PHP-u
                    <select name="stav">
                        <option value="">Svi stavovi</option>
                        <?php foreach (STAVOVI_IZVORA as $kod => $naziv): ?>
                            <option value="<?= $kod ?>" <?= $odabraniStav === $kod ? 'selected' : '' ?>><?= $naziv ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit">Filtriraj</button>
            </form>
            <?php if (!$istrazivackiIzvori): ?><p>Nijedan izvor ne odgovara odabranim filtrima.</p><?php endif; ?>
            <?php if ($istrazivackiIzvori): ?>
                <?php
                $brojIzvora = count($istrazivackiIzvori);
                $najvisePoGodini = max($brojPoGodini);
                $oznakeStavova = STAVOVI_IZVORA + ['neklasificiran' => 'Još nije klasificiran'];
                ?>
                <div class="news-grid research-charts">
                    <section class="news-card" aria-labelledby="grafikon-godine">
                        <h4 id="grafikon-godine">Broj izvora po godini</h4>
                        <ul class="research-bars">
                            <?php foreach ($brojPoGodini as $godina => $broj): ?>
                                <li>
                                    <span><?= $godina ?>.</span>
                                    <meter min="0" max="<?= $najvisePoGodini ?>" value="<?= $broj ?>" aria-hidden="true"></meter>
                                    <strong><?= $broj ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                    <section class="news-card" aria-labelledby="grafikon-stavovi">
                        <h4 id="grafikon-stavovi">Stavovi prema PHP-u</h4>
                        <p>Broj izvora u prikazu: <?= $brojIzvora ?></p>
                        <ul class="research-bars">
                            <?php foreach ($oznakeStavova as $kod => $naziv): ?>
                                <li>
                                    <span><?= $naziv ?></span>
                                    <meter min="0" max="<?= $brojIzvora ?>" value="<?= $brojPoStavu[$kod] ?>" aria-hidden="true"></meter>
                                    <strong><?= $brojPoStavu[$kod] ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                </div>
            <?php endif; ?>
            <div class="news-grid">
                <?php foreach ($istrazivackiIzvori as $izvor): ?>
                    <article class="news-card">
                        <h4>
                            <?php if (valjanaPoveznicaIzvora($izvor['url'])): ?>
                                <a href="<?= htmlspecialchars($izvor['url']) ?>"><?= htmlspecialchars($izvor['naslov']) ?></a>
                            <?php else: ?>
                                <?= htmlspecialchars($izvor['naslov']) ?>
                            <?php endif; ?>
                        </h4>
                        <p class="news-meta">
                            <?= (int) $izvor['godina_objave'] ?>
                            <?php if ($izvor['autor']): ?> · <?= htmlspecialchars($izvor['autor']) ?><?php endif; ?>
                            · <?= STAVOVI_IZVORA[$izvor['stav']] ?? 'Još nije klasificiran' ?>
                        </p>
                        <?php if ($izvor['glavni_argument']): ?><p><?= htmlspecialchars($izvor['glavni_argument']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        </div>
    </details>
    <details class="research-panel" id="php-izdanja">
        <summary><h3>Nedavna stabilna izdanja PHP-a</h3></summary>
        <div class="research-panel-content">
        <?php if (!$izdanja): ?>
            <p>Podaci o izdanjima trenutačno nisu dostupni.</p>
        <?php else: ?>
            <?php if ($staraKopija): ?>
                <p>Prikazana su posljednja spremljena izdanja.</p>
            <?php endif; ?>
            <div class="news-grid">
                <?php foreach ($izdanja as $izdanje): ?>
                    <article class="news-card">
                        <h4>PHP <?= htmlspecialchars($izdanje['verzija'], ENT_QUOTES, 'UTF-8') ?></h4>
                        <p><time datetime="<?= $izdanje['datum'] ?>"><?= date('d.m.Y.', strtotime($izdanje['datum'])) ?></time></p>
                        <a href="<?= htmlspecialchars($izdanje['url'], ENT_QUOTES, 'UTF-8') ?>">Bilješke o izdanju</a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <p>Izvor podataka je <a href="https://github.com/php/php-src/releases">službeni repozitorij PHP-a na GitHubu</a>.</p>
        </div>
    </details>
</main>

<script src="research_quiz.js?v=<?= filemtime(__DIR__ . '/research_quiz.js') ?>" defer></script>
<script src="research_sections.js" defer></script>
<?php require __DIR__ . '/footer.php'; ?>
