<?php

const STAVOVI_IZVORA = [
    'pozitivan' => 'Pozitivan',
    'neutralan' => 'Neutralan',
    'negativan' => 'Negativan',
    'mjesovit' => 'Mješovit',
];

function valjanaPoveznicaIzvora(string $url): bool
{
    return strlen($url) <= 2048 && filter_var($url, FILTER_VALIDATE_URL) !== false
        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
}
