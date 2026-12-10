<?php
require_once "../db.php";

// Haetaan ajoneuvot ja niiden seuraavat katsastukset
$sql = "SELECT
            ajoneuvot.*,
            MIN(katsastukset.seuraava_katsastus) AS seuraava_katsastus
        FROM ajoneuvot
        LEFT JOIN katsastukset
            ON ajoneuvot.auto_id = katsastukset.auto_id
            AND katsastukset.seuraava_katsastus >= CURDATE()
        GROUP BY ajoneuvot.auto_id
        ORDER BY ajoneuvot.auto_id DESC";

$tulos = $yhteys->query($sql);

// Haetaan mahdollinen viesti
$viesti = $_GET["viesti"] ?? "";
?>

<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajoneuvosi</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<header class="site-header">
    <a href="../index.php" class="logo">Huollot</a>
    <nav>
        <a href="../index.php">Etusivu</a>
        <a href="katsele_ajoneuvoja.php" class="active">Ajoneuvot</a>
        <a href="lisaa_ajoneuvo.php">Lisää ajoneuvo</a>
        <a href="katsele_huoltoja.php">Huollot</a>
        <a href="lisaa_huolto.php">Lisää huolto</a>
        <a href="katsele_katsastuksia.php">Katsastukset</a>
        <a href="lisaa_katsastus.php">Lisää katsastus</a>
    </nav>
</header>

<main class="content-container">
    <p class="eyebrow">AJONEUVOT</p>
    <h1>Ajoneuvojen hallinta</h1>
    <?php if ($viesti === "ajoneuvo_poistettu") { ?>
        <p class="viesti onnistuminen">
            Ajoneuvo poistettiin onnistuneesti.
        </p>
    <?php } elseif ($viesti === "ajoneuvolla_tapahtumia") { ?>
        <p class="viesti virhe">
            Ajoneuvoa ei voi poistaa, koska siihen liittyy huoltoja tai katsastuksia.
        </p>
    <?php } elseif ($viesti === "ajoneuvo_ei_loytynyt") { ?>
        <p class="viesti virhe">
            Ajoneuvoa ei löytynyt.
        </p>
    <?php } ?>
    <div class="table-container">
        <table>
            <tr>
                <th>Ajoneuvotyyppi</th>
                <th>Rekisterinumero</th>
                <th>Merkki</th>
                <th>Malli</th>
                <th>Vuosimalli</th>
                <th>Kilometrimäärä</th>
                <th>Seuraava katsastus</th>
                <th>Lisätiedot</th>
                <th>Toiminnot</th>
            </tr>
            <?php if ($tulos->num_rows > 0) { ?>
                <?php while ($rivi = $tulos->fetch_assoc()) { ?>
                    <tr>
                        <td><?php echo htmlspecialchars($rivi['ajoneuvotyyppi']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['merkki']); ?></td>
                        <td><?php echo htmlspecialchars($rivi['malli'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($rivi['vuosimalli'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($rivi['kilometrimaara']); ?> km</td>
                        <td><?php
                            if ($rivi['seuraava_katsastus']) {
                                echo date("d.m.Y", strtotime($rivi['seuraava_katsastus']));
                            } else {
                                echo "Ei tulevaa katsastusta";}?></td>
                        <td><?php echo htmlspecialchars($rivi['lisatiedot']); ?></td>
                        <td>
                            <div class="toiminnot">
                                <a href="muokkaa_ajoneuvoa.php?id=<?php echo (int) $rivi['auto_id']; ?>"
                                   class="btn-muokkaa">Muokkaa</a>
                                <form method="POST" action="poista_ajoneuvo.php"
                                      onsubmit="return confirm('Haluatko varmasti poistaa tämän ajoneuvon?');">
                                    <input type="hidden" name="auto_id"
                                           value="<?php echo (int) $rivi['auto_id']; ?>">
                                    <button type="submit">Poista</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="9">Ajoneuvoja ei ole vielä lisätty.</td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <p><a href="lisaa_ajoneuvo.php">+ Lisää uusi ajoneuvo</a></p>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>