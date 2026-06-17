# Toskicev Oglasnik — Uputstvo za pokretanje

## Zahtevi
- XAMPP instaliran (Apache + MySQL)
- Web pregledač (Chrome, Firefox, Edge)

---

## KORAK 1 — Pokrenite XAMPP

1. Otvorite **XAMPP Control Panel**
2. Kliknite **Start** pored **Apache**
3. Kliknite **Start** pored **MySQL**
4. Oba servisa moraju biti zelena

---

## KORAK 2 — Importujte bazu podataka

1. Otvorite pregledač i idite na: `http://localhost/phpmyadmin`
2. Kliknite na **"Novo"** (leva strana)
3. U polje unesite ime baze: `auto_oglasnik`
4. Izaberite **Collation**: `utf8mb4_unicode_ci`
5. Kliknite **Kreiraj**
6. Selektujte bazu `auto_oglasnik` (kliknite na nju u levoj koloni)
7. Kliknite na karticu **"Uvezi"** (Import) u gornjem meniju
8. Kliknite **"Odaberite fajl"** i selektujte fajl `auto_oglasnik.sql` iz foldera projekta
9. Kliknite **"Uvezi"** / **"Go"**
10. Trebalo bi da vidite poruku o uspešnom uvozu

---

## KORAK 3 — Proverite lokaciju projekta

Folder projekta `auto-oglasnik` mora biti u:
```
C:\xampp\htdocs\
```

Dakle, putanja do projekta treba da bude:
```
C:\xampp\htdocs\auto-oglasnik\
```

---

## KORAK 4 — Otvorite aplikaciju

U pregledaču idite na:
```
http://localhost/auto-oglasnik/prijava.php
```

---

## KORAK 5 — Registrujte se i koristite aplikaciju

1. Kliknite **"Registrujte se ovde"**
2. Unesite korisničko ime i lozinku
3. Prijavite se
4. Počnite da koristite oglasnik!

---

## Struktura foldera

```
/auto-oglasnik
├── index.php           — Početna stranica
├── oglasi.php          — Svi oglasi (filteri, sortiranje, paginacija)
├── oglas.php           — Detalji jednog oglasa
├── dodaj-oglas.php     — Forma za dodavanje oglasa
├── izmeni-oglas.php    — Forma za izmenu oglasa
├── obrisi-oglas.php    — Akcija brisanja oglasa
├── prijava.php         — Stranica za prijavu
├── registracija.php    — Stranica za registraciju
├── odjava.php          — Odjava korisnika
├── profil.php          — Korisnički profil
├── konekcija.php       — Konekcija na MySQL bazu
├── nav.php             — Navigacija (include)
├── stil.css            — Svi stilovi
├── script.js           — JavaScript (dropdown, preview, brisanje)
├── auto_oglasnik.sql   — SQL šema baze podataka
└── /uploads
    ├── /profile        — Profilne slike korisnika
    └── /cars           — Slike automobila
```

---

## Česti problemi

### "Greška pri konekciji sa bazom podataka"
- Proverite da li je MySQL pokrenut u XAMPP Control Panel
- Proverite da li baza `auto_oglasnik` postoji u phpMyAdmin

### Slike se ne prikazuju
- Proverite da li folderi `uploads/profile` i `uploads/cars` postoje
- Proverite da li Apache ima pravo pisanja u te foldere

### Stranica se ne otvara
- Proverite da li je Apache pokrenut
- Proverite putanju: folder mora biti direktno u `htdocs`

---

## Napomena o konekciji

Fajl `konekcija.php` koristi podrazumevane XAMPP vrednosti:
- Host: `localhost`
- Korisnik: `root`
- Lozinka: *(prazno)*
- Baza: `auto_oglasnik`

Ako imate drugačije podešavanje, izmenite fajl `konekcija.php`.
