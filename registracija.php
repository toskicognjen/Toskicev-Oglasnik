<?php
// =============================================
// REGISTRACIJA KORISNIKA
// =============================================
session_start();

// Ako je vec prijavljen, salji ga na pocetnu
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'konekcija.php';

$greska = '';

// Obrada forme za registraciju
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $korisnicko_ime   = trim($_POST['username'] ?? '');
    $lozinka          = $_POST['password'] ?? '';
    $potvrda_lozinke  = $_POST['password_confirm'] ?? '';

    // Validacija
    if (empty($korisnicko_ime)) {
        $greska = 'Korisničko ime je obavezno.';
    } elseif (strlen($korisnicko_ime) < 3) {
        $greska = 'Korisničko ime mora imati najmanje 3 karaktera.';
    } elseif (strlen($korisnicko_ime) > 50) {
        $greska = 'Korisničko ime ne sme biti duže od 50 karaktera.';
    } elseif (empty($lozinka)) {
        $greska = 'Lozinka je obavezna.';
    } elseif (strlen($lozinka) < 6) {
        $greska = 'Lozinka mora imati najmanje 6 karaktera.';
    } elseif ($lozinka !== $potvrda_lozinke) {
        $greska = 'Lozinke se ne podudaraju.';
    } else {
        // Proveravamo da li korisnicko ime vec postoji
        $provera = "SELECT id FROM users WHERE username = ?";
        $stmt    = mysqli_prepare($veza, $provera);
        mysqli_stmt_bind_param($stmt, 's', $korisnicko_ime);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $greska = 'Ovo korisničko ime je zauzeto. Odaberite drugo.';
        } else {
            // Hesujemo lozinku i cuvamo korisnika
            $hesovana_lozinka = password_hash($lozinka, PASSWORD_DEFAULT);

            $insert = "INSERT INTO users (username, password) VALUES (?, ?)";
            $stmt2  = mysqli_prepare($veza, $insert);
            mysqli_stmt_bind_param($stmt2, 'ss', $korisnicko_ime, $hesovana_lozinka);

            if (mysqli_stmt_execute($stmt2)) {
                header('Location: prijava.php?registrovan=1');
                exit;
            } else {
                $greska = 'Došlo je do greške. Pokušajte ponovo.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registracija — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<div class="auth-strana">
    <div class="auth-kartica">

        <div class="auth-logo">🚗 Toskicev <span>Oglasnik</span></div>
        <p class="auth-podnaslov">Kreirajte novi nalog</p>

        <?php if ($greska): ?>
            <div class="poruka poruka-greska"><?= htmlspecialchars($greska) ?></div>
        <?php endif; ?>

        <form method="POST" action="registracija.php">
            <div class="forma-grupa">
                <label for="username">Korisničko ime</label>
                <input type="text"
                       id="username"
                       name="username"
                       placeholder="Minimum 3 karaktera"
                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                       required
                       autocomplete="username">
            </div>

            <div class="forma-grupa">
                <label for="password">Lozinka</label>
                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Minimum 6 karaktera"
                       required
                       autocomplete="new-password">
            </div>

            <div class="forma-grupa">
                <label for="password_confirm">Potvrda lozinke</label>
                <input type="password"
                       id="password_confirm"
                       name="password_confirm"
                       placeholder="Ponovite lozinku"
                       required
                       autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primarno btn-pun">
                Registruj se
            </button>
        </form>

        <div class="auth-link">
            Već imate nalog? <a href="prijava.php">Prijavite se ovde</a>
        </div>

    </div>
</div>

</body>
</html>
