<?php
// =============================================
// SVI OGLASI — sa filterima, sortiranjem i paginacijom
// =============================================
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: prijava.php');
    exit;
}

require_once 'konekcija.php';

// ===== PAGINACIJA =====
$po_stranici    = 15;
$trenutna_strana = isset($_GET['stranica']) ? max(1, (int)$_GET['stranica']) : 1;
$offset          = ($trenutna_strana - 1) * $po_stranici;

// ===== FILTERI (citamo iz GET parametara) =====
$filter_brend    = trim($_GET['brend']      ?? '');
$filter_gorivo   = trim($_GET['gorivo']     ?? '');
$filter_god_od   = isset($_GET['godiste_od'])  && $_GET['godiste_od'] !== ''  ? (int)$_GET['godiste_od']  : '';
$filter_god_do   = isset($_GET['godiste_do'])  && $_GET['godiste_do'] !== ''  ? (int)$_GET['godiste_do']  : '';
$filter_cena_od  = isset($_GET['cena_od'])     && $_GET['cena_od'] !== ''     ? (float)$_GET['cena_od']   : '';
$filter_cena_do  = isset($_GET['cena_do'])     && $_GET['cena_do'] !== ''     ? (float)$_GET['cena_do']   : '';
$filter_zap_do   = isset($_GET['zapremina_do']) && $_GET['zapremina_do'] !== '' ? (int)$_GET['zapremina_do'] : '';
$filter_snaga_do = isset($_GET['snaga_do'])    && $_GET['snaga_do'] !== ''    ? (int)$_GET['snaga_do']    : '';

// ===== SORTIRANJE =====
$dozvoljeni_sort = [
    'najnoviji'    => 'c.created_at DESC',
    'najstariji'   => 'c.created_at ASC',
    'cena_rastuce' => 'c.price ASC',
    'cena_opadajuce' => 'c.price DESC',
    'godiste_rastuce' => 'c.production_year ASC',
    'godiste_opadajuce' => 'c.production_year DESC',
    'km_rastuce'   => 'c.mileage ASC',
    'km_opadajuce' => 'c.mileage DESC',
];
$sort_kljuc = isset($_GET['sort']) && array_key_exists($_GET['sort'], $dozvoljeni_sort)
    ? $_GET['sort']
    : 'najnoviji';
$order_by   = $dozvoljeni_sort[$sort_kljuc];

// ===== GRADIMO SQL UPIT SA FILTERIMA =====
$uslovi   = [];
$parametri = [];
$tipovi    = '';

if ($filter_brend !== '') {
    $uslovi[]  = 'c.brand = ?';
    $parametri[] = $filter_brend;
    $tipovi    .= 's';
}
if ($filter_gorivo !== '') {
    $uslovi[]  = 'c.fuel_type = ?';
    $parametri[] = $filter_gorivo;
    $tipovi    .= 's';
}
if ($filter_god_od !== '') {
    $uslovi[]  = 'c.production_year >= ?';
    $parametri[] = $filter_god_od;
    $tipovi    .= 'i';
}
if ($filter_god_do !== '') {
    $uslovi[]  = 'c.production_year <= ?';
    $parametri[] = $filter_god_do;
    $tipovi    .= 'i';
}
if ($filter_cena_od !== '') {
    $uslovi[]  = 'c.price >= ?';
    $parametri[] = $filter_cena_od;
    $tipovi    .= 'd';
}
if ($filter_cena_do !== '') {
    $uslovi[]  = 'c.price <= ?';
    $parametri[] = $filter_cena_do;
    $tipovi    .= 'd';
}
if ($filter_zap_do !== '') {
    $uslovi[]  = 'c.engine_volume <= ?';
    $parametri[] = $filter_zap_do;
    $tipovi    .= 'i';
}
if ($filter_snaga_do !== '') {
    $uslovi[]  = 'c.engine_power_kw <= ?';
    $parametri[] = $filter_snaga_do;
    $tipovi    .= 'i';
}

$where_sql = count($uslovi) > 0 ? 'WHERE ' . implode(' AND ', $uslovi) : '';

// Ukupan broj rezultata za paginaciju
$upit_broj = "SELECT COUNT(*) AS ukupno FROM cars c $where_sql";
$stmt_broj = mysqli_prepare($veza, $upit_broj);
if (!empty($parametri)) {
    mysqli_stmt_bind_param($stmt_broj, $tipovi, ...$parametri);
}
mysqli_stmt_execute($stmt_broj);
$ukupno_oglasa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_broj))['ukupno'];
$ukupno_strana = ceil($ukupno_oglasa / $po_stranici);

// Dohvatamo oglase
$upit = "
    SELECT c.id, c.brand, c.model, c.production_year, c.price,
           c.fuel_type, c.mileage, c.damaged,
           (SELECT ci.image_path FROM car_images ci WHERE ci.car_id = c.id LIMIT 1) AS prva_slika
    FROM cars c
    $where_sql
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";

$stmt = mysqli_prepare($veza, $upit);
$svi_parametri = array_merge($parametri, [$po_stranici, $offset]);
$svi_tipovi    = $tipovi . 'ii';
mysqli_stmt_bind_param($stmt, $svi_tipovi, ...$svi_parametri);
mysqli_stmt_execute($stmt);
$oglasi = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Lista brendova za filter dropdown
$brendovi_res = mysqli_query($veza, "SELECT DISTINCT brand FROM cars ORDER BY brand ASC");
$brendovi_sve = mysqli_fetch_all($brendovi_res, MYSQLI_ASSOC);

// Pomocna funkcija — cuva GET parametre osim specificiranih
function get_params_bez(array $iskljuci): string {
    $params = $_GET;
    foreach ($iskljuci as $k) unset($params[$k]);
    return http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Oglasi — Toskicev Oglasnik</title>
    <link rel="stylesheet" href="stil.css">
</head>
<body>

<?php include 'nav.php'; ?>

<!-- ===== FILTER SEKCIJA ===== -->
<section class="filter-sekcija">
    <form class="filter-forma" method="GET" action="oglasi.php">

        <div class="filter-grupa">
            <label>Marka</label>
            <select name="brend">
                <option value="">Sve marke</option>
                <?php foreach ($brendovi_sve as $b): ?>
                    <option value="<?= htmlspecialchars($b['brand']) ?>"
                        <?= $filter_brend === $b['brand'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($b['brand']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-grupa">
            <label>Gorivo</label>
            <select name="gorivo">
                <option value="">Sve vrste</option>
                <?php foreach (['Benzin','Dizel','Hibrid','Električni'] as $g): ?>
                    <option value="<?= $g ?>" <?= $filter_gorivo === $g ? 'selected' : '' ?>>
                        <?= $g ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="filter-grupa">
            <label>Godište od</label>
            <input type="number" name="godiste_od" placeholder="npr. 2005"
                   value="<?= htmlspecialchars($filter_god_od) ?>" min="1900" max="2026">
        </div>

        <div class="filter-grupa">
            <label>Godište do</label>
            <input type="number" name="godiste_do" placeholder="npr. 2024"
                   value="<?= htmlspecialchars($filter_god_do) ?>" min="1900" max="2026">
        </div>

        <div class="filter-grupa">
            <label>Cena od (€)</label>
            <input type="number" name="cena_od" placeholder="npr. 1000"
                   value="<?= htmlspecialchars($filter_cena_od) ?>" min="0">
        </div>

        <div class="filter-grupa">
            <label>Cena do (€)</label>
            <input type="number" name="cena_do" placeholder="npr. 20000"
                   value="<?= htmlspecialchars($filter_cena_do) ?>" min="0">
        </div>

        <div class="filter-grupa">
            <label>Zapremina do (cc)</label>
            <input type="number" name="zapremina_do" placeholder="npr. 2000"
                   value="<?= htmlspecialchars($filter_zap_do) ?>" min="0">
        </div>

        <div class="filter-grupa">
            <label>Snaga do (kW)</label>
            <input type="number" name="snaga_do" placeholder="npr. 150"
                   value="<?= htmlspecialchars($filter_snaga_do) ?>" min="0">
        </div>

        <!-- Sacuvaj sort parametar kroz filter -->
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort_kljuc) ?>">

        <div class="filter-grupa filter-dugme">
            <label>&nbsp;</label>
            <button type="submit" class="btn btn-primarno">🔍 Filtriraj</button>
        </div>

        <?php if (!empty(array_filter([$filter_brend, $filter_gorivo, $filter_god_od, $filter_god_do, $filter_cena_od, $filter_cena_do, $filter_zap_do, $filter_snaga_do]))): ?>
        <div class="filter-grupa filter-dugme">
            <label>&nbsp;</label>
            <a href="oglasi.php" class="btn btn-sekundarno">✕ Poništi filtere</a>
        </div>
        <?php endif; ?>

    </form>
</section>

<!-- ===== LISTA OGLASA ===== -->
<section class="sekcija">
    <div class="kontejner">

        <!-- Sort bar -->
        <div class="sort-bar">
            <div class="sort-bar-levo">
                Pronađeno <strong><?= $ukupno_oglasa ?></strong> oglasa
                <?php if ($ukupno_strana > 1): ?>
                    · Stranica <strong><?= $trenutna_strana ?></strong> od <strong><?= $ukupno_strana ?></strong>
                <?php endif; ?>
            </div>
            <div class="sort-bar-desno">
                <label for="sortSelect">Sortiraj po:</label>
                <select id="sortSelect" onchange="promeniSort(this.value)">
                    <option value="najnoviji"          <?= $sort_kljuc==='najnoviji'           ? 'selected':'' ?>>Najnoviji</option>
                    <option value="cena_rastuce"       <?= $sort_kljuc==='cena_rastuce'        ? 'selected':'' ?>>Cena ↑</option>
                    <option value="cena_opadajuce"     <?= $sort_kljuc==='cena_opadajuce'      ? 'selected':'' ?>>Cena ↓</option>
                    <option value="godiste_rastuce"    <?= $sort_kljuc==='godiste_rastuce'     ? 'selected':'' ?>>Godište ↑</option>
                    <option value="godiste_opadajuce"  <?= $sort_kljuc==='godiste_opadajuce'   ? 'selected':'' ?>>Godište ↓</option>
                    <option value="km_rastuce"         <?= $sort_kljuc==='km_rastuce'          ? 'selected':'' ?>>Kilometraža ↑</option>
                    <option value="km_opadajuce"       <?= $sort_kljuc==='km_opadajuce'        ? 'selected':'' ?>>Kilometraža ↓</option>
                </select>
            </div>
        </div>

        <!-- Mreza oglasa -->
        <?php if (empty($oglasi)): ?>
            <div class="nema-oglasa">
                <div class="ikona">🔍</div>
                <h3>Nema oglasa koji odgovaraju pretrazi</h3>
                <p>Pokušajte sa drugačijim filterima ili <a href="oglasi.php">pogledajte sve oglase</a>.</p>
            </div>
        <?php else: ?>
            <div class="mreza-oglasa">
                <?php foreach ($oglasi as $auto): ?>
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
                                    <span class="kartica-tag badge badge-crveno">⚠️ Oštećen</span>
                                <?php else: ?>
                                    <span class="kartica-tag badge badge-zeleno">✓ Neoštećen</span>
                                <?php endif; ?>
                            </div>
                            <a href="oglas.php?id=<?= $auto['id'] ?>" class="btn btn-primarno btn-pun">
                                Pogledaj oglas
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ===== PAGINACIJA ===== -->
            <?php if ($ukupno_strana > 1): ?>
                <div class="paginacija">
                    <?php if ($trenutna_strana > 1): ?>
                        <a href="?<?= get_params_bez(['stranica']) ?>&stranica=<?= $trenutna_strana - 1 ?>">← Prethodna</a>
                    <?php endif; ?>

                    <?php
                    // Prikazujemo max 5 strana oko trenutne
                    $od = max(1, $trenutna_strana - 2);
                    $do = min($ukupno_strana, $trenutna_strana + 2);
                    if ($od > 1): ?>
                        <a href="?<?= get_params_bez(['stranica']) ?>&stranica=1">1</a>
                        <?php if ($od > 2): ?><span>…</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($i = $od; $i <= $do; $i++): ?>
                        <?php if ($i === $trenutna_strana): ?>
                            <span class="aktivna-strana"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?<?= get_params_bez(['stranica']) ?>&stranica=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($do < $ukupno_strana): ?>
                        <?php if ($do < $ukupno_strana - 1): ?><span>…</span><?php endif; ?>
                        <a href="?<?= get_params_bez(['stranica']) ?>&stranica=<?= $ukupno_strana ?>"><?= $ukupno_strana ?></a>
                    <?php endif; ?>

                    <?php if ($trenutna_strana < $ukupno_strana): ?>
                        <a href="?<?= get_params_bez(['stranica']) ?>&stranica=<?= $trenutna_strana + 1 ?>">Sledeća →</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<footer>
    <div class="footer-dno" style="max-width:1200px;margin:0 auto;text-align:center;padding:20px;">
        <p style="color:rgba(255,255,255,0.6); font-size:0.85rem;">
            &copy; <?= date('Y') ?> Toskicev Oglasnik. Školski projekat.
        </p>
    </div>
</footer>

<script src="script.js"></script>
<script>
// Menja sort i podnosi formu
function promeniSort(vrednost) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', vrednost);
    url.searchParams.delete('stranica'); // Reset na prvu stranicu pri sortiranju
    window.location.href = url.toString();
}
</script>
</body>
</html>
