# CineBase &mdash; LV4 (PHP + MySQL)

Web aplikacija razvijena u sklopu kolegija **Web programiranje** (LV4).
Nadogradnja prethodnih vježbi (LV1-LV3) na server-side stack: **PHP 8 + MySQL**.

## Pokretanje (XAMPP)

1. Instaliraj **XAMPP** (Apache + MySQL + PHP 8+).
2. Klon ovog repozitorija premjesti u `htdocs/cinebase/`.
3. Pokreni **Apache** i **MySQL** iz XAMPP Control Panela.
4. Otvori `http://localhost/phpmyadmin/`.
5. Klikni **Import** &rarr; odaberi `sql/cinebase.sql` &rarr; **Go**.
   Time se kreira baza `cinebase` sa svim tablicama i pocetnim podacima.
6. Otvori **jednom** `http://localhost/cinebase/install.php` &mdash; skripta ce
   kreirati demo korisnike (`admin` / `demo`) s pravilno hashiranim lozinkama.
7. Otvori `http://localhost/cinebase/` u pregledniku.

### Demo korisnici

| Korisnicko ime | Lozinka  | Uloga       |
|----------------|----------|-------------|
| `admin`        | `admin123` | administrator |
| `demo`         | `demo123`  | korisnik    |

## Implementirane funkcionalnosti

### Zadatak 1 (a) &mdash; Filmovi
- Registracija i prijava korisnika (uloge: `korisnik`, `admin`).
- Lozinke hashirane funkcijom `password_hash()`.
- CRUD nad tablicom `filmovi` (admin); server-side validacija raspona godine, trajanja, ocjene.
- Filtriranje (`zanr`, `godina od/do`, `zemlja`, `min. ocjena`, full-text na naslov/reziser) preko SQL `WHERE` s prepared statements.
- Sortiranje po vise polja (whitelist u kodu).
- Osobna videoteka (`zeljeni_filmovi`) sa SQL `UNIQUE` constraint-om.
- **Upozorenje na nisku prosjecnu ocjenu** (&lt; 5.0) prilikom dodavanja u videoteku.
- CSV uvoz filmova kroz admin dashboard.

### Zadatak 2 &mdash; Ocjenjivanje fotografija
- Galerija slika &mdash; automatska sinkronizacija iz `/public/images/` u tablicu `slike`.
- Upload novih slika (admin), validacija JPEG/PNG + max 5 MB.
- Ocjenjivanje 1-5 zvjezdica (CSS-only, bez JS-a).
- Tablica `ocjene` s `UNIQUE(id_korisnik, id_slika)` &mdash; `INSERT ... ON DUPLICATE KEY UPDATE` (ocjena se *azurira* pri ponovnom ocjenjivanju).
- Prosjecna ocjena (`AVG`) ispod svake slike, IMDb stil.
- Opcionalni komentar uz svaku ocjenu.
- CSV izvoz mojih ocjena (`moje_ocjene.csv`).

### Sigurnost
- **PDO + prepared statements** za sve SQL upite (zastita od SQL injectiona).
- **CSRF token** u svim POST formama (`csrf_token()` / `csrf_check()`).
- **`htmlspecialchars`** wrapper `e()` za svaki ispis u HTML.
- Regeneracija sesije pri prijavi (`session_regenerate_id`).
- Validacija MIME-tipa uploadanih datoteka preko `finfo`.

## Struktura projekta

```
.
├── includes/
│   ├── db.php          # PDO konekcija
│   ├── auth.php        # login/register/logout, role-check helperi
│   ├── functions.php   # dohvat filmova/slika/ocjena, validacija, CSRF
│   ├── header.php      # zajednicki HTML header + nav
│   └── footer.php
├── sql/cinebase.sql    # shema + pocetni podaci (za phpMyAdmin import)
├── public/
│   ├── images/         # slike za galeriju (auto-sync s tablicom slike)
│   ├── style/          # CSS (style.css naslijeden iz LV1, style_lv4.css novi)
│   ├── grafikon.html   # naslijeden iz LV2 (vizualizacija)
│   ├── index.html      # naslijeden, redirecta na index.php
│   └── movies.csv      # demo CSV za uvoz
├── index.php           # pocetna
├── films.php           # popis filmova + filteri (SQL)
├── film.php            # detalj filma + upozorenje na nisku ocjenu
├── film_form.php       # admin: dodaj/uredi
├── film_delete.php     # admin: obrisi
├── moja_videoteka.php  # videoteka prijavljenog korisnika
├── gallery.php         # Zadatak 2: galerija + ocjenjivanje
├── ocjeni.php          # POST handler za ocjenjivanje
├── myratings.php       # moje ocjene
├── izvoz_ocjena.php    # CSV export
├── dashboard.php       # admin sucelje (upload, CSV import, brisanje)
├── login.php / logout.php / register.php
└── README_LV4.md
```

## Napomene

- **Ne brisi** stari `server.js` &mdash; ostavljen je radi LV3 kompatibilnosti. Za LV4 koristi se iskljucivo Apache + PHP iz XAMPP-a.
- Ako u `phpMyAdmin`-u promijenis sifru za `root` korisnika, postavi je u `includes/db.php` (varijabla `$db_pass`).
- Hosting (Railway): postavi env varijable `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` &mdash; one imaju prioritet nad lokalnim postavkama.
