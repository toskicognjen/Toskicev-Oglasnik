<?php
// =============================================
// BRISANJE OGLASA
// Samo vlasnik moze da brise, sa potvrdom u JS
// =============================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: profil.php');
    exit;
}

// Proveravamo da li oglas postoji i da li je korisnik vlasnik
$stmt = mysqli_prepare($veza, "SELECT id, user_id FROM cars WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$auto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$auto) {
    // Oglas ne postoji ili korisnik nije vlasnik
    header('Location: profil.php');
    exit;
}

// Brisemo slike sa servera pre brisanja iz baze
$slike_stmt = mysqli_prepare($veza, "SELECT image_path FROM car_images WHERE car_id = ?");
mysqli_stmt_bind_param($slike_stmt, 'i', $id);
mysqli_stmt_execute($slike_stmt);
$slike = mysqli_fetch_all(mysqli_stmt_get_result($slike_stmt), MYSQLI_ASSOC);

foreach ($slike as $slika) {
    if (file_exists($slika['image_path'])) {
        unlink($slika['image_path']);
    }
}

// Brisemo oglas (slike se brisu automatski zbog CASCADE u bazi)
$del_stmt = mysqli_prepare($veza, "DELETE FROM cars WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($del_stmt, 'ii', $id, $_SESSION['user_id']);
mysqli_stmt_execute($del_stmt);

// Vracamo na profil sa porukom
header('Location: profil.php?obrisan=1');
exit;
?>
