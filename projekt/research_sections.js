function otvoriPovezaniOdjeljak() {
    const oznaka = window.location.hash.slice(1);
    const odrediste = oznaka ? document.getElementById(oznaka) : null;
    const odjeljak = odrediste?.closest('.research-panel');

    if (odjeljak && !odjeljak.open) {
        odjeljak.open = true;
        odrediste.scrollIntoView();
    }
}

otvoriPovezaniOdjeljak();
window.addEventListener('hashchange', otvoriPovezaniOdjeljak);
