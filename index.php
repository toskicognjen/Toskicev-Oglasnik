<?php
// =============================================
// POCETNA STRANICA
// =============================================
session_start();

// Auth guard — samo prijavljeni korisnici
if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

// Dohvatamo poslednjih 6 oglasa za prikaz na pocetnoj
$upit = "
    SELECT c.id, c.brand, c.model, c.production_year, c.price,
           c.fuel_type, c.mileage, c.damaged,
           (SELECT ci.image_path FROM car_images ci WHERE ci.car_id = c.id LIMIT 1) AS prva_slika
    FROM cars c
    ORDER BY c.created_at DESC
    LIMIT 6
";
$rezultat    = mysqli_query($veza, $upit);
$najnoviji   = mysqli_fetch_all($rezultat, MYSQLI_ASSOC);

// Broj ukupnih oglasa
$br_oglasa   = mysqli_fetch_assoc(mysqli_query($veza, "SELECT COUNT(*) AS ukupno FROM cars"))['ukupno'];

// Broj registrovanih korisnika
$br_korisnika = mysqli_fetch_assoc(mysqli_query($veza, "SELECT COUNT(*) AS ukupno FROM users"))['ukupno'];

// Lista brendova za filter (jedinstevni brendovi u bazi)
$brendovi_upit = mysqli_query($veza, "SELECT DISTINCT brand FROM cars ORDER BY brand ASC");
$brendovi_baza = mysqli_fetch_all($brendovi_upit, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Početna — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<!-- ===== HERO SEKCIJA ===== -->
<section class="hero">
    <div class="kontejner">
        <h1>Pronađite savršen <span>automobil</span></h1>
        <p>Hiljade oglasa na jednom mestu. Kupite ili prodajte automobil brzo i jednostavno.</p>
        <div class="hero-statistike">
            <div class="hero-stat">
                <strong><?= $br_oglasa ?></strong>
                <span>aktivnih oglasa</span>
            </div>
            <div class="hero-stat-separator"></div>
            <div class="hero-stat">
                <strong><?= $br_korisnika ?></strong>
                <span>registrovanih korisnika</span>
            </div>
        </div>
        <a href="oglasi.php" class="btn btn-primarno btn-hero">Pregledaj sve oglase →</a>
    </div>
</section>

<!-- ===== BRZA PRETRAGA ===== -->
<section class="filter-sekcija">
    <form class="filter-forma" method="GET" action="oglasi.php">
        <div class="filter-grupa">
            <label for="brend">Marka</label>
            <select name="brend" id="brend">
                <option value="">Sve marke</option>
                <?php foreach ($brendovi_baza as $b): ?>
                    <option value="<?= htmlspecialchars($b['brand']) ?>">
                        <?= htmlspecialchars($b['brand']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-grupa">
            <label for="gorivo">Gorivo</label>
            <select name="gorivo" id="gorivo">
                <option value="">Sve vrste</option>
                <option value="Benzin">Benzin</option>
                <option value="Dizel">Dizel</option>
                <option value="Hibrid">Hibrid</option>
                <option value="Električni">Električni</option>
            </select>
        </div>

        <div class="filter-grupa">
            <label for="godiste_od">Godište od</label>
            <input type="number" name="godiste_od" id="godiste_od"
                   placeholder="npr. 2010" min="1900" max="2026">
        </div>

        <div class="filter-grupa">
            <label for="godiste_do">Godište do</label>
            <input type="number" name="godiste_do" id="godiste_do"
                   placeholder="npr. 2024" min="1900" max="2026">
        </div>

        <div class="filter-grupa">
            <label for="cena_do">Cena do (€)</label>
            <input type="number" name="cena_do" id="cena_do"
                   placeholder="npr. 15000" min="1">
        </div>

        <div class="filter-grupa filter-dugme">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primarno">🔍 Pretraži</button>
        </div>
    </form>
</section>

<!-- ===== NAJNOVIJI OGLASI ===== -->
<section class="sekcija">
    <div class="kontejner">

        <div class="sekcija-zaglavlje">
            <h2 class="sekcija-naslov">Najnoviji oglasi</h2>
            <a href="oglasi.php" class="btn btn-sekundarno btn-mali">Pogledaj sve →</a>
        </div>

        <?php if (empty($najnoviji)): ?>
            <div class="nema-oglasa">
                <div class="ikona">🚗</div>
                <h3>Još nema oglasa</h3>
                <p>Budite prvi koji će dodati oglas!</p>
                <a href="dodaj-oglas.php" class="btn btn-primarno mt-20">+ Dodaj oglas</a>
            </div>
        <?php else: ?>
            <div class="mreza-oglasa">
                <?php foreach ($najnoviji as $auto): ?>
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
                                <?php if ($auto['damaged']): ?>
                                    <span class="kartica-tag badge-crveno">⚠️ Oštećen</span>
                                <?php endif; ?>
                            </div>
                            <a href="oglas.php?id=<?= $auto['id'] ?>" class="btn btn-primarno btn-pun">
                                Pogledaj oglas
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- ===== FOOTER ===== -->
<footer>
    <div class="footer-sadrzaj">
        <div>
            <div class="footer-naziv">🚗 Toskicev <span>Oglasnik</span></div>
            <p class="footer-opis">Vaš pouzdani oglasnik za kupovinu i prodaju automobila.</p>
        </div>
        <div>
            <div class="footer-naziv">Navigacija</div>
            <ul class="footer-lista">
                <li><a href="index.php">Početna</a></li>
                <li><a href="oglasi.php">Svi oglasi</a></li>
                <li><a href="dodaj-oglas.php">Dodaj oglas</a></li>
                <li><a href="profil.php">Profil</a></li>
            </ul>
        </div>
        <div>
            <div class="footer-naziv">Gorivo</div>
            <ul class="footer-lista">
                <li><a href="oglasi.php?gorivo=Benzin">Benzin</a></li>
                <li><a href="oglasi.php?gorivo=Dizel">Dizel</a></li>
                <li><a href="oglasi.php?gorivo=Hibrid">Hibrid</a></li>
                <li><a href="oglasi.php?gorivo=Električni">Električni</a></li>
            </ul>
        </div>
    </div>
    <div class="footer-dno">
        <p>&copy; <?= date('Y') ?> Toskicev Oglasnik. Školski projekat.</p>
    </div>
</footer>

<script src="script.js"></script>
</body>
</html>
