# ER dijagram baze PHP kroz vrijeme

Model prikazuje svih 11 tablica baze `baza_projekt`. U dijagramu su izdvojeni ključevi i atributi važni za razumijevanje modela. Potpuni stupci, tipovi, indeksi i ograničenja nalaze se u [SQL shemi](../database/schema.sql).

```mermaid
erDiagram
    ULOGE ||..o{ KORISNICI : "uloga racuna"
    MJESTA o|..o{ KORISNICI : "mjesto stanovanja"
    KORISNICI ||..o{ VIJESTI : "autor vijesti"
    KATEGORIJE ||..o{ VIJESTI : "kategorija vijesti"
    KORISNICI ||..o{ FORUM_TEME : "autor teme"
    VIJESTI o|..o{ FORUM_TEME : "povezana vijest"
    FORUM_TEME ||..o{ FORUM_KOMENTARI : "objave teme"
    KORISNICI o|..o{ FORUM_KOMENTARI : "autor objave"
    ULOGE o|..o{ FORUM_KOMENTARI : "uloga pri objavi"
    FORUM_TEME o|..o{ FORUM_MODERACIJA : "odluka o temi"
    FORUM_KOMENTARI o|..o{ FORUM_MODERACIJA : "odluka o objavi"
    KORISNICI ||..o{ FORUM_MODERACIJA : "donositelj odluke"

    ULOGE {
        int id PK
        varchar naziv UK
    }
    MJESTA {
        int id PK
        varchar naziv
        char postanski_broj
        varchar zupanija
    }
    KORISNICI {
        int id PK
        varchar korisnicko_ime UK
        varchar email UK
        varchar lozinka_hash
        int uloga_id FK
        int mjesto_id FK
        boolean aktivan
        int verzija_sesije
    }
    KATEGORIJE {
        int id PK
        varchar naziv UK
    }
    VIJESTI {
        int id PK
        int autor_id FK
        int kategorija_id FK
        varchar naslov
        enum status
        datetime objavljeno_at
    }
    FORUM_TEME {
        int id PK
        int autor_id FK
        int vijest_id FK
        varchar naslov
        enum status
        boolean zakljucana
    }
    FORUM_KOMENTARI {
        int id PK
        int tema_id FK
        int autor_id FK
        int uloga_pri_objavi_id FK
        varchar ime_gosta
        text tekst
        enum status
    }
    FORUM_MODERACIJA {
        int id PK
        int tema_id FK
        int komentar_id FK
        int moderirao_korisnik_id FK
        enum promjena
        varchar prethodna_vrijednost
        varchar nova_vrijednost
    }
    ISTRAZIVACKI_IZVORI {
        int id PK
        varchar naslov
        varchar url
        smallint godina_objave
        enum stav
        text glavni_argument
    }
    KVIZ_PITANJA {
        int id PK
        varchar pitanje
        varchar odgovor_1
        varchar odgovor_2
        varchar odgovor_3
        tinyint tocni
        text objasnjenje
    }
    KONTAKT_PORUKE {
        int id PK
        varchar ime
        varchar email
        varchar predmet
        text tekst
        datetime procitano_at
    }
```

`PK` označava primarni ključ, `FK` strani ključ, a `UK` jedinstveni ključ. `o|` označava nula ili jednu vezu, `||` obaveznu jednu vezu, a `o{` nula ili više veza.

- Račun ima jednu ulogu i najviše jedno mjesto stanovanja. Brisanjem mjesta veza na računu postaje prazna.
- Vijest ima jednog autora i jednu kategoriju. Veza teme s viješću je opcionalna. Pri pokretanju rasprave uz vijest aplikacija dopušta samo jednu aktivnu raspravu koja čeka odobrenje ili je već odobrena.
- Objava pripada jednoj temi. Prijavljena objava ima korisnika i njegovu ulogu pri objavi, a gostujuća objava ima ime gosta.
- Odluka o moderiranju odnosi se na točno jednu temu ili jednu objavu. Evidentira izvršitelja, prethodnu i novu vrijednost te razlog kad je potreban.
- Istraživački izvori, pitanja kviza i kontaktne poruke imaju vlastite tablice bez stranih ključeva.
