<?php
require_once "../db.php";

// Haetaan huollot ja niihin liittyvien ajoneuvojen tiedot
$sql = "SELECT huollot.*, ajoneuvot.merkki, ajoneuvot.malli,
        ajoneuvot.reknro
        FROM huollot
        INNER JOIN ajoneuvot ON huollot.auto_id = ajoneuvot.auto_id
        ORDER BY huollot.paivamaara DESC";

$tulos = $yhteys->query($sql);

// Haetaan ajoneuvojen huoltokustannukset
$sql = "SELECT
            ajoneuvot.auto_id,
            ajoneuvot.merkki,
            ajoneuvot.malli,
            ajoneuvot.reknro,
            COALESCE(SUM(huollot.hinta), 0) AS huoltokustannukset
        FROM ajoneuvot
        LEFT JOIN huollot
            ON ajoneuvot.auto_id = huollot.auto_id
        GROUP BY
            ajoneuvot.auto_id,
            ajoneuvot.merkki,
            ajoneuvot.malli,
            ajoneuvot.reknro
        ORDER BY ajoneuvot.merkki ASC";

$huoltokustannukset = $yhteys->query($sql);

// Haetaan kaikki huoltoihin liittyvät kuvat
$sql = "SELECT huolto_id, tiedostopolku
        FROM huollon_kuvat
        ORDER BY kuva_id ASC";

$kuvatulos = $yhteys->query($sql);

// Ryhmitellään kuvat huoltotapahtuman mukaan
$huollonKuvat = [];

while ($kuva = $kuvatulos->fetch_assoc()) {
    $huollonKuvat[$kuva["huolto_id"]][] = $kuva["tiedostopolku"];
}

// Haetaan mahdollinen viesti
$viesti = $_GET["viesti"] ?? "";
?>

<!DOCTYPE html>
<html lang="fi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajoneuvosi huollot</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<header class="site-header">
    <a href="../index.php" class="logo">Huollot</a>
    <nav>
        <a href="../index.php">Etusivu</a>
        <a href="katsele_ajoneuvoja.php">Ajoneuvot</a>
        <a href="lisaa_ajoneuvo.php">Lisää ajoneuvo</a>
        <a href="katsele_huoltoja.php" class="active">Huollot</a>
        <a href="lisaa_huolto.php">Lisää huolto</a>
        <a href="katsele_katsastuksia.php">Katsastukset</a>
        <a href="lisaa_katsastus.php">Lisää katsastus</a>
    </nav>
</header>

<main class="content-container">
    <p class="eyebrow">HUOLLOT</p>
    <h1>Huoltojen hallinta</h1>
    <p>Hallitse ajoneuvojesi huoltohistoriaa.</p>
    <h2>Ajoneuvojen huoltokustannukset</h2>
    <div class="table-container">
        <table>
            <tr>
                <th>Ajoneuvo</th>
                <th>Rekisterinumero</th>
                <th>Huoltokustannukset</th>
            </tr>
            <?php while ($rivi = $huoltokustannukset->fetch_assoc()): ?>
                <tr>
                    <td><?php echo htmlspecialchars($rivi['merkki'] . " " . $rivi['malli']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                    <td><?php echo number_format($rivi['huoltokustannukset'],2,',',' '); ?> €</td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
    <?php if ($viesti === "huolto_poistettu") { ?>
        <p class="viesti onnistuminen">
            Huolto poistettiin onnistuneesti.
        </p>
    <?php } elseif ($viesti === "huolto_ei_loytynyt") { ?>
        <p class="viesti virhe">
            Huoltoa ei löytynyt.
        </p>
    <?php } ?>
    <h2>Huoltohistoria</h2>
    <div class="table-container">
        <table>
            <tr>
                <th>Päivämäärä</th>
                <th>Ajoneuvo</th>
                <th>Rekisterinumero</th>
                <th>Kilometrimäärä</th>
                <th>Huolto</th>
                <th>Kuvaus</th>
                <th>Hinta</th>
                <th>Kuittikuvat</th>
                <th>Toiminnot</th>
            </tr>
            <?php if ($tulos->num_rows > 0) { ?>
                <?php while ($rivi = $tulos->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo date("d.m.Y",strtotime($rivi['paivamaara'])); ?></td>
                        <td><?php echo htmlspecialchars($rivi['merkki'] . " " .($rivi['malli'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['kilometrimaara']); ?> km</td>
                        <td><?php echo htmlspecialchars($rivi['huollon_nimi']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['kuvaus'] ?? '' ); ?></td>
                        <td><?php echo htmlspecialchars($rivi['hinta']); ?> €</td>
                        <td>
                            <?php
                            $huolto_id = $rivi['huolto_id'];
                            if (isset($huollonKuvat[$huolto_id])) {
                                foreach ($huollonKuvat[$huolto_id] as $polku) {
                                    $kuvanOsoite = "../" . $polku;
                            ?>
                                <a href="<?php echo htmlspecialchars($kuvanOsoite); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer">
                                    <img
                                        src="<?php echo htmlspecialchars($kuvanOsoite); ?>"
                                        alt="Huollon kuittikuva"
                                        style="width: 65px; height: 65px; object-fit: cover; border-radius: 6px; margin: 3px;">
                                </a>
                            <?php } } else {echo "–";}?>
                        </td>
                        <td>
                            <div class="toiminnot">
                                <a href="muokkaa_huoltoa.php?id=<?php echo (int) $rivi['huolto_id']; ?>"
                                   class="btn-muokkaa">Muokkaa </a>
                                <form method="POST"
                                      action="poista_huolto.php"
                                      onsubmit="return confirm('Haluatko varmasti poistaa tämän huollon?');">
                                    <input type="hidden"
                                           name="huolto_id"
                                           value="<?php echo (int) $rivi['huolto_id']; ?>">
                                    <button type="submit">Poista</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="9">Huoltoja ei ole vielä lisätty.</td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <p><a href="lisaa_huolto.php">+ Lisää uusi huolto</a></p>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
