<?php

const KATEGORIJA_DIPLOMSKOG_RADA = 'Iz diplomskog rada';

// Radni presjek iz priložene analize v9, odjeljci 5.1–5.5.
const DIPLOMSKI_RASPODJELE = [
    'Stav autora' => [
        'Pozitivan' => 24,
        'Negativan' => 4,
        'Neutralan ili mješovit' => 2,
    ],
    'Tekstovi po razdoblju rada' => [
        '2010.–2014.' => 7,
        '2015.–2019.' => 7,
        '2020.–2023.' => 8,
        '2024.–2026.' => 8,
    ],
    'Teme u člancima' => [
        'Ekosustav' => 29,
        'Reputacija' => 23,
        'Tržišna primjena' => 22,
        'Modernizacija' => 21,
        'Konkurentske tehnologije' => 17,
        'Dizajn jezika' => 16,
        'Performanse' => 11,
        'Sigurnost' => 6,
        'Umjetna inteligencija' => 2,
    ],
    'Spominjanja drugih tehnologija' => [
        'JavaScript/Node.js' => 17,
        'Python/Django/Flask' => 14,
        'Java' => 8,
        'Ruby/Rails' => 6,
        'Go' => 5,
        'Rust' => 5,
        'C#/ASP.NET' => 3,
        'Perl' => 2,
        'Hack/HHVM' => 2,
    ],
];
