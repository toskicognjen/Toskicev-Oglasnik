<?php
// =============================================
// DETALJI OGLASA
// =============================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    header('Location: oglasi.php');
    exit;
}

// Dohvatamo oglas i podatke o prodavcu
$upit = "
    SELECT c.*, u.username, u.profile_picture, u.created_at AS korisnik_datum
    FROM cars c
    JOIN users u ON c.user_id = u.id
    WHERE c.id = ?
";
$stmt = mysqli_prepare($veza, $upit);
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$auto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$auto) {
    header('Location: oglasi.php');
    exit;
}

// Dohvatamo sve slike oglasa
$slike_upit = mysqli_prepare($veza, "SELECT image_path FROM car_images WHERE car_id = ?");
mysqli_stmt_bind_param($slike_upit, 'i', $id);
mysqli_stmt_execute($slike_upit);
$slike = mysqli_fetch_all(mysqli_stmt_get_result($slike_upit), MYSQLI_ASSOC);

// Je li trenutni korisnik vlasnik oglasa?
$je_vlasnik = ($auto['user_id'] == $_SESSION['user_id']);

// Inicijali prodavca (za avatar ako nema slike)
$inicijali = mb_strtoupper(mb_substr($auto['username'], 0, 1));
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($auto['brand'] . ' ' . $auto['model']) ?> — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="oglas-grid">

    <!-- ===== LEVA STRANA: Galerija i specifikacije ===== -->
    <div>
        <!-- Galerija slika -->
        <?php if (!empty($slike)): ?>
            <img src="<?= htmlspecialchars($slike[0]['image_path']) ?>"
                 id="glavnaSlika"
                 class="galerija-glavna"
                 alt="<?= htmlspecialchars($auto['brand'] . ' ' . $auto['model']) ?>">

            <?php if (count($slike) > 1): ?>
                <div class="galerija-thumbnails">
                    <?php foreach ($slike as $i => $slika): ?>
                        <img src="<?= htmlspecialchars($slika['image_path']) ?>"
                             class="galerija-thumb <?= $i === 0 ? 'aktivna' : '' ?>"
                             onclick="promeniSliku(this)"
                             alt="Slika <?= $i + 1 ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="galerija-placeholder">
                <span>🚗</span>
                <p>Nema slika</p>
            </div>
        <?php endif; ?>

        <!-- Specifikacije -->
        <div class="oglas-specifikacije">
            <h3 class="sekcija-naslov" style="font-size:1.2rem; margin-bottom:18px;">
                Tehničke specifikacije
            </h3>
            <div class="spec-grid">
                <div class="spec-stavka">
                    <span class="spec-naziv">Marka</span>
                    <span class="spec-vrednost"><?= htmlspecialchars($auto['brand']) ?></span>
                </div>
                <div class="spec-stavka">
                    <span class="spec-naziv">Model</span>
                    <span class="spec-vrednost"><?= htmlspecialchars($auto['model']) ?></span>
                </div>
                <div class="spec-stavka">
                    <span class="spec-naziv">Godište</span>
                    <span class="spec-vrednost"><?= $auto['production_year'] ?></span>
                </div>
                <div class="spec-stavka">
                    <span class="spec-naziv">Vrsta goriva</span>
                    <span class="spec-vrednost"><?= htmlspecialchars($auto['fuel_type']) ?></span>
                </div>
                <?php if ($auto['engine_volume']): ?>
                <div class="spec-stavka">
                    <span class="spec-naziv">Zapremina motora</span>
                    <span class="spec-vrednost"><?= number_format($auto['engine_volume'], 0, ',', '.') ?> cc</span>
                </div>
                <?php endif; ?>
                <?php if ($auto['engine_power_kw']): ?>
                <div class="spec-stavka">
                    <span class="spec-naziv">Snaga motora</span>
                    <span class="spec-vrednost">
                        <?= $auto['engine_power_kw'] ?> kW
                        <?= $auto['engine_power_hp'] ? '/ ' . $auto['engine_power_hp'] . ' KS' : '' ?>
                    </span>
                </div>
                <?php endif; ?>
                <div class="spec-stavka">
                    <span class="spec-naziv">Broj vrata</span>
                    <span class="spec-vrednost"><?= htmlspecialchars($auto['doors']) ?></span>
                </div>
                <div class="spec-stavka">
                    <span class="spec-naziv">Kilometraža</span>
                    <span class="spec-vrednost"><?= number_format($auto['mileage'], 0, ',', '.') ?> km</span>
                </div>
                <div class="spec-stavka">
                    <span class="spec-naziv">Oštećen</span>
                    <span class="spec-vrednost">
                        <?php if ($auto['damaged']): ?>
                            <span class="badge badge-crveno">Da</span>
                        <?php else: ?>
                            <span class="badge badge-zeleno">Ne</span>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Opis -->
        <?php if ($auto['description']): ?>
        <div class="oglas-specifikacije" style="margin-top: 20px;">
            <h3 class="sekcija-naslov" style="font-size:1.2rem; margin-bottom:12px;">Opis</h3>
            <p style="line-height:1.7; color:var(--tekst-sekundarni); white-space: pre-wrap;">
                <?= htmlspecialchars($auto['description']) ?>
            </p>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== DESNA STRANA: Cena, prodavac, akcije ===== -->
    <div>
        <div class="oglas-info">
            <h1 class="oglas-naziv">
                <?= htmlspecialchars($auto['brand'] . ' ' . $auto['model']) ?>
            </h1>
            <p style="color:var(--tekst-sekundarni); font-size:0.9rem; margin-bottom:10px;">
                <?= $auto['production_year'] ?> · <?= htmlspecialchars($auto['fuel_type']) ?> ·
                <?= number_format($auto['mileage'], 0, ',', '.') ?> km
            </p>
            <div class="oglas-cena">
                <?= number_format($auto['price'], 0, ',', '.') ?> €
            </div>

            <!-- Kontakt -->
            <?php if (!empty($auto['phone_number'])): ?>
                <div class="separator"></div>
                <p style="font-size:0.8rem; color:var(--tekst-sekundarni); margin-bottom:8px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">
                    Kontakt
                </p>
                <a href="tel:<?= htmlspecialchars($auto['phone_number']) ?>" class="kontakt-telefon">
                    📞 <?= htmlspecialchars($auto['phone_number']) ?>
                </a>
            <?php endif; ?>

            <!-- Prodavac -->
            <div class="separator"></div>
            <p style="font-size:0.8rem; color:var(--tekst-sekundarni); margin-bottom:8px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">
                Prodavac
            </p>
            <div class="prodavac-kartica">
                <?php if ($auto['profile_picture'] && file_exists($auto['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($auto['profile_picture']) ?>"
                         class="prodavac-avatar"
                         alt="Profilna slika">
                <?php else: ?>
                    <div class="prodavac-avatar"><?= $inicijali ?></div>
                <?php endif; ?>
                <div>
                    <div class="prodavac-ime"><?= htmlspecialchars($auto['username']) ?></div>
                    <div class="prodavac-datum">
                        Oglas objavljen: <?= date('d.m.Y.', strtotime($auto['created_at'])) ?>
                    </div>
                </div>
            </div>

            <!-- Dugmad za vlasnika -->
            <?php if ($je_vlasnik): ?>
                <div class="separator"></div>
                <p style="font-size:0.8rem; color:var(--tekst-sekundarni); margin-bottom:8px; font-weight:600;">
                    Upravljanje oglasom
                </p>
                <div style="display:flex; gap:10px;">
                    <a href="izmeni-oglas.php?id=<?= $auto['id'] ?>"
                       class="btn btn-sekundarno" style="flex:1;">
                        ✏️ Izmeni
                    </a>
                    <a href="obrisi-oglas.php?id=<?= $auto['id'] ?>"
                       class="btn btn-opasnost" style="flex:1;"
                       onclick="return potvrdiBrisanje()">
                        🗑️ Obriši
                    </a>
                </div>
            <?php endif; ?>

            <!-- Nazad -->
            <div class="mt-20">
                <a href="oglasi.php" class="btn btn-sekundarno btn-pun">← Nazad na oglase</a>
            </div>
        </div>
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
<script>
// Menja glavnu sliku klikom na thumbnail
function promeniSliku(thumbnail) {
    document.getElementById('glavnaSlika').src = thumbnail.src;
    document.querySelectorAll('.galerija-thumb').forEach(t => t.classList.remove('aktivna'));
    thumbnail.classList.add('aktivna');
}
</script>
</body>
</html>
