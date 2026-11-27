const povratakNaVrh = document.querySelector('.back-to-top');
function osvjeziPovratakNaVrh() {
    povratakNaVrh.hidden = window.scrollY < window.innerHeight * 0.75;
}
window.addEventListener('scroll', osvjeziPovratakNaVrh, { passive: true });
window.addEventListener('resize', osvjeziPovratakNaVrh);
osvjeziPovratakNaVrh();
