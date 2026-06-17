<?php
// =============================================
// ODJAVA KORISNIKA
// Unistava sesiju i vraca na prijavu
// =============================================
session_start();
session_unset();
session_destroy();
header('Location: prijava.php');
exit;
?>
