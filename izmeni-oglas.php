<?php
// =============================================
// IZMENA OGLASA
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

// Dohvatamo oglas i proveravamo vlasnistvo
$stmt = mysqli_prepare($veza, "SELECT * FROM cars WHERE id = ? AND user_id = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id, $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$auto = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$auto) {
    // Oglas ne postoji ili nije vlasnik
    header('Location: profil.php');
    exit;
}

// Dohvatamo postojece slike
$slike_stmt = mysqli_prepare($veza, "SELECT * FROM car_images WHERE car_id = ?");
mysqli_stmt_bind_param($slike_stmt, 'i', $id);
mysqli_stmt_execute($slike_stmt);
$postojece_slike = mysqli_fetch_all(mysqli_stmt_get_result($slike_stmt), MYSQLI_ASSOC);

$greska = '';
$uspeh  = '';

// ===== OBRADA FORME =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $brand           = trim($_POST['brand']           ?? '');
    $model           = trim($_POST['model']           ?? '');
    $production_year = (int)($_POST['production_year'] ?? 0);
    $price           = (float)($_POST['price']        ?? 0);
    $fuel_type       = trim($_POST['fuel_type']       ?? '');
    $engine_volume   = $_POST['engine_volume'] !== '' ? (int)$_POST['engine_volume'] : null;
    $engine_power_kw = $_POST['engine_power_kw'] !== '' ? (int)$_POST['engine_power_kw'] : null;
    $engine_power_hp = $_POST['engine_power_hp'] !== '' ? (int)$_POST['engine_power_hp'] : null;
    $doors           = trim($_POST['doors']           ?? '');
    $mileage         = (int)($_POST['mileage']        ?? 0);
    $damaged         = isset($_POST['damaged']) && $_POST['damaged'] === '1' ? 1 : 0;
    $description     = trim($_POST['description']     ?? '');
    $phone_number    = trim($_POST['phone_number']    ?? '');

    // Validacija
    $dozvoljene_marke  = ['Audi','BMW','Volkswagen','Škoda','SEAT','Mercedes-Benz','Renault','Peugeot','Citroën','Fiat','Zastava','Mazda','Toyota','Nissan','Ford','Isuzu','Opel','Hyundai','Kia','Honda','Volvo','Jeep','Mitsubishi','Suzuki','Alfa Romeo','Dacia','Chevrolet','Subaru','Land Rover','Porsche','Tesla'];
    $dozvoljeno_gorivo = ['Benzin','Dizel','Hibrid','Električni'];
    $dozvoljena_vrata  = ['2/3','4/5'];

    if (!in_array($brand, $dozvoljene_marke)) {
        $greska = 'Odaberite ispravnu marku.';
    } elseif (empty($model)) {
        $greska = 'Odaberite model automobila.';
    } elseif ($production_year < 1900 || $production_year > 2026) {
        $greska = 'Godište mora biti između 1900 i 2026.';
    } elseif ($price < 1 || $price > 999999) {
        $greska = 'Cena mora biti između 1 i 999.999 €.';
    } elseif (!in_array($fuel_type, $dozvoljeno_gorivo)) {
        $greska = 'Odaberite ispravnu vrstu goriva.';
    } elseif (!in_array($doors, $dozvoljena_vrata)) {
        $greska = 'Odaberite broj vrata.';
    } elseif ($mileage < 0 || $mileage > 999999) {
        $greska = 'Kilometraža mora biti između 0 i 999.999.';
    } elseif (strlen($description) < 10) {
        $greska = 'Opis mora imati najmanje 10 karaktera.';
    }

    if (empty($greska)) {
        // Azuriramo oglas

        // Nullable INT polja — ako su prazna postaju NULL
        $vol = ($engine_volume   !== null && $engine_volume   > 0) ? $engine_volume   : null;
        $kw  = ($engine_power_kw !== null && $engine_power_kw > 0) ? $engine_power_kw : null;
        $hp  = ($engine_power_hp !== null && $engine_power_hp > 0) ? $engine_power_hp : null;
        $tel = ($phone_number !== '') ? $phone_number : null;

        $production_year_int = (int)$production_year;
        $price_float         = (float)$price;
        $mileage_int         = (int)$mileage;
        $damaged_int         = (int)$damaged;
        $id_int              = (int)$id;
        $user_id_int         = (int)$_SESSION['user_id'];

        $update = "
            UPDATE cars SET
                brand=?, model=?, production_year=?, price=?, fuel_type=?,
                engine_volume=?, engine_power_kw=?, engine_power_hp=?,
                doors=?, mileage=?, damaged=?, description=?, phone_number=?
            WHERE id=? AND user_id=?
        ";
        $stmt_u = mysqli_prepare($veza, $update);

        if (!$stmt_u) {
            $greska = 'Greška baze: ' . mysqli_error($veza);
        } else {
            // Tipovi (15): s s i d s | i i i | s i i | s s | i i
            mysqli_stmt_bind_param($stmt_u, 'ssidsiiisiissii',
                $brand, $model, $production_year_int, $price_float, $fuel_type,
                $vol, $kw, $hp,
                $doors, $mileage_int, $damaged_int, $description, $tel, $id_int, $user_id_int
            );

            if (!mysqli_stmt_execute($stmt_u)) {
                $greska = 'Greška pri čuvanju izmena: ' . mysqli_stmt_error($stmt_u);
            }
        }
    }

    if (empty($greska)) {
        // Brisemo oznacene slike
        if (!empty($_POST['obrisi_slike'])) {
            foreach ($_POST['obrisi_slike'] as $slika_id) {
                $slika_id = (int)$slika_id;
                // Uzimamo putanju da bismo obrisali fajl
                $s_stmt = mysqli_prepare($veza, "SELECT image_path FROM car_images WHERE id=? AND car_id=?");
                mysqli_stmt_bind_param($s_stmt, 'ii', $slika_id, $id);
                mysqli_stmt_execute($s_stmt);
                $s_red = mysqli_fetch_assoc(mysqli_stmt_get_result($s_stmt));
                if ($s_red) {
                    if (file_exists($s_red['image_path'])) {
                        unlink($s_red['image_path']);
                    }
                    mysqli_query($veza, "DELETE FROM car_images WHERE id=$slika_id");
                }
            }
        }

        // Koliko slika vec ima oglas (posle brisanja)
        $br_stmt = mysqli_prepare($veza, "SELECT COUNT(*) AS br FROM car_images WHERE car_id=?");
        mysqli_stmt_bind_param($br_stmt, 'i', $id);
        mysqli_stmt_execute($br_stmt);
        $br_slika = mysqli_fetch_assoc(mysqli_stmt_get_result($br_stmt))['br'];

        // Dodajemo nove slike
        if (!empty($_FILES['nove_slike']['name'][0])) {
            $dozvoljene_ext = ['jpg','jpeg','png','webp','jfif'];
            foreach ($_FILES['nove_slike']['tmp_name'] as $i => $tmp) {
                if ($br_slika >= 15) break;
                if ($_FILES['nove_slike']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $ekstenzija = strtolower(pathinfo($_FILES['nove_slike']['name'][$i], PATHINFO_EXTENSION));
                if (!in_array($ekstenzija, $dozvoljene_ext)) continue;
                $novo_ime = 'car_' . $id . '_' . uniqid() . '.' . $ekstenzija;
                $putanja  = 'uploads/cars/' . $novo_ime;
                if (move_uploaded_file($tmp, $putanja)) {
                    $ins = mysqli_prepare($veza, "INSERT INTO car_images (car_id, image_path) VALUES (?,?)");
                    mysqli_stmt_bind_param($ins, 'is', $id, $putanja);
                    mysqli_stmt_execute($ins);
                    $br_slika++;
                }
            }
        }

        header('Location: oglas.php?id=' . $id . '&izmenjen=1');
        exit;
    }

    // Ako ima greska, ponovo ucitavamo slike
    $slike_stmt2 = mysqli_prepare($veza, "SELECT * FROM car_images WHERE car_id=?");
    mysqli_stmt_bind_param($slike_stmt2, 'i', $id);
    mysqli_stmt_execute($slike_stmt2);
    $postojece_slike = mysqli_fetch_all(mysqli_stmt_get_result($slike_stmt2), MYSQLI_ASSOC);

    // Prepisujemo auto sa vrednostima iz forme
    $auto = array_merge($auto, [
        'brand' => $brand, 'model' => $model, 'production_year' => $production_year,
        'price' => $price, 'fuel_type' => $fuel_type, 'engine_volume' => $engine_volume,
        'engine_power_kw' => $engine_power_kw, 'engine_power_hp' => $engine_power_hp,
        'doors' => $doors, 'mileage' => $mileage, 'damaged' => $damaged,
        'description' => $description, 'phone_number' => $phone_number
    ]);
}

$brendovi = ['Audi','BMW','Volkswagen','Škoda','SEAT','Mercedes-Benz','Renault','Peugeot','Citroën','Fiat','Zastava','Mazda','Toyota','Nissan','Ford','Isuzu','Opel','Hyundai','Kia','Honda','Volvo','Jeep','Mitsubishi','Suzuki','Alfa Romeo','Dacia','Chevrolet','Subaru','Land Rover','Porsche','Tesla'];
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Izmeni oglas — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="sekcija">
    <div class="forma-kontejner" style="max-width:800px;">

        <h1 class="forma-naslov">✏️ Izmeni oglas</h1>

        <?php if ($greska): ?>
            <div class="poruka poruka-greska"><?= htmlspecialchars($greska) ?></div>
        <?php endif; ?>

        <form method="POST" action="izmeni-oglas.php?id=<?= $id ?>" enctype="multipart/form-data">

            <h3 class="forma-podnaslov">Osnovno</h3>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label>Marka *</label>
                    <select name="brand" required onchange="popuniModele(this.value)">
                        <option value="">— Odaberite marku —</option>
                        <?php foreach ($brendovi as $b): ?>
                            <option value="<?= htmlspecialchars($b) ?>"
                                <?= $auto['brand'] === $b ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="forma-grupa">
                    <label>Model *</label>
                    <select name="model" id="model" required>
                        <option value="<?= htmlspecialchars($auto['model']) ?>" selected>
                            <?= htmlspecialchars($auto['model']) ?>
                        </option>
                    </select>
                </div>
            </div>

            <div class="forma-red">
                <div class="forma-grupa">
                    <label>Godište *</label>
                    <input type="number" name="production_year" min="1900" max="2026" required
                           value="<?= $auto['production_year'] ?>">
                </div>
                <div class="forma-grupa">
                    <label>Cena (€) *</label>
                    <input type="number" name="price" min="1" max="999999" required
                           value="<?= $auto['price'] ?>">
                </div>
            </div>

            <div class="forma-red">
                <div class="forma-grupa">
                    <label>Vrsta goriva *</label>
                    <select name="fuel_type" required>
                        <?php foreach (['Benzin','Dizel','Hibrid','Električni'] as $g): ?>
                            <option value="<?= $g ?>" <?= $auto['fuel_type'] === $g ? 'selected' : '' ?>>
                                <?= $g ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="forma-grupa">
                    <label>Broj vrata *</label>
                    <select name="doors" required>
                        <option value="2/3" <?= $auto['doors'] === '2/3' ? 'selected' : '' ?>>2/3 vrata</option>
                        <option value="4/5" <?= $auto['doors'] === '4/5' ? 'selected' : '' ?>>4/5 vrata</option>
                    </select>
                </div>
            </div>

            <h3 class="forma-podnaslov">Motor</h3>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label>Zapremina motora (cc)</label>
                    <input type="number" name="engine_volume" min="0"
                           value="<?= $auto['engine_volume'] ?>">
                </div>
                <div class="forma-grupa">
                    <label>Snaga (kW)</label>
                    <input type="number" name="engine_power_kw" id="engine_power_kw" min="0"
                           value="<?= $auto['engine_power_kw'] ?>">
                </div>
            </div>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label>Snaga (KS)</label>
                    <input type="number" name="engine_power_hp" id="engine_power_hp" min="0"
                           value="<?= $auto['engine_power_hp'] ?>">
                </div>
                <div class="forma-grupa">
                    <label>Kilometraža (km) *</label>
                    <input type="number" name="mileage" min="0" max="999999" required
                           value="<?= $auto['mileage'] ?>">
                </div>
            </div>

            <div class="forma-grupa">
                <label>Oštećen *</label>
                <select name="damaged" required>
                    <option value="0" <?= !$auto['damaged'] ? 'selected' : '' ?>>Ne</option>
                    <option value="1" <?= $auto['damaged'] ? 'selected' : '' ?>>Da</option>
                </select>
            </div>

            <div class="forma-grupa">
                <label>Opis *</label>
                <textarea name="description" required minlength="10"><?= htmlspecialchars($auto['description']) ?></textarea>
            </div>

            <!-- ===== KONTAKT ===== -->
            <h3 class="forma-podnaslov">Kontakt</h3>
            <div class="forma-grupa">
                <label>Broj telefona</label>
                <input type="tel" name="phone_number"
                       placeholder="npr. +381 60 123 4567"
                       value="<?= htmlspecialchars($auto['phone_number'] ?? '') ?>">
            </div>

            <!-- ===== POSTOJECE SLIKE ===== -->
            <?php if (!empty($postojece_slike)): ?>
            <h3 class="forma-podnaslov">Postojeće slike</h3>
            <p style="font-size:0.85rem; color:var(--tekst-sekundarni); margin-bottom:12px;">
                Označite slike koje želite da obrišete:
            </p>
            <div class="izmeni-slike-grid">
                <?php foreach ($postojece_slike as $slika): ?>
                    <div class="izmeni-slika-item">
                        <img src="<?= htmlspecialchars($slika['image_path']) ?>"
                             alt="Slika automobila">
                        <label class="izmeni-slika-bris">
                            <input type="checkbox" name="obrisi_slike[]"
                                   value="<?= $slika['id'] ?>">
                            Obriši
                        </label>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- ===== NOVE SLIKE ===== -->
            <?php $slobodne_slike = 15 - count($postojece_slike); ?>
            <?php if ($slobodne_slike > 0): ?>
            <h3 class="forma-podnaslov">Dodaj nove slike (još <?= $slobodne_slike ?>)</h3>
            <div class="forma-grupa">
                <div class="upload-zona" onclick="document.getElementById('nove_slike').click()">
                    <div style="font-size:2rem;">📷</div>
                    <p><strong>Kliknite da dodate slike</strong></p>
                    <p class="upload-zona-tekst">JPG, JPEG, PNG, WebP, JFIF</p>
                    <input type="file" name="nove_slike[]" id="nove_slike"
                           multiple accept=".jpg,.jpeg,.png,.webp,.jfif"
                           onchange="prikaziPreview(this)">
                </div>
                <div class="preview-slike" id="previewKontejner"></div>
            </div>
            <?php endif; ?>

            <div style="display:flex; gap:12px; margin-top:15px;">
                <button type="submit" class="btn btn-primarno" style="flex:1;">
                    💾 Sačuvaj izmene
                </button>
                <a href="oglas.php?id=<?= $id ?>" class="btn btn-sekundarno">Otkaži</a>
            </div>

        </form>
    </div>
</div>

<script src="script.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    popuniModele('<?= addslashes($auto['brand']) ?>');
    document.getElementById('model').value = '<?= addslashes($auto['model']) ?>';
});
</script>
</body>
</html>
