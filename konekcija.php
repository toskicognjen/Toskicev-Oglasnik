<?php
// =============================================
// KONEKCIJA NA BAZU PODATAKA
// Ovaj fajl se ukljucuje u svaku PHP stranicu
// =============================================

$host     = 'localhost';
$korisnik = 'root';
$lozinka  = '';
$baza     = 'auto_oglasnik';

$veza = mysqli_connect($host, $korisnik, $lozinka, $baza);

if (!$veza) {
    die('Greška pri konekciji sa bazom podataka: ' . mysqli_connect_error());
}

// Postavljamo UTF-8 kako bi se srpska slova ispravno prikazivala
mysqli_set_charset($veza, 'utf8mb4');
?>
