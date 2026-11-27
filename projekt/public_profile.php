<?php
require_once __DIR__ . '/db.php';

header('Cache-Control: no-store');
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$javniProfil = false;
$greska = '';
try {
    if ($id) {
        $upit = baza()->prepare(
            'SELECT k.korisnicko_ime,
                    CASE WHEN k.javno_ime = 1 THEN k.ime END AS ime,
                    CASE WHEN k.javno_prezime = 1 THEN k.prezime END AS prezime,
                    CASE WHEN k.javno_mjesto = 1 THEN m.naziv END AS mjesto,
                    CASE WHEN k.javni_opis = 1 THEN k.opis_profila END AS opis,
                    (k.javna_slika = 1 AND k.profilna_slika IS NOT NULL AND k.profilna_slika <> \'\') AS ima_sliku
             FROM korisnici k LEFT JOIN mjesta m ON m.id = k.mjesto_id
             WHERE k.id = ? AND k.aktivan = 1'
        );
        $upit->execute([$id]);
        $javniProfil = $upit->fetch(PDO::FETCH_ASSOC);
    }
    if (!$javniProfil) {
        http_response_code(404);
        $greska = 'Korisnički profil nije pronađen.';
    }
} catch (PDOException $e) {
    http_response_code(503);
    $greska = 'Korisnički profil trenutačno nije dostupan.';
}

require __DIR__ . '/header.php';
require __DIR__ . '/nav.php';
?>
<main id="glavni-sadrzaj" tabindex="-1" class="security-page">
    <section class="security-card">
        <div class="security-header">
            <h2><?= $javniProfil ? htmlspecialchars($javniProfil['korisnicko_ime']) : 'Javni profil' ?></h2>
        </div>
        <div class="security-content">
            <?php if ($greska): ?>
                <p role="alert"><?= htmlspecialchars($greska) ?></p>
            <?php else: ?>
                <?php if ($javniProfil['ima_sliku']): ?>
                    <img class="profile-avatar-img" src="profile_photo.php?id=<?= $id ?>" alt="Profilna fotografija">
                <?php endif; ?>
                <?php
                $podaci = array_filter([
                    'Ime' => $javniProfil['ime'],
                    'Prezime' => $javniProfil['prezime'],
                    'Mjesto stanovanja' => $javniProfil['mjesto'],
                    'Opis profila' => $javniProfil['opis'],
                ], static fn (?string $vrijednost): bool => $vrijednost !== null && trim($vrijednost) !== '');
                ?>
                <?php if ($podaci): ?>
                    <dl>
                        <?php foreach ($podaci as $oznaka => $vrijednost): ?>
                            <dt><strong><?= $oznaka ?></strong></dt>
                            <dd><?= nl2br(htmlspecialchars($vrijednost), false) ?></dd>
                        <?php endforeach; ?>
                    </dl>
                <?php elseif (!$javniProfil['ima_sliku']): ?>
                    <p>Korisnik nije dodao druge javne podatke.</p>
                <?php endif; ?>
            <?php endif; ?>
            <div class="profile-links">
                <?php if ($javniProfil && $id === (int) ($_SESSION['user_id'] ?? 0)): ?>
                    <a href="profile.php" class="security-back">&larr; Povratak na moj profil</a>
                <?php endif; ?>
                <a href="forum.php" class="security-back">Povratak na forum</a>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/footer.php'; ?>
