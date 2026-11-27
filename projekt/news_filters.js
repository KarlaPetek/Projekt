const obrazacVijesti = document.querySelector('#news-filters');
const rezultatiVijesti = document.querySelector('#news-results');
const brojRezultata = document.querySelector('#news-results-count');
const ponistiFiltre = document.querySelector('#news-clear-filters');

function dodajElement(roditelj, oznaka, tekst, klasa) {
    const element = document.createElement(oznaka);
    if (tekst) element.textContent = tekst;
    if (klasa) element.className = klasa;
    roditelj.append(element);
    return element;
}

function iscrtajVijesti(podaci, parametri) {
    const prikaz = document.createDocumentFragment();
    const filtrirano = Boolean(parametri.get('q')?.trim() || Number(parametri.get('kategorija')));
    if (!podaci.vijesti.length) {
        dodajElement(prikaz, 'p', filtrirano
            ? 'Nema vijesti koje odgovaraju pretrazi.'
            : 'Još nema objavljenih vijesti.');
    }

    const mreza = dodajElement(prikaz, 'div', '', 'news-grid news-list-grid');
    for (const vijest of podaci.vijesti) {
        const kartica = dodajElement(mreza, 'article', '', 'news-card news-list-card');
        const imaSliku = /^(images|uploads)\/(?:[\w-]+\/)*[\w.-]+\.(?:jpe?g|png|webp|gif)$/i.test(vijest.naslovna_slika ?? '');
        const slika = dodajElement(kartica, 'img', '', imaSliku ? 'news-card-image' : 'news-card-image news-card-image-default');
        slika.width = 640;
        slika.height = 360;
        slika.loading = 'lazy';
        slika.decoding = 'async';
        slika.alt = imaSliku ? (vijest.naslovna_slika_alt ?? '') : '';
        slika.src = imaSliku ? vijest.naslovna_slika : 'images/php-hero.jpg';
        const sadrzaj = dodajElement(kartica, 'div', '', 'news-card-content');
        dodajElement(sadrzaj, 'p', vijest.kategorija, 'news-card-category');
        const naslov = dodajElement(sadrzaj, 'h3');
        dodajElement(naslov, 'a', vijest.naslov).href = `article.php?id=${encodeURIComponent(vijest.id)}`;
        dodajElement(sadrzaj, 'p', vijest.sazetak, 'news-card-summary');
        const datum = vijest.objavljeno_at.slice(0, 10);
        const [godina, mjesec, dan] = datum.split('-');
        const podaciObjave = dodajElement(sadrzaj, 'p', '', 'news-meta news-card-byline');
        dodajElement(podaciObjave, 'span', vijest.autor);
        dodajElement(podaciObjave, 'time', `${dan}.${mjesec}.${godina}.`).dateTime = datum;
    }

    if (podaci.broj_stranica > 1) {
        const navigacija = dodajElement(prikaz, 'div', '', 'news-pagination');
        navigacija.setAttribute('role', 'navigation');
        navigacija.setAttribute('aria-label', 'Stranice vijesti');
        const poveznica = (tekst, broj) => {
            const odrediste = new URLSearchParams(parametri);
            odrediste.set('page', broj);
            dodajElement(navigacija, 'a', tekst).href = `?${odrediste}`;
        };
        if (podaci.stranica > 1) poveznica('Prethodna', podaci.stranica - 1);
        dodajElement(navigacija, 'span', `Stranica ${podaci.stranica} od ${podaci.broj_stranica}`);
        if (podaci.stranica < podaci.broj_stranica) poveznica('Sljedeća', podaci.stranica + 1);
    }
    rezultatiVijesti.replaceChildren(prikaz);
    brojRezultata.textContent = `Broj rezultata: ${podaci.ukupno}`;
    ponistiFiltre.hidden = !filtrirano;
}

if (obrazacVijesti && rezultatiVijesti && brojRezultata && ponistiFiltre) {
    let aktivniZahtjev;

    async function ucitajVijesti(parametri, fokusirajRezultate = false) {
        aktivniZahtjev?.abort();
        const zahtjev = new AbortController();
        aktivniZahtjev = zahtjev;
        const upit = parametri.toString();
        const adresa = upit ? `?${upit}` : '';
        rezultatiVijesti.setAttribute('aria-busy', 'true');
        try {
            const odgovor = await fetch(`api/vijesti.php${adresa}`, { signal: zahtjev.signal });
            if (!odgovor.ok) throw new Error('Dohvat vijesti nije uspio.');
            const podaci = await odgovor.json();
            if (zahtjev.signal.aborted) return;
            iscrtajVijesti(podaci, parametri);
            if (location.search !== adresa) history.pushState(null, '', adresa || location.pathname);
            if (fokusirajRezultate) brojRezultata.focus();
        } catch (greska) {
            if (!zahtjev.signal.aborted) location.assign(adresa || location.pathname);
        } finally {
            if (aktivniZahtjev === zahtjev) {
                rezultatiVijesti.removeAttribute('aria-busy');
            }
        }
    }

    obrazacVijesti.addEventListener('submit', (dogadaj) => {
        dogadaj.preventDefault();
        ucitajVijesti(new URLSearchParams(new FormData(obrazacVijesti)));
    });

    ponistiFiltre.addEventListener('click', (dogadaj) => {
        if (dogadaj.button !== 0 || dogadaj.ctrlKey || dogadaj.metaKey ||
            dogadaj.shiftKey || dogadaj.altKey) return;
        dogadaj.preventDefault();
        obrazacVijesti.elements.q.value = '';
        obrazacVijesti.elements.kategorija.value = '0';
        ucitajVijesti(new URLSearchParams(), true);
    });

    rezultatiVijesti.addEventListener('click', (dogadaj) => {
        const poveznica = dogadaj.target.closest('.news-pagination a');
        if (!poveznica || dogadaj.button !== 0 || dogadaj.ctrlKey || dogadaj.metaKey ||
            dogadaj.shiftKey || dogadaj.altKey) return;
        dogadaj.preventDefault();
        ucitajVijesti(new URL(poveznica.href).searchParams, true);
    });

    window.addEventListener('popstate', () => location.reload());
}
