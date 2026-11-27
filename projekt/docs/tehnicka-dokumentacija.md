# Tehnička dokumentacija portala PHP kroz vrijeme

Portal je praktični dio diplomskog rada o percepciji zastarjelosti PHP-a. Objavljuje vijesti, prikazuje povijest jezika i istraživačke izvore te omogućuje raspravu na forumu.

## Arhitektura i pokretanje

PHP generira stranice na Apacheu. MariaDB pohranjuje podatke, a `db.php` otvara PDO vezu. Zajednički predlošci su `header.php`, `nav.php` i `footer.php`. JavaScript se koristi za filtriranje vijesti kroz REST API, uređivač sadržaja, pretragu mjesta i kviz.

Lokalna instalacija provjerena je s XAMPP-om, PHP-om 8.0.30 i MariaDB-om 10.4.32. Aplikacija koristi proširenja `pdo_mysql`, `mbstring`, `fileinfo`, `xmlwriter` i `curl`.

1. Kopiraj projekt u `C:\xampp\htdocs\projekt` i pokreni Apache i MySQL u XAMPP-u.
2. Za čistu instalaciju stvori praznu bazu `baza_projekt` s kodiranjem `utf8mb4` i uvezi [database/schema.sql](../database/schema.sql). Shema sadrži strukturu i tri početne uloge. Postojeći sadržaj, pitanja kviza i katalog mjesta uvoze se zasebno ako su potrebni.
3. `db.php` koristi lokalnu adresu `127.0.0.1`. Varijable okruženja `PROJEKT_DB_USER` i `PROJEKT_DB_PASSWORD` mogu postaviti zasebne pristupne podatke. Zadane vrijednosti su `root` i prazna lozinka za lokalni XAMPP.
4. Otvori `http://localhost/projekt/`. Za prvi administratorski račun registriraj probnog korisnika pa mu u lokalnoj bazi dodijeli postojeću ulogu `administrator`.
5. Apache mora moći pisati u mape za prenesene slike. Zaštićene mape `database`, `docs` i `images/profiles` koriste `.htaccess` zabranu izravnog HTTP pristupa.

## Moduli

| Modul | Ulazne stranice | Što omogućuje |
| --- | --- | --- |
| Račun i profil | `register.php`, `login.php`, `profile.php`, `privacy.php`, `change_password.php` | Registracija, prijava, promjena vlastite lozinke, uređivanje profila i postavki privatnosti. |
| Javni profil | `public_profile.php`, `profile_photo.php` | Prikaz javnih polja aktivnog računa i provjera dopuštenja za prikaz fotografije. |
| Vijesti | `news.php`, `article.php`, `news_admin.php` | Pretraga, filtriranje, paginacija, skice, objava, oblikovanje teksta i naslovne slike. |
| Istraživanje i kviz | `research.php`, `research_admin.php`, `quiz_admin.php` | Vremenska crta, pregled tvrdnji, izvori i grafikoni, GitHub izdanja te kviz s trenutačnim odgovorom. |
| Forum | `forum.php`, `forum_admin.php` | Teme, odgovori, gostujući komentari uz odobrenje, vlastite izmjene i moderiranje. Vijest može imati povezanu raspravu. |
| Kontakt | `contact.php`, `contact_admin.php` | Kontaktni obrazac i administratorski pregled poruka pohranjenih u bazi. |
| Administracija računa | `admin.php`, `users_admin.php` | Podaci i uloge korisnika, deaktivacija, brisanje i administratorsko postavljanje nove lozinke. |

## Uloge i privatnost

| Pristup | Ovlasti |
| --- | --- |
| Gost | Čita javni sadržaj, šalje kontaktnu poruku i može odgovoriti na odobrenu, otvorenu temu na forumu. Gostujući odgovor prolazi moderiranje. |
| Korisnik | Uređuje vlastiti profil i privatnost, otvara teme, odgovara i uređuje vlastite objave u otvorenim temama. Izmjene se ponovno odobravaju. |
| Urednik | Dodaje, uređuje i objavljuje vlastite vijesti te dodaje kategorije. Upravlja kvizom i moderira forum. |
| Administrator | Ima moderatorske ovlasti te upravlja korisnicima, istraživačkim izvorima i kontaktnim porukama. Može brisati vijesti te preimenovati i brisati kategorije prema ograničenjima baze. |

Zaštićene radnje provjeravaju ulogu aktivnog računa na poslužitelju. Obrasci za promjene podataka koriste CSRF token, a upiti s korisničkim unosom koriste PDO pripremljene izraze. Lozinke se spremaju kao sažeci. Administratorska promjena lozinke opoziva postojeće sesije pri njihovom sljedećem zahtjevu.

Korisničko ime je javno, a e-mail adresa računa je privatna. Ime, prezime, mjesto, opis i fotografija ovise o postavkama privatnosti. Kontaktni obrazac sprema adresu za odgovor u administratorski sandučić. Samostalna obnova lozinke e-poštom je uklonjena. Korisnik može promijeniti vlastitu lozinku potvrdom trenutačne lozinke ili zatražiti da mu administrator postavi novu.

## REST API za vijesti

Putanja je `/projekt/api/vijesti.php`. Javni dohvat prikazuje objavljene vijesti čiji je datum objave nastupio. JSON je zadani format, a `format=xml` dostupan je za javni dohvat.

| Metoda | Primjer | Rezultat |
| --- | --- | --- |
| GET | `api/vijesti.php?q=PHP&kategorija=1&page=1` | Pretraga naslova, sažetka i sadržaja. Popis uključuje autora, šest vijesti po stranici i podatke o straničenju. |
| GET | `api/vijesti.php?id=12&format=xml` | Jedna objavljena vijest u XML-u ili `404`. |
| GET | `api/vijesti.php?csrf=1` | CSRF token prijavljenog urednika ili administratora. |
| POST | `api/vijesti.php` | Stvara skicu ili objavljenu vijest. Vraća `201` i identifikator. |
| PUT | `api/vijesti.php?id=12` | Urednik uređuje vlastitu vijest, a administrator bilo koju. Vraća `200`. |
| DELETE | `api/vijesti.php?id=12` | Briše vijest dostupnu za brisanje. Administrator dobiva `204` nakon uspjeha. |

Za upis treba poslati kolačić prijavljene sesije i zaglavlje `X-CSRF-Token`. `POST` i `PUT` prihvaćaju `Content-Type: application/json` te polja `naslov`, `sazetak`, `sadrzaj`, `kategorija_id` i `status`. U objavi su sažetak i sadržaj obavezni. API na poslužitelju provjerava podatke PHP pravilima, a [JSON Schema](../api/vijest.schema.json) opisuje strukturu zahtjeva. Prijenos naslovne slike dostupan je kroz CMS obrazac.

Primjer tijela zahtjeva za skicu

```json
{
  "naslov": "Nova vijest o PHP-u",
  "sazetak": "",
  "sadrzaj": "",
  "kategorija_id": 1,
  "status": "skica"
}
```

`400` prati neispravan zahtjev, `401` izostanak prijave, `403` nedostatnu ovlast ili nevaljani token za upis, `404` nepostojeću ili nedostupnu vijest, `409` sukob s povezanim zapisima, a `422` sadržaj koji nije prošao validaciju.

## Vanjski API i istraživački prikazi

`php_releases.php` poziva javni GitHub REST API za repozitorij `php/php-src` i iz rezultata prikazuje do tri stabilna izdanja. Odgovor se lokalno predmemorira do sat vremena. Ako GitHub nije dostupan, stranica može prikazati zadnji uspješno spremljeni odgovor.

Grafikoni izvora po godini i stavu prate iste filtre kao popis. Brojevi opisuju uneseni skup izvora. Izvori bez klasifikacije imaju zasebnu oznaku.

## Baza podataka i provjere

[ER dijagram](er-dijagram.md) prikazuje entitete i veze, a [SQL shema](../database/schema.sql) sadrži stupce, ključeve i ograničenja. Uvoz sheme provjeren je u praznoj probnoj bazi s 11 tablica i tri početne uloge.

Na localhostu su provjereni javni ulazi, JSON i XML dohvat, preusmjeravanje gostiju sa zaštićenih stranica i sintaksa PHP i JavaScript datoteka. Fokusirane provjere s probnim podacima obuhvatile su i unos, izmjenu i brisanje skice kroz API, ovlasti urednika, moderiranje foruma, vidljivost profila, zbrojeve grafikona i kontaktni obrazac.
