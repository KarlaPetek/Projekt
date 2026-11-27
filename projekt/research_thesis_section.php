<details class="research-panel" id="nalazi-diplomskog" open>
    <summary><h3>Metodologija i preliminarni nalazi diplomskog rada</h3></summary>
    <div class="research-panel-content">
        <p>Uzorkom je obuhvaćeno <strong>30 od 33 evidentirana teksta</strong> o zastarjelosti i relevantnosti PHP-a. Uključeni tekstovi potječu od 2011. do 2026. Tri kandidata isključena su zbog nedostupnosti cjelovitog teksta ili slabe povezanosti s istraživačkim pitanjem.</p>
        <p>Stav autora određen je prema cjelini teksta, a teme su kodirane zasebno. Jedan članak može obuhvatiti više tema ili spomenuti više tehnologija. Rezultati opisuju namjerno odabran uzorak. Završna provjera izvora i ponovljeno kodiranje još su u tijeku.</p>
        <div class="news-grid research-charts">
            <?php foreach (DIPLOMSKI_RASPODJELE as $oznaka => $raspodjela): ?>
                <section class="news-card">
                    <h4><?= htmlspecialchars($oznaka) ?></h4>
                    <ul class="research-bars">
                        <?php foreach ($raspodjela as $naziv => $broj): ?>
                            <li>
                                <span><?= htmlspecialchars($naziv) ?></span>
                                <meter min="0" max="30" value="<?= $broj ?>" aria-hidden="true"></meter>
                                <strong><?= $broj ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
        <p>U četiri razdoblja korištena je radna vremenska klasifikacija iz tablice analize. U popisu izvora prikazuje se izvorna godina objave gdje je poznata, uz napomenu za vremenski osjetljive tekstove.</p>
        <h4>Pokazatelji stvarne primjene</h4>
        <ul>
            <li>Prema presjeku W3Techsa u radu, PHP je činio 73,1 % web-mjesta s poznatim poslužiteljskim jezikom 1. studenoga 2025. i 69,1 % 3. studenoga 2026. U radu je za 27. studenoga 2026. zabilježeno 67,9 %. <a href="https://w3techs.com/technologies/details/pl-php">W3Techs</a></li>
            <li>Udio generacije PHP 8 među web-mjestima koja koriste PHP u istom je ranijem presjeku porastao s 52,7 % na 66 %. <a href="https://w3techs.com/technologies/history_details/pl-php">Povijest verzija prema W3Techsu</a></li>
            <li>U anketi Stack Overflow Developer Survey 2026, prema podacima iz rada, PHP je koristilo 17,7 % ispitanika koji su odgovorili na pitanje o jezicima. <a href="https://survey.stackoverflow.co/2026/technology/data/languages">Stack Overflow Developer Survey</a></li>
        </ul>
        <p>Prvi pokazatelj broji web-mjesta, drugi verzije među PHP web-mjestima, a treći odgovore programera. Svaki zato opisuje drugi dio slike o korištenju PHP-a.</p>
        <section aria-labelledby="sazetak-nalaza">
            <h4 id="sazetak-nalaza">Sažetak nalaza</h4>
            <p>U preliminarnoj analizi 24 od 30 tekstova (80 %) pozitivno ocjenjuju PHP, četiri ga ocjenjuju negativno, a dva imaju neutralan ili mješovit stav. I naslov može stvoriti drukčiji dojam od zaključka članka. Pet od devet tekstova s negativno oblikovanim naslovom na kraju iznosi pozitivan stav.</p>
            <p>Najčešće teme u uzorku su ekosustav (29 tekstova), reputacija (23) i tržišna primjena (22). U svih sedam tekstova iz prvog razdoblja pojavljuje se dizajn jezika, a u sedam od osam tekstova iz posljednjeg razdoblja modernizacija. Ta usporedba pokazuje promjenu naglaska unutar odabranih članaka. Učestalost teme govori koliko je puta obrađena, dok stav autora pokazuje u kojem je smjeru argumentirao.</p>
        </section>
        <section aria-labelledby="zakljucak-istrazivanja">
            <h4 id="zakljucak-istrazivanja">Zaključak</h4>
            <p>U analiziranim tekstovima percepciju zastarjelosti PHP-a oblikuju tehničke kritike, reputacija jezika i konkurencija drugih tehnologija. Podaci iz rada istodobno pokazuju pad relativnog udjela PHP-a među web-mjestima s poznatim poslužiteljskim jezikom i porast udjela PHP-a 8 među web-mjestima koja već koriste PHP. Zajedno upućuju na to da PHP ostaje u širokoj primjeni, dok se dio postojećih sustava modernizira.</p>
            <p>Opravdanost tvrdnje o zastarjelosti zato ovisi o tome govori li se o konkretnoj verziji, aplikaciji ili jeziku u cjelini. Namjerno odabrani uzorak od 30 tekstova i radna klasifikacija omogućuju usporedbu argumenata u korpusu. Za procjenu stavova cijele programerske zajednice bio bi potreban reprezentativan uzorak.</p>
        </section>
        <div class="home-card-links">
            <a href="#istrazivacki-izvori">Pregledaj korpus izvora</a>
            <?php if ($kategorijaDiplomskog): ?>
                <a href="news.php?kategorija=<?= $kategorijaDiplomskog ?>">Pročitaj vijesti iz diplomskog rada</a>
            <?php endif; ?>
            <a href="forum.php">Pridruži se raspravi</a>
        </div>
    </div>
</details>
