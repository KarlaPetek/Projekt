const mjestoInput = document.getElementById('mjesto-pretraga');
const mjestoIdInput = document.getElementById('mjesto-id');
const postanskiInput = document.getElementById('postanski-broj');
const zupanijaInput = document.getElementById('zupanija');
const popis = document.getElementById('mjesta-rezultati');
const placeWrapper = document.getElementById('place-wrapper');
let mjTimer;
let brojZahtjeva = 0;

function zatvoriPopis() {
    popis.replaceChildren();
}

mjestoInput.addEventListener('input', () => {
    mjestoIdInput.value = '';
    if (postanskiInput) postanskiInput.value = '';
    if (zupanijaInput) zupanijaInput.value = '';
    zatvoriPopis();
    clearTimeout(mjTimer);
    const tekst = mjestoInput.value.trim();
    const ovajZahtjev = ++brojZahtjeva;
    if (tekst.length < 2) return;

    mjTimer = setTimeout(async () => {
        try {
            const odgovor = await fetch('mjesta_pretraga.php?q=' + encodeURIComponent(tekst));
            if (!odgovor.ok) throw new Error('Pretraživanje nije dostupno.');
            const mjesta = await odgovor.json();
            if (ovajZahtjev !== brojZahtjeva) return;
            zatvoriPopis();
            mjesta.forEach(mjesto => {
                const stavka = document.createElement('li');
                const gumb = document.createElement('button');
                gumb.type = 'button';
                gumb.textContent = `${mjesto.naziv} — ${mjesto.postanski_broj} — ${mjesto.zupanija}`;
                gumb.addEventListener('click', () => {
                    mjestoInput.value = mjesto.naziv;
                    mjestoIdInput.value = mjesto.id;
                    if (postanskiInput) postanskiInput.value = mjesto.postanski_broj;
                    if (zupanijaInput) zupanijaInput.value = mjesto.zupanija;
                    zatvoriPopis();
                });
                stavka.appendChild(gumb);
                popis.appendChild(stavka);
            });
        } catch (greska) {
            if (ovajZahtjev === brojZahtjeva) zatvoriPopis();
        }
    }, 250);
});

document.addEventListener('click', event => {
    if (!placeWrapper.contains(event.target)) zatvoriPopis();
});
mjestoInput.addEventListener('keydown', event => {
    if (event.key === 'Escape') zatvoriPopis();
});
