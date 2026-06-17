<?php
// =============================================
// NAVIGACIJA — ukljucuje se na svaku stranicu
// =============================================
$trenutna_strana = basename($_SERVER['PHP_SELF']);
?>
<nav>
    <div class="nav-kontejner">

        <a href="index.php" class="nav-logo">
            🚗 Toskicev <span>Oglasnik</span>
        </a>

        <div class="hamburger" id="hamburger" onclick="toggleMeni()">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <ul class="nav-linkovi" id="navMeni">
            <li>
                <a href="index.php" class="<?= $trenutna_strana === 'index.php' ? 'aktivan' : '' ?>">
                    Početna
                </a>
            </li>
            <li>
                <a href="oglasi.php" class="<?= $trenutna_strana === 'oglasi.php' ? 'aktivan' : '' ?>">
                    Oglasi
                </a>
            </li>
            <li>
                <a href="dodaj-oglas.php"
                   class="btn-nav-dodaj <?= $trenutna_strana === 'dodaj-oglas.php' ? 'aktivan' : '' ?>">
                    + Dodaj oglas
                </a>
            </li>
            <li>
                <a href="profil.php" class="<?= $trenutna_strana === 'profil.php' ? 'aktivan' : '' ?>">
                    👤 <?= htmlspecialchars($_SESSION['username']) ?>
                </a>
            </li>
            <li>
                <a href="odjava.php">Odjava</a>
            </li>
        </ul>

    </div>
</nav>
