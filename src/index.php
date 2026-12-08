<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajoneuvosi huollot</title>
    <escape><link rel="stylesheet" href="../style.css"></escape>
</head>
<body>

    <header class="site-header">
        <a href="index.php" class="logo">Huollot</a>

        <nav>
            <a href="index.php" class="active">Etusivu</a>
            <a href="php/katsele_ajoneuvoja.php">Ajoneuvot</a>
            <a href="php/lisaa_ajoneuvo.php">Lisää ajoneuvo</a>
            <a href="php/katsele_huoltoja.php">Huollot</a>
            <a href="php/lisaa_huolto.php">Lisää huolto</a>
            <a href="php/katsele_katsastuksia.php">Katsastukset</a>
            <a href="php/lisaa_katsastus.php">Lisää katsastus</a>
        </nav>
    </header>

    <main class="home-page">
    
        <section class="hero">
            <div class="hero-content">
                <p class="eyebrow">AJONEUVON HUOLLOT</p>

                <h1>Ajoneuvosi huollot ja katsastukset yhdessä paikassa.</h1>
            </div>

            <div class="hero-background">
            </div>
        </section>

        <section class="quick-links">
            <div class="section-heading">
                <p class="eyebrow">HALLINTA</p>
                <h2>Mitä haluat tehdä?</h2>
                <p>Valitse alta toiminto ja jatka.</p>
            </div>

            <div class="action-grid">

                <a href="php/katsele_ajoneuvoja.php" class="action-card">
                    <span class="card-number">01</span>
                    <span class="card-icon">🚘 🏍️</span>
                    <h3>Ajoneuvot</h3>
                    <p>Tarkastele ajoneuvojasi.</p>
                    <span class="card-link">Näytä ajoneuvot →</span>
                </a>

                <a href="php/lisaa_ajoneuvo.php" class="action-card">
                    <span class="card-number">02</span>
                    <span class="card-icon">＋</span>
                    <h3>Lisää ajoneuvo</h3>
                    <p>Lisää uusi ajoneuvo.</p>
                    <span class="card-link">Lisää ajoneuvo →</span>
                </a>

                <a href="php/katsele_huoltoja.php" class="action-card">
                    <span class="card-number">03</span>
                    <span class="card-icon">🔧</span>
                    <h3>Huollot</h3>
                    <p>Tarkastele huoltoja.</p>
                    <span class="card-link">Näytä huollot →</span>
                </a>

                <a href="php/lisaa_huolto.php" class="action-card">
                    <span class="card-number">04</span>
                    <span class="card-icon">＋</span>
                    <h3>Lisää huolto</h3>
                    <p>Tallenna uuden huollon tiedot.</p>
                    <span class="card-link">Lisää huolto →</span>
                </a>

                <a href="php/katsele_katsastuksia.php" class="action-card">
                    <span class="card-number">05</span>
                    <span class="card-icon">📋</span>
                    <h3>Katsastukset</h3>
                    <p>Tarkastele katsastuksia</p>
                    <span class="card-link">Näytä katsastukset →</span>
                </a>

                <a href="php/lisaa_katsastus.php" class="action-card">
                    <span class="card-number">06</span>
                    <span class="card-icon">📅</span>
                    <h3>Uusi katsastus</h3>
                    <p>Lisää ajoneuvolle uusi katsastus.</p>
                    <span class="card-link">Lisää katsastus →</span>
                </a>

                <a href="php/poista_ajoneuvo.php" class="action-card">
                    <span class="card-number">07</span>
                    <span class="card-icon">✕</span>
                    <h3>Poista ajoneuvo</h3>
                    <p>Poista vanha ajoneuvo.</p>
                    <span class="card-link">Hallitse ajoneuvoja →</span>
                </a>

            </div>
        </section>

    </main>

    <footer class="site-footer">
        <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
        <p>© Iina Hirvonen 2026</p>
    </footer>

</body>
</html>
