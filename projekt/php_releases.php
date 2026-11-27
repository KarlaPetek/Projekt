<?php

function procitajPhpIzdanja(string $json): array
{
    $podaci = json_decode($json);
    if (!is_array($podaci)) {
        return [];
    }

    $izdanja = [];
    foreach ($podaci as $izdanje) {
        $oznaka = $izdanje->tag_name ?? '';
        $datum = $izdanje->published_at ?? '';
        if (($izdanje->draft ?? true) || ($izdanje->prerelease ?? true) ||
            !is_string($oznaka) || !preg_match('/\Aphp-(\d+\.\d+\.\d+)\z/', $oznaka, $verzija) ||
            !is_string($datum) || !preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/', $datum)) {
            continue;
        }

        $izdanja[] = [
            'verzija' => $verzija[1],
            'datum' => substr($datum, 0, 10),
            'url' => 'https://github.com/php/php-src/releases/tag/' . rawurlencode($oznaka),
        ];
        if (count($izdanja) === 3) {
            break;
        }
    }

    return $izdanja;
}

function dohvatiPhpIzdanja(): array
{
    $predmemorija = sys_get_temp_dir() . '/php-kroz-vrijeme-' . hash('sha256', __DIR__) . '.json';
    $kopija = @file_get_contents($predmemorija);
    $staraIzdanja = is_string($kopija) ? procitajPhpIzdanja($kopija) : [];
    $vrijemeKopije = @filemtime($predmemorija);
    if ($staraIzdanja && $vrijemeKopije !== false && time() - $vrijemeKopije < 3600) {
        return [$staraIzdanja, false];
    }

    if (function_exists('curl_init')) {
        $zahtjev = curl_init('https://api.github.com/repos/php/php-src/releases?per_page=15');
        curl_setopt_array($zahtjev, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERAGENT => 'PHP-kroz-vrijeme',
            CURLOPT_HTTPHEADER => ['Accept: application/vnd.github+json'],
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT => 4,
        ]);
        $odgovor = curl_exec($zahtjev);
        if (is_string($odgovor) && curl_getinfo($zahtjev, CURLINFO_HTTP_CODE) === 200) {
            $izdanja = procitajPhpIzdanja($odgovor);
            if ($izdanja) {
                @file_put_contents($predmemorija, $odgovor, LOCK_EX);
                return [$izdanja, false];
            }
        }
    }

    return [$staraIzdanja, (bool) $staraIzdanja];
}
