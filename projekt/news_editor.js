const poljeSadrzaja = document.querySelector('#sadrzaj-vijesti');
const alatnaTraka = document.querySelector('#oblikovanje-vijesti');

if (poljeSadrzaja && alatnaTraka) {
    alatnaTraka.hidden = false;
    alatnaTraka.addEventListener('click', (dogadaj) => {
        const gumb = dogadaj.target.closest('button[data-format]');
        if (!gumb) return;

        const tekst = poljeSadrzaja.value;
        const pocetak = poljeSadrzaja.selectionStart;
        const kraj = poljeSadrzaja.selectionEnd;
        const format = gumb.dataset.format;

        if (format === 'bold' || format === 'italic') {
            const oznaka = format === 'bold' ? '**' : '*';
            const odabir = tekst.slice(pocetak, kraj) || 'tekst';
            poljeSadrzaja.setRangeText(oznaka + odabir + oznaka, pocetak, kraj);
            poljeSadrzaja.setSelectionRange(pocetak + oznaka.length, pocetak + oznaka.length + odabir.length);
        } else {
            const pocetakRetka = pocetak === 0 ? 0 : tekst.lastIndexOf('\n', pocetak - 1) + 1;
            const zadnjiOdabrani = kraj > pocetak && tekst[kraj - 1] === '\n' ? kraj - 1 : kraj;
            const noviRedak = tekst.indexOf('\n', zadnjiOdabrani);
            const krajRetka = noviRedak === -1 ? tekst.length : noviRedak;
            const retci = tekst.slice(pocetakRetka, krajRetka);
            const oznaka = format === 'heading' ? '## ' : '- ';
            const oblikovani = (retci || (format === 'heading' ? 'Podnaslov' : 'Stavka'))
                .split('\n').map((redak) => oznaka + redak.replace(/^(## |- )/, '')).join('\n');
            poljeSadrzaja.setRangeText(oblikovani, pocetakRetka, krajRetka, 'select');
        }

        poljeSadrzaja.focus();
    });
}
