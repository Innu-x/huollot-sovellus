<?php
require_once "../db.php";

// Haetaan huollot ja niihin liittyvien ajoneuvojen tiedot
$sql = "SELECT huollot.*, ajoneuvot.merkki, ajoneuvot.malli,
        ajoneuvot.reknro
        FROM huollot
        INNER JOIN ajoneuvot ON huollot.auto_id = ajoneuvot.auto_id
        ORDER BY huollot.paivamaara DESC";

$tulos = $yhteys->query($sql);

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
    <?php if ($viesti === "huolto_poistettu") { ?>
        <p class="viesti onnistuminen">
            Huolto poistettiin onnistuneesti.
        </p>
    <?php } elseif ($viesti === "huolto_ei_loytynyt") { ?>
        <p class="viesti virhe">
            Huoltoa ei löytynyt.
        </p>
    <?php } ?>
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
                <th>Toiminnot</th>
            </tr>
            <?php if ($tulos->num_rows > 0) { ?>
                <?php while ($rivi = $tulos->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rivi['paivamaara']); ?></td>
                        <td>
                            <?php
                            echo htmlspecialchars(
                                $rivi['merkki'] . " " . ($rivi['malli'] ?? '')
                            );
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['kilometrimaara']); ?> km</td>
                        <td><?php echo htmlspecialchars($rivi['huollon_nimi']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['kuvaus'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($rivi['hinta']); ?> €</td>
                        <td>
                            <div class="huoltojen-toiminnot">
                                <a href="muokkaa_huoltoa.php?id=<?php echo (int) $rivi['huolto_id']; ?>"
                                   class="btn-muokkaa">Muokkaa</a>
                                <form method="POST" action="poista_huolto.php"
                                      onsubmit="return confirm('Haluatko varmasti poistaa tämän huollon?');">
                                    <input type="hidden" name="huolto_id"
                                           value="<?php echo (int) $rivi['huolto_id']; ?>">
                                    <button type="submit">Poista</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="8">Huoltoja ei ole vielä lisätty.</td>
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
