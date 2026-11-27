const kviz = document.querySelector('#research-quiz');

if (kviz?.querySelector('[data-php-quiz]')) {
    const pitanja = [...kviz.querySelectorAll('[data-php-quiz]')];
    const napredak = kviz.querySelector('#quiz-progress');
    const traka = kviz.querySelector('#quiz-meter');
    const rezultat = kviz.querySelector('#quiz-result');
    const sljedece = kviz.querySelector('#quiz-next');
    const ponovno = kviz.querySelector('#quiz-restart');
    let indeks = 0;
    let tocni = 0;

    function prikaziPitanje() {
        pitanja.forEach((pitanje, redniBroj) => {
            pitanje.hidden = redniBroj !== indeks;
        });
        traka.hidden = false;
        traka.value = indeks;
        napredak.textContent = `Pitanje ${indeks + 1} od ${pitanja.length}`;
        sljedece.textContent = indeks === pitanja.length - 1 ? 'Prikaži rezultat' : 'Sljedeće pitanje';
        sljedece.hidden = true;
    }

    pitanja.forEach((pitanje) => {
        const povratnaInformacija = pitanje.querySelector('.quiz-feedback');
        const tocanOdgovor = pitanje.querySelector('[data-correct]');
        const objasnjenje = pitanje.querySelector('[data-explanation]').textContent.trim();

        pitanje.addEventListener('change', (dogadaj) => {
            const tocan = dogadaj.target === tocanOdgovor;
            pitanje.querySelectorAll('input').forEach((unos) => { unos.disabled = true; });
            traka.value = indeks + 1;
            const odgovor = tocanOdgovor.closest('label').textContent.trim();
            povratnaInformacija.textContent = tocan
                ? `Točno! ${objasnjenje}`
                : `Netočno. Točan odgovor je „${odgovor}”. ${objasnjenje}`;
            povratnaInformacija.dataset.rezultat = tocan ? 'tocno' : 'netocno';
            sljedece.hidden = false;
        });
    });

    sljedece.addEventListener('click', () => {
        if (pitanja[indeks].querySelector('[data-correct]').checked) tocni++;
        indeks++;

        if (indeks < pitanja.length) {
            prikaziPitanje();
            pitanja[indeks].querySelector('input').focus();
        } else {
            pitanja[indeks - 1].hidden = true;
            napredak.hidden = true;
            sljedece.hidden = true;
            rezultat.hidden = false;
            const udio = tocni / pitanja.length;
            const ocjena = 1 + [0.5, 0.65, 0.8, 0.9].filter(prag => udio >= prag).length;
            rezultat.textContent = `Ocjena ${ocjena}/5 · Točni odgovori: ${tocni} od ${pitanja.length} (${Math.round(udio * 100)} %).`;
            ponovno.hidden = false;
            ponovno.focus();
        }
    });

    ponovno.addEventListener('click', () => {
        indeks = 0;
        tocni = 0;
        for (const pitanje of pitanja) {
            pitanje.querySelectorAll('input').forEach((odgovor) => {
                odgovor.disabled = false;
                odgovor.checked = false;
            });
            const povratnaInformacija = pitanje.querySelector('.quiz-feedback');
            povratnaInformacija.textContent = '';
            delete povratnaInformacija.dataset.rezultat;
        }
        rezultat.hidden = true;
        ponovno.hidden = true;
        napredak.hidden = false;
        prikaziPitanje();
        pitanja[0].querySelector('input').focus();
    });

    napredak.hidden = false;
    prikaziPitanje();
}
