const sanducic = document.querySelector('#site-inbox');

if (sanducic) {
    const oznaka = sanducic.querySelector('.site-inbox-count');
    let provjeraUTijeku = false;

    async function osvjeziBrojPoruka() {
        if (document.hidden || provjeraUTijeku) return;
        provjeraUTijeku = true;
        try {
            const odgovor = await fetch('contact_admin.php?neprocitano=1', { cache: 'no-store' });
            if (!odgovor.ok) return;
            const { neprocitano } = await odgovor.json();
            if (!Number.isInteger(neprocitano) || neprocitano < 0) return;

            oznaka.textContent = neprocitano > 99 ? '99+' : String(neprocitano);
            oznaka.hidden = neprocitano === 0;
            sanducic.setAttribute('aria-label', `Kontaktne poruke, nepročitano: ${neprocitano}`);
        } catch (greska) {
            // Zadrži posljednji poznati broj dok se veza ne vrati.
        } finally {
            provjeraUTijeku = false;
        }
    }

    window.setInterval(osvjeziBrojPoruka, 30000);
    document.addEventListener('visibilitychange', osvjeziBrojPoruka);
}
