<?php
// =============================================
// DODAVANJE NOVOG OGLASA
// =============================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

$greska = '';
$uspeh  = '';

// ===== OBRADA FORME =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Citamo vrednosti iz forme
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

    // Validacija obaveznih polja
    $dozvoljene_marke   = ['Audi','BMW','Volkswagen','Škoda','SEAT','Mercedes-Benz','Renault','Peugeot','Citroën','Fiat','Zastava','Mazda','Toyota','Nissan','Ford','Isuzu','Opel','Hyundai','Kia','Honda','Volvo','Jeep','Mitsubishi','Suzuki','Alfa Romeo','Dacia','Chevrolet','Subaru','Land Rover','Porsche','Tesla'];
    $dozvoljeno_gorivo  = ['Benzin','Dizel','Hibrid','Električni'];
    $dozvoljena_vrata   = ['2/3','4/5'];

    if (empty($brand) || !in_array($brand, $dozvoljene_marke)) {
        $greska = 'Odaberite ispravnu marku automobila.';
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
        // Upisujemo oglas u bazu
        $user_id = $_SESSION['user_id'];

        // Nullable INT polja — ako su prazna postaju NULL
        $vol  = ($engine_volume   !== null && $engine_volume   > 0) ? $engine_volume   : null;
        $kw   = ($engine_power_kw !== null && $engine_power_kw > 0) ? $engine_power_kw : null;
        $hp   = ($engine_power_hp !== null && $engine_power_hp > 0) ? $engine_power_hp : null;
        $tel  = ($phone_number !== '') ? $phone_number : null;

        $insert = "
            INSERT INTO cars
                (user_id, brand, model, production_year, price, fuel_type,
                 engine_volume, engine_power_kw, engine_power_hp, doors, mileage, damaged, description, phone_number)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmt = mysqli_prepare($veza, $insert);

        if (!$stmt) {
            $greska = 'Greška baze: ' . mysqli_error($veza);
        } else {
            $production_year_int = (int)$production_year;
            $price_float         = (float)$price;
            $mileage_int         = (int)$mileage;
            $damaged_int         = (int)$damaged;
            $user_id_int         = (int)$user_id;

            // Tipovi (14): i s s i d s | i i i | s i i | s s
            mysqli_stmt_bind_param($stmt, 'issidsiiisiiss',
                $user_id_int, $brand, $model, $production_year_int, $price_float, $fuel_type,
                $vol, $kw, $hp, $doors, $mileage_int, $damaged_int, $description, $tel
            );
        }

        if (empty($greska) && mysqli_stmt_execute($stmt)) {
            $car_id = mysqli_insert_id($veza);

            // Otpremamo slike
            if (!empty($_FILES['slike']['name'][0])) {
                $dozvoljeni_tipovi = ['image/jpeg','image/jpg','image/png','image/webp'];
                $dozvoljene_ext    = ['jpg','jpeg','png','webp','jfif'];
                $broj_slika        = 0;

                foreach ($_FILES['slike']['tmp_name'] as $i => $tmp) {
                    if ($broj_slika >= 15) break;
                    if ($_FILES['slike']['error'][$i] !== UPLOAD_ERR_OK) continue;

                    $originalni_naziv = $_FILES['slike']['name'][$i];
                    $ekstenzija       = strtolower(pathinfo($originalni_naziv, PATHINFO_EXTENSION));

                    if (!in_array($ekstenzija, $dozvoljene_ext)) continue;

                    // Generisemo jedinstveno ime fajla
                    $novo_ime  = 'car_' . $car_id . '_' . uniqid() . '.' . $ekstenzija;
                    $putanja   = 'uploads/cars/' . $novo_ime;

                    if (move_uploaded_file($tmp, $putanja)) {
                        $ins_slika = mysqli_prepare($veza, "INSERT INTO car_images (car_id, image_path) VALUES (?, ?)");
                        mysqli_stmt_bind_param($ins_slika, 'is', $car_id, $putanja);
                        mysqli_stmt_execute($ins_slika);
                        $broj_slika++;
                    }
                }
            }

            header('Location: oglas.php?id=' . $car_id);
            exit;
        } elseif (empty($greska)) {
            $greska = 'Greška pri čuvanju oglasa: ' . mysqli_stmt_error($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dodaj oglas — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<div class="sekcija">
    <div class="forma-kontejner" style="max-width:800px;">

        <h1 class="forma-naslov">📝 Dodaj novi oglas</h1>

        <?php if ($greska): ?>
            <div class="poruka poruka-greska"><?= htmlspecialchars($greska) ?></div>
        <?php endif; ?>

        <form method="POST" action="dodaj-oglas.php" enctype="multipart/form-data">

            <!-- ===== MARKA I MODEL ===== -->
            <h3 class="forma-podnaslov">Osnovno</h3>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label for="brand">Marka *</label>
                    <select name="brand" id="brand" required onchange="popuniModele(this.value)">
                        <option value="">— Odaberite marku —</option>
                        <?php
                        $brendovi = ['Audi','BMW','Volkswagen','Škoda','SEAT','Mercedes-Benz','Renault','Peugeot','Citroën','Fiat','Zastava','Mazda','Toyota','Nissan','Ford','Isuzu','Opel','Hyundai','Kia','Honda','Volvo','Jeep','Mitsubishi','Suzuki','Alfa Romeo','Dacia','Chevrolet','Subaru','Land Rover','Porsche','Tesla'];
                        foreach ($brendovi as $b):
                        ?>
                            <option value="<?= htmlspecialchars($b) ?>"
                                <?= (($_POST['brand'] ?? '') === $b) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($b) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="forma-grupa">
                    <label for="model">Model *</label>
                    <select name="model" id="model" required>
                        <option value="">— Prvo odaberite marku —</option>
                        <?php if (!empty($_POST['brand']) && !empty($_POST['model'])): ?>
                            <option value="<?= htmlspecialchars($_POST['model']) ?>" selected>
                                <?= htmlspecialchars($_POST['model']) ?>
                            </option>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <!-- ===== GODISTE I CENA ===== -->
            <div class="forma-red">
                <div class="forma-grupa">
                    <label for="production_year">Godište *</label>
                    <input type="number" name="production_year" id="production_year"
                           placeholder="npr. 2018" min="1900" max="2026" required
                           value="<?= htmlspecialchars($_POST['production_year'] ?? '') ?>">
                </div>
                <div class="forma-grupa">
                    <label for="price">Cena (€) *</label>
                    <input type="number" name="price" id="price"
                           placeholder="npr. 8500" min="1" max="999999" required
                           value="<?= htmlspecialchars($_POST['price'] ?? '') ?>">
                </div>
            </div>

            <!-- ===== GORIVO I VRATA ===== -->
            <div class="forma-red">
                <div class="forma-grupa">
                    <label for="fuel_type">Vrsta goriva *</label>
                    <select name="fuel_type" id="fuel_type" required>
                        <option value="">— Odaberite —</option>
                        <?php foreach (['Benzin','Dizel','Hibrid','Električni'] as $g): ?>
                            <option value="<?= $g ?>"
                                <?= (($_POST['fuel_type'] ?? '') === $g) ? 'selected' : '' ?>>
                                <?= $g ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="forma-grupa">
                    <label for="doors">Broj vrata *</label>
                    <select name="doors" id="doors" required>
                        <option value="">— Odaberite —</option>
                        <option value="2/3" <?= (($_POST['doors'] ?? '') === '2/3') ? 'selected' : '' ?>>2/3 vrata</option>
                        <option value="4/5" <?= (($_POST['doors'] ?? '') === '4/5') ? 'selected' : '' ?>>4/5 vrata</option>
                    </select>
                </div>
            </div>

            <!-- ===== MOTOR ===== -->
            <h3 class="forma-podnaslov">Motor</h3>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label for="engine_volume">Zapremina motora (cc)</label>
                    <input type="number" name="engine_volume" id="engine_volume"
                           placeholder="npr. 1598" min="0"
                           value="<?= htmlspecialchars($_POST['engine_volume'] ?? '') ?>">
                </div>
                <div class="forma-grupa">
                    <label for="engine_power_kw">Snaga (kW)</label>
                    <input type="number" name="engine_power_kw" id="engine_power_kw"
                           placeholder="npr. 85" min="0"
                           value="<?= htmlspecialchars($_POST['engine_power_kw'] ?? '') ?>">
                </div>
            </div>
            <div class="forma-red">
                <div class="forma-grupa">
                    <label for="engine_power_hp">Snaga (KS)</label>
                    <input type="number" name="engine_power_hp" id="engine_power_hp"
                           placeholder="npr. 115" min="0"
                           value="<?= htmlspecialchars($_POST['engine_power_hp'] ?? '') ?>">
                </div>
                <div class="forma-grupa">
                    <label for="mileage">Kilometraža (km) *</label>
                    <input type="number" name="mileage" id="mileage"
                           placeholder="npr. 150000" min="0" max="999999" required
                           value="<?= htmlspecialchars($_POST['mileage'] ?? '') ?>">
                </div>
            </div>

            <!-- ===== OSTECENJE ===== -->
            <div class="forma-grupa">
                <label for="damaged">Oštećen *</label>
                <select name="damaged" id="damaged" required>
                    <option value="0" <?= (($_POST['damaged'] ?? '0') === '0') ? 'selected' : '' ?>>Ne</option>
                    <option value="1" <?= (($_POST['damaged'] ?? '') === '1') ? 'selected' : '' ?>>Da</option>
                </select>
            </div>

            <!-- ===== OPIS ===== -->
            <div class="forma-grupa">
                <label for="description">Opis *</label>
                <textarea name="description" id="description"
                          placeholder="Opišite automobil — stanje, istorija servisa, oprema..."
                          required minlength="10"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <!-- ===== KONTAKT ===== -->
            <h3 class="forma-podnaslov">Kontakt</h3>
            <div class="forma-grupa">
                <label for="phone_number">Broj telefona</label>
                <input type="tel" name="phone_number" id="phone_number"
                       placeholder="npr. +381 60 123 4567"
                       value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>">
            </div>

            <!-- ===== UPLOAD SLIKA ===== -->
            <h3 class="forma-podnaslov">Slike (maksimalno 15)</h3>
            <div class="forma-grupa">
                <div class="upload-zona" onclick="document.getElementById('slike').click()">
                    <div style="font-size:2.5rem;">📷</div>
                    <p><strong>Kliknite da dodate slike</strong></p>
                    <p class="upload-zona-tekst">JPG, JPEG, PNG, WebP, JFIF · Maksimalno 15 slika</p>
                    <input type="file" name="slike[]" id="slike"
                           multiple accept=".jpg,.jpeg,.png,.webp,.jfif"
                           onchange="prikaziPreview(this)">
                </div>
                <div class="preview-slike" id="previewKontejner"></div>
            </div>

            <div style="display:flex; gap:12px; margin-top:10px;">
                <button type="submit" class="btn btn-primarno" style="flex:1;">
                    ✅ Objavi oglas
                </button>
                <a href="oglasi.php" class="btn btn-sekundarno">Otkaži</a>
            </div>

        </form>
    </div>
</div>

<script src="script.js"></script>
<script>
// Ako je bila greška, popuni modele opet
<?php if (!empty($_POST['brand'])): ?>
document.addEventListener('DOMContentLoaded', function() {
    popuniModele('<?= addslashes($_POST['brand']) ?>');
    document.getElementById('model').value = '<?= addslashes($_POST['model'] ?? '') ?>';
});
<?php endif; ?>
</script>
</body>
</html>
