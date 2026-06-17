<?php
// =============================================
// PROFIL KORISNIKA
// =============================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

$user_id = $_SESSION['user_id'];
$greska  = '';
$uspeh   = '';

// Poruka nakon brisanja oglasa
if (isset($_GET['obrisan'])) {
    $uspeh = 'Oglas je uspešno obrisan.';
}

// Dohvatamo podatke o korisniku
$stmt = mysqli_prepare($veza, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$korisnik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// ===== OBRADA FORME ZA AZURIRANJE PROFILA =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $pol = trim($_POST['gender'] ?? '');
    $dozvoljeni_polovi = ['Muško', 'Žensko', 'Ostalo', ''];

    if (!in_array($pol, $dozvoljeni_polovi)) {
        $greska = 'Odaberite ispravan pol.';
    } else {

        $nova_slika = $korisnik['profile_picture'];

        // Otpremanje profilne slike
        if (!empty($_FILES['profile_picture']['name'])) {
            $dozvoljene_ext = ['jpg','jpeg','png','webp','jfif'];
            $ekstenzija     = strtolower(pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION));

            if (!in_array($ekstenzija, $dozvoljene_ext)) {
                $greska = 'Neispravni format slike. Dozvoljeni: JPG, JPEG, PNG, WebP, JFIF.';
            } elseif ($_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
                $greska = 'Greška pri otpremanju slike.';
            } else {
                // Brisemo staru sliku ako postoji
                if ($korisnik['profile_picture'] && file_exists($korisnik['profile_picture'])) {
                    unlink($korisnik['profile_picture']);
                }
                $novo_ime  = 'profil_' . $user_id . '_' . uniqid() . '.' . $ekstenzija;
                $putanja   = 'uploads/profile/' . $novo_ime;
                if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $putanja)) {
                    $nova_slika = $putanja;
                } else {
                    $greska = 'Greška pri čuvanju slike.';
                }
            }
        }

        if (empty($greska)) {
            $pol_null = $pol !== '' ? $pol : null;
            $upd = mysqli_prepare($veza, "UPDATE users SET gender=?, profile_picture=? WHERE id=?");
            mysqli_stmt_bind_param($upd, 'ssi', $pol_null, $nova_slika, $user_id);

            if (mysqli_stmt_execute($upd)) {
                $uspeh = 'Profil je uspešno ažuriran!';
                // Osvezavamo podatke
                $stmt2 = mysqli_prepare($veza, "SELECT * FROM users WHERE id=?");
                mysqli_stmt_bind_param($stmt2, 'i', $user_id);
                mysqli_stmt_execute($stmt2);
                $korisnik = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
            } else {
                $greska = 'Greška pri čuvanju profila.';
            }
        }
    }
}

// Dohvatamo oglase korisnika
$oglasi_stmt = mysqli_prepare($veza, "
    SELECT c.id, c.brand, c.model, c.production_year, c.price, c.fuel_type,
           c.mileage, c.damaged, c.created_at,
           (SELECT ci.image_path FROM car_images ci WHERE ci.car_id = c.id LIMIT 1) AS prva_slika
    FROM cars c
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
mysqli_stmt_bind_param($oglasi_stmt, 'i', $user_id);
mysqli_stmt_execute($oglasi_stmt);
$moji_oglasi = mysqli_fetch_all(mysqli_stmt_get_result($oglasi_stmt), MYSQLI_ASSOC);

// Inicijali korisnika
$inicijali = mb_strtoupper(mb_substr($korisnik['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Moj profil — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="profil-grid">

    <!-- ===== LEVA KOLONA: Kartica profila ===== -->
    <div>
        <div class="profil-kartica">

            <!-- Avatar / Inicijali -->
            <?php if ($korisnik['profile_picture'] && file_exists($korisnik['profile_picture'])): ?>
                <img src="<?= htmlspecialchars($korisnik['profile_picture']) ?>"
                     class="profil-avatar" alt="Profilna slika">
            <?php else: ?>
                <div class="profil-inicijali"><?= $inicijali ?></div>
            <?php endif; ?>

            <div class="profil-korisnicko-ime"><?= htmlspecialchars($korisnik['username']) ?></div>
            <div class="profil-pol">
                <?= $korisnik['gender'] ? htmlspecialchars($korisnik['gender']) : 'Pol nije podešen' ?>
            </div>
            <div class="profil-datum">
                Član od: <?= date('d.m.Y.', strtotime($korisnik['created_at'])) ?>
            </div>

            <div class="separator"></div>

            <!-- Forma za azuriranje profila -->
            <?php if ($greska): ?>
                <div class="poruka poruka-greska" style="text-align:left;"><?= htmlspecialchars($greska) ?></div>
            <?php endif; ?>
            <?php if ($uspeh): ?>
                <div class="poruka poruka-uspeh" style="text-align:left;"><?= htmlspecialchars($uspeh) ?></div>
            <?php endif; ?>

            <form method="POST" action="profil.php" enctype="multipart/form-data">

                <div class="forma-grupa" style="text-align:left;">
                    <label>Pol</label>
                    <select name="gender">
                        <option value="">Nije odabrano</option>
                        <?php foreach (['Muško','Žensko','Ostalo'] as $p): ?>
                            <option value="<?= $p ?>"
                                <?= $korisnik['gender'] === $p ? 'selected' : '' ?>>
                                <?= $p ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="forma-grupa" style="text-align:left;">
                    <label>Profilna slika</label>
                    <input type="file" name="profile_picture"
                           accept=".jpg,.jpeg,.png,.webp,.jfif"
                           style="padding:8px; font-size:0.85rem;">
                </div>

                <button type="submit" class="btn btn-primarno btn-pun">
                    💾 Sačuvaj profil
                </button>
            </form>

        </div>
    </div>

    <!-- ===== DESNA KOLONA: Moji oglasi ===== -->
    <div>
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 class="sekcija-naslov" style="margin:0;">
                Moji oglasi
                <span style="font-size:1rem; font-weight:400; color:var(--tekst-sekundarni);">
                    (<?= count($moji_oglasi) ?>)
                </span>
            </h2>
            <a href="dodaj-oglas.php" class="btn btn-primarno btn-mali">+ Dodaj novi oglas</a>
        </div>

        <?php if (empty($moji_oglasi)): ?>
            <div class="nema-oglasa">
                <div class="ikona">📝</div>
                <h3>Nemate aktivnih oglasa</h3>
                <p>Dodajte svoj prvi oglas i pronađite kupca!</p>
                <a href="dodaj-oglas.php" class="btn btn-primarno mt-20">+ Dodaj oglas</a>
            </div>
        <?php else: ?>
            <div class="mreza-oglasa">
                <?php foreach ($moji_oglasi as $auto): ?>
                    <div class="kartica-auto">
                        <?php if ($auto['prva_slika']): ?>
                            <img src="<?= htmlspecialchars($auto['prva_slika']) ?>"
                                 alt="<?= htmlspecialchars($auto['brand'] . ' ' . $auto['model']) ?>"
                                 class="kartica-slika">
                        <?php else: ?>
                            <div class="kartica-slika-placeholder">🚗</div>
                        <?php endif; ?>

                        <div class="kartica-sadrzaj">
                            <div class="kartica-naziv">
                                <?= htmlspecialchars($auto['brand'] . ' ' . $auto['model']) ?>
                            </div>
                            <div class="kartica-cena">
                                <?= number_format($auto['price'], 0, ',', '.') ?> €
                            </div>
                            <div class="kartica-detalji">
                                <span class="kartica-tag">📅 <?= $auto['production_year'] ?></span>
                                <span class="kartica-tag">⛽ <?= htmlspecialchars($auto['fuel_type']) ?></span>
                                <span class="kartica-tag">🛣️ <?= number_format($auto['mileage'], 0, ',', '.') ?> km</span>
                            </div>
                            <p style="font-size:0.78rem; color:var(--tekst-sekundarni); margin-bottom:10px;">
                                Objavljeno: <?= date('d.m.Y.', strtotime($auto['created_at'])) ?>
                            </p>
                            <!-- Dugmad za upravljanje -->
                            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                <a href="oglas.php?id=<?= $auto['id'] ?>"
                                   class="btn btn-sekundarno btn-mali" style="flex:1;">
                                    👁 Pogledaj
                                </a>
                                <a href="izmeni-oglas.php?id=<?= $auto['id'] ?>"
                                   class="btn btn-sekundarno btn-mali" style="flex:1;">
                                    ✏️ Izmeni
                                </a>
                                <a href="obrisi-oglas.php?id=<?= $auto['id'] ?>"
                                   class="btn btn-opasnost btn-mali" style="flex:1;"
                                   onclick="return potvrdiBrisanje()">
                                    🗑️ Obriši
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<footer>
    <div class="footer-dno" style="max-width:1200px;margin:0 auto;text-align:center;padding:20px;">
        <p style="color:rgba(255,255,255,0.6); font-size:0.85rem;">
            &copy; <?= date('Y') ?> Toskicev Oglasnik. Školski projekat.
        </p>
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>
