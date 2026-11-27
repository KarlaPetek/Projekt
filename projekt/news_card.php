<?php
$imaSlikuVijesti = slikaVijesti($vijest['naslovna_slika']);
$danObjave = substr($vijest['objavljeno_at'], 0, 10);
?>
<article class="news-card news-list-card">
    <img class="news-card-image<?= $imaSlikuVijesti ? '' : ' news-card-image-default' ?>"
         src="<?= $imaSlikuVijesti ? tekstVijesti($vijest['naslovna_slika']) : 'images/php-hero.jpg' ?>"
         alt="<?= $imaSlikuVijesti ? tekstVijesti($vijest['naslovna_slika_alt']) : '' ?>"
         width="640" height="360" loading="lazy" decoding="async">
    <div class="news-card-content">
        <p class="news-card-category"><?= tekstVijesti($vijest['kategorija']) ?></p>
        <h3><a href="article.php?id=<?= (int) $vijest['id'] ?>"><?= tekstVijesti($vijest['naslov']) ?></a></h3>
        <p class="news-card-summary"><?= tekstVijesti($vijest['sazetak']) ?></p>
        <p class="news-meta news-card-byline">
            <span><?= tekstVijesti($vijest['autor']) ?></span>
            <time datetime="<?= $danObjave ?>"><?= date('d.m.Y.', strtotime($danObjave)) ?></time>
        </p>
    </div>
</article>
