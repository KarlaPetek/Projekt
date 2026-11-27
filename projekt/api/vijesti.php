<?php
require_once dirname(__DIR__) . '/news_helpers.php';

function xmlPolja(XMLWriter $xml, array $podaci): void
{
    foreach ($podaci as $kljuc => $vrijednost) {
        $oznaka = is_int($kljuc) ? 'vijest' : $kljuc;
        if (is_array($vrijednost)) {
            $xml->startElement($oznaka);
            xmlPolja($xml, $vrijednost);
            $xml->endElement();
        } elseif ($vrijednost !== null) {
            $tekst = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $vrijednost);
            $xml->writeElement($oznaka, $tekst ?? '');
        }
    }
}

function apiOdgovor(int $status, array $podaci, string $format): never
{
    http_response_code($status);
    header('X-Content-Type-Options: nosniff');

    if ($format === 'xml') {
        header('Content-Type: application/xml; charset=UTF-8');
        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('odgovor');
        xmlPolja($xml, $podaci);
        $xml->endElement();
        $xml->endDocument();
        echo $xml->outputMemory();
    } else {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($podaci, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
    exit;
}

$format = array_key_exists('format', $_GET) ? $_GET['format'] : 'json';
if (!in_array($format, ['json', 'xml'], true)) {
    apiOdgovor(400, ['greska' => 'Format mora biti json ili xml.'], 'json');
}

$metoda = $_SERVER['REQUEST_METHOD'];
if (!in_array($metoda, ['GET', 'POST', 'PUT', 'DELETE'], true)) {
    header('Allow: GET, POST, PUT, DELETE');
    apiOdgovor(405, ['greska' => 'Metoda zahtjeva nije podržana.'], $format);
}

$pozitivanBroj = ['options' => ['min_range' => 1]];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $pozitivanBroj);
if ($metoda !== 'GET' || ($_GET['csrf'] ?? null) === '1') {
    if ($format !== 'json' || $id === false) {
        apiOdgovor(400, ['greska' => 'Za uređivanje koristi JSON i valjani id.'], 'json');
    }
    require __DIR__ . '/uredivanje-vijesti.php';
    apiUrediVijest($metoda, $id, $metoda === 'GET');
}
$stranica = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, $pozitivanBroj);
$kategorija = filter_input(INPUT_GET, 'kategorija', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$trazi = $_GET['q'] ?? '';
if ($id === false || $stranica === false || $kategorija === false || !is_string($trazi) || mb_strlen($trazi) > 200) {
    apiOdgovor(400, ['greska' => 'Parametri zahtjeva nisu valjani.'], $format);
}

try {
    $veza = baza();
    if ($id !== null) {
        $vijest = objavljenaVijest($veza, $id);
        if (!$vijest) {
            apiOdgovor(404, ['greska' => 'Vijest nije pronađena.'], $format);
        }
        $vijest['sadrzaj'] = sadrzajZaUredivanje($vijest['sadrzaj']);
        apiOdgovor(200, ['vijest' => $vijest], $format);
    }

    apiOdgovor(200, popisObjavljenihVijesti($veza, trim($trazi), $kategorija ?? 0, $stranica ?? 1), $format);
} catch (PDOException $e) {
    apiOdgovor(503, ['greska' => 'Vijesti trenutačno nisu dostupne.'], $format);
}
