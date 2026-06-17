// =============================================
// TOSKICEV OGLASNIK — JavaScript
//
// Sadrzaj:
// 1. Brendovi i modeli automobila
// 2. Dinamicki dropdown za modele
// 3. Preview slika pre uploada
// 4. Potvrda brisanja oglasa
// 5. Hamburger meni (mobilni)
// =============================================


// ===== 1. BRENDOVI I MODELI =====
// Objekat koji za svaki brend cuva listu modela
const modeli = {
    'Audi':          ['A1', 'A3', 'A4', 'A5', 'A6', 'A7', 'A8', 'Q3', 'Q5', 'Q7'],
    'BMW':           ['Serija 1', 'Serija 2', 'Serija 3', 'Serija 4', 'Serija 5', 'Serija 7', 'X1', 'X3', 'X5', 'M3'],
    'Volkswagen':    ['Golf', 'Passat', 'Polo', 'Tiguan', 'Touareg', 'Jetta', 'T-Roc', 'Caddy', 'Sharan', 'Scirocco'],
    'Škoda':         ['Octavia', 'Fabia', 'Superb', 'Karoq', 'Kodiaq', 'Rapid', 'Scala', 'Kamiq', 'Yeti', 'Roomster'],
    'SEAT':          ['Ibiza', 'Leon', 'Arona', 'Ateca', 'Tarraco', 'Altea', 'Toledo', 'Cordoba', 'Mii', 'Exeo'],
    'Mercedes-Benz': ['A-Klasa', 'B-Klasa', 'C-Klasa', 'E-Klasa', 'S-Klasa', 'GLA', 'GLC', 'GLE', 'CLA', 'Sprinter'],
    'Renault':       ['Clio', 'Megane', 'Laguna', 'Scenic', 'Kangoo', 'Twingo', 'Captur', 'Duster', 'Symbol', 'Fluence'],
    'Peugeot':       ['206', '207', '208', '306', '307', '308', '407', '408', '2008', '3008'],
    'Citroën':       ['C1', 'C2', 'C3', 'C4', 'C5', 'Berlingo', 'Xsara', 'Picasso', 'DS3', 'Jumper'],
    'Fiat':          ['Punto', 'Bravo', 'Stilo', '500', 'Tipo', 'Doblo', 'Ducato', 'Panda', 'Linea', 'Sedici'],
    'Zastava':       ['101', '128', '750', 'Yugo', 'Skala', 'Florida', 'Koral', '1100', '1300', 'Pick-up'],
    'Mazda':         ['Mazda 2', 'Mazda 3', 'Mazda 5', 'Mazda 6', 'CX-3', 'CX-5', 'CX-7', 'MX-5', 'RX-8', '323'],
    'Toyota':        ['Yaris', 'Corolla', 'Avensis', 'Camry', 'RAV4', 'Land Cruiser', 'Auris', 'Prius', 'Hilux', 'Verso'],
    'Nissan':        ['Micra', 'Note', 'Juke', 'Qashqai', 'X-Trail', 'Navara', 'Almera', 'Primera', '370Z', 'Leaf'],
    'Ford':          ['Fiesta', 'Focus', 'Mondeo', 'Ka', 'Galaxy', 'Transit', 'Mustang', 'Explorer', 'Puma', 'Ranger'],
    'Isuzu':         ['D-Max', 'Trooper', 'Rodeo', 'Amigo', 'Ascender', 'MU-X', 'Bighorn', 'Axiom', 'Forward', 'VehiCROSS'],
    'Opel':          ['Astra', 'Corsa', 'Vectra', 'Zafira', 'Insignia', 'Mokka', 'Meriva', 'Kadett', 'Omega', 'Agila'],
    'Hyundai':       ['i10', 'i20', 'i30', 'i40', 'ix35', 'Tucson', 'Santa Fe', 'Sonata', 'Elantra', 'Accent'],
    'Kia':           ['Picanto', 'Rio', 'Ceed', 'Sportage', 'Sorento', 'Stinger', 'Soul', 'Stonic', 'Carnival', 'Cerato'],
    'Honda':         ['Jazz', 'Civic', 'Accord', 'CR-V', 'HR-V', 'FR-V', 'Legend', 'Stream', 'Insight', 'Element'],
    'Volvo':         ['S40', 'S60', 'S80', 'V40', 'V60', 'V70', 'XC40', 'XC60', 'XC90', 'C30'],
    'Jeep':          ['Wrangler', 'Cherokee', 'Grand Cherokee', 'Compass', 'Renegade', 'Patriot', 'Gladiator', 'Commander', 'Avenger', 'Meridian'],
    'Mitsubishi':    ['Lancer', 'Galant', 'Carisma', 'Colt', 'Eclipse', 'Outlander', 'Pajero', 'L200', 'ASX', 'Grandis'],
    'Suzuki':        ['Swift', 'Alto', 'Ignis', 'SX4', 'Grand Vitara', 'Jimny', 'Splash', 'Baleno', 'Vitara', 'Kizashi'],
    'Alfa Romeo':    ['147', '156', '159', 'Giulia', 'Giulietta', 'MiTo', 'Spider', 'GT', 'Stelvio', 'Brera'],
    'Dacia':         ['Logan', 'Sandero', 'Duster', 'Lodgy', 'Dokker', 'Spring', 'Jogger', '1304', 'Pick-up', 'Bigster'],
    'Chevrolet':     ['Spark', 'Aveo', 'Cruze', 'Malibu', 'Camaro', 'Corvette', 'Tahoe', 'Colorado', 'Silverado', 'Suburban'],
    'Subaru':        ['Impreza', 'Legacy', 'Forester', 'Outback', 'XV', 'BRZ', 'WRX', 'Levorg', 'Justy', 'Tribeca'],
    'Land Rover':    ['Discovery', 'Defender', 'Range Rover', 'Freelander', 'Range Rover Sport', 'Evoque', 'Discovery Sport', 'Velar', 'Series I', 'Series II'],
    'Porsche':       ['911', 'Boxster', 'Cayenne', 'Cayman', 'Panamera', 'Macan', 'Taycan', '718', 'Carrera GT', 'Spyder'],
    'Tesla':         ['Model S', 'Model 3', 'Model X', 'Model Y', 'Cybertruck', 'Roadster', 'Semi', 'Model 2', 'Plaid', 'Long Range']
};


// ===== 2. DINAMICKI DROPDOWN ZA MODELE =====
// Poziva se kada korisnik promeni marku automobila
function popuniModele(brend) {
    const modelSelect = document.getElementById('model');
    if (!modelSelect) return;

    // Brisemo sve postojece opcije
    modelSelect.innerHTML = '';

    if (!brend || !modeli[brend]) {
        // Ako nema brenda, pokazujemo poruku
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '— Prvo odaberite marku —';
        modelSelect.appendChild(opt);
        return;
    }

    // Dodajemo placeholder opciju
    const placeholder = document.createElement('option');
    placeholder.value = '';
    placeholder.textContent = '— Odaberite model —';
    modelSelect.appendChild(placeholder);

    // Dodajemo modele za izabrani brend
    modeli[brend].forEach(function(model) {
        const opt = document.createElement('option');
        opt.value = model;
        opt.textContent = model;
        modelSelect.appendChild(opt);
    });
}


// ===== 3. PREVIEW SLIKA PRE UPLOADA =====
// Pokazuje slike koje je korisnik izabrao pre slanja forme
function prikaziPreview(input) {
    const kontejner = document.getElementById('previewKontejner');
    if (!kontejner) return;

    // Brisemo stare previews
    kontejner.innerHTML = '';

    const fajlovi = Array.from(input.files);

    // Ogranicavamo na 15 slika
    const maxSlika = 15;
    if (fajlovi.length > maxSlika) {
        alert('Mozete otpremiti maksimalno ' + maxSlika + ' slika. Biće uzeto prvih ' + maxSlika + '.');
    }

    fajlovi.slice(0, maxSlika).forEach(function(fajl, i) {
        // Proveravamo da li je slika
        if (!fajl.type.startsWith('image/')) return;

        const reader = new FileReader();
        reader.onload = function(e) {
            // Kontejner za jednu sliku
            const wrap = document.createElement('div');
            wrap.className = 'preview-slika-kontejner';
            wrap.id = 'preview_' + i;

            // Slika
            const img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'preview-slika';
            img.alt = fajl.name;

            // Dugme za uklanjanje (samo vizuelno — ne uklanja iz input.files)
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'preview-ukloni';
            btn.innerHTML = '✕';
            btn.title = 'Ukloni iz prikaza';
            btn.onclick = function() {
                wrap.remove();
            };

            wrap.appendChild(img);
            wrap.appendChild(btn);
            kontejner.appendChild(wrap);
        };
        reader.readAsDataURL(fajl);
    });
}


// ===== 4. AUTO-KONVERZIJA kW ↔ KS =====
// Koeficijent: 1 kW = 1.3596 KS
const KW_U_KS = 1.3596;

document.addEventListener('DOMContentLoaded', function () {
    const poljeKw = document.getElementById('engine_power_kw');
    const poljeHp = document.getElementById('engine_power_hp');

    if (!poljeKw || !poljeHp) return; // Nismo na stranici sa ovim poljima

    // Kada korisnik unese kW → izracunaj KS
    poljeKw.addEventListener('input', function () {
        const kw = parseFloat(this.value);
        if (!isNaN(kw) && kw > 0) {
            poljeHp.value = Math.round(kw * KW_U_KS);
        } else {
            poljeHp.value = '';
        }
    });

    // Kada korisnik unese KS → izracunaj kW
    poljeHp.addEventListener('input', function () {
        const hp = parseFloat(this.value);
        if (!isNaN(hp) && hp > 0) {
            poljeKw.value = Math.round(hp / KW_U_KS);
        } else {
            poljeKw.value = '';
        }
    });
});


// ===== 4. POTVRDA BRISANJA =====
// Poziva se pre brisanja oglasa
function potvrdiBrisanje() {
    return confirm('Da li ste sigurni da zelite da obrisete ovaj oglas?\nOva akcija se ne moze ponistiti.');
}


// ===== 5. HAMBURGER MENI =====
// Otvara/zatvara navigaciju na mobilnim uredajima
function toggleMeni() {
    const meni       = document.getElementById('navMeni');
    const hamburger  = document.getElementById('hamburger');

    if (!meni) return;

    meni.classList.toggle('otvoren');

    // Animacija hamburger ikonice
    if (hamburger) {
        hamburger.classList.toggle('aktivan');
    }
}

// Zatvara meni kada se klikne van njega
document.addEventListener('click', function(e) {
    const meni      = document.getElementById('navMeni');
    const hamburger = document.getElementById('hamburger');

    if (!meni || !hamburger) return;

    // Ako klik nije na meni ili hamburger, zatvori
    if (!meni.contains(e.target) && !hamburger.contains(e.target)) {
        meni.classList.remove('otvoren');
        if (hamburger) hamburger.classList.remove('aktivan');
    }
});
