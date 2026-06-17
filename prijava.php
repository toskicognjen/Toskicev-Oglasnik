<?php
// =============================================
// PRIJAVA KORISNIKA
// =============================================
session_start();

// Ako je vec prijavljen, salji ga na pocetnu
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'konekcija.php';

$greska = '';
$uspeh  = '';

// Poruka nakon uspesne registracije
if (isset($_GET['registrovan'])) {
    $uspeh = 'Nalog je uspešno kreiran! Možete se prijaviti.';
}

// Obrada forme za prijavu
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnicko_ime = trim($_POST['username'] ?? '');
    $lozinka        = $_POST['password'] ?? '';

    if (empty($korisnicko_ime) || empty($lozinka)) {
        $greska = 'Unesite korisničko ime i lozinku.';
    } else {
        // Trazimo korisnika u bazi
        $upit = "SELECT id, username, password FROM users WHERE username = ?";
        $stmt = mysqli_prepare($veza, $upit);
        mysqli_stmt_bind_param($stmt, 's', $korisnicko_ime);
        mysqli_stmt_execute($stmt);
        $rezultat = mysqli_stmt_get_result($stmt);
        $korisnik = mysqli_fetch_assoc($rezultat);

        // Proveravamo lozinku
        if ($korisnik && password_verify($lozinka, $korisnik['password'])) {
            $_SESSION['user_id']  = $korisnik['id'];
            $_SESSION['username'] = $korisnik['username'];
            header('Location: index.php');
            exit;
        } else {
            $greska = 'Pogrešno korisničko ime ili lozinka.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prijava — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<div class="auth-strana">
    <div class="auth-kartica">

        <div class="auth-logo">🚗 Toskicev <span>Oglasnik</span></div>
        <p class="auth-podnaslov">Prijavite se na svoj nalog</p>

        <?php if ($greska): ?>
            <div class="poruka poruka-greska"><?= htmlspecialchars($greska) ?></div>
        <?php endif; ?>

        <?php if ($uspeh): ?>
            <div class="poruka poruka-uspeh"><?= htmlspecialchars($uspeh) ?></div>
        <?php endif; ?>

        <form method="POST" action="prijava.php">
            <div class="forma-grupa">
                <label for="username">Korisničko ime</label>
                <input type="text"
                       id="username"
                       name="username"
                       placeholder="Unesite korisničko ime"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required
                       autocomplete="username">
            </div>

            <div class="forma-grupa">
                <label for="password">Lozinka</label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Unesite lozinku"
                       required
                       autocomplete="current-password">
            </div>

            <button type="submit" class="btn btn-primarno btn-pun">
                Prijavi se
            </button>
        </form>

        <div class="auth-link">
            Nemate nalog? <a href="registracija.php">Registrujte se ovde</a>
        </div>

    </div>
</div>

</body>
</html>
