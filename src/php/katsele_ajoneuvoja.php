<?php
require_once "../db.php";

// Haetaan kaikki ajoneuvot tietokannasta
$sql = "SELECT * FROM ajoneuvot ORDER BY auto_id DESC";
$tulos = $yhteys->query($sql);
?>

<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajoneuvosi</title>
    <escape><link rel="stylesheet" href="../style.css"></escape>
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

<main>

    <p class="eyebrow">AJONEUVOT</p>
    <h1>Ajoneuvojen hallinta</h1>

    <label for="autohaku">Etsi ajoneuvoa:</label>
    <input type="text" id="autohaku" placeholder="Kirjoita hakusana...">

    <div class="table-container">
        <table>
            <tr>
                <th>Ajoneuvotyyppi</th>
                <th>Rekisterinumero</th>
                <th>Merkki</th>
                <th>Malli</th>
                <th>Vuosimalli</th>
                <th>Kilometrimäärä</th>
                <th>Toiminnot</th>
            </tr>

            <?php while ($rivi = $tulos->fetch_assoc()) { ?>

                <tr>
                    <td><?php echo htmlspecialchars($rivi['ajoneuvotyyppi']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['merkki']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['malli']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['vuosimalli']); ?></td>
                    <td><?php echo htmlspecialchars($rivi['kilometrimaara']); ?> km</td>

                    <td>
                        <div class="ajoneuvojen-toiminnot">
                            <a href="muokkaa_ajoneuvoa.php?id=<?php echo $rivi['auto_id']; ?>"
                               class="btn-muokkaa">Muokkaa</a>

                            <form method="POST" action="poista_ajoneuvo.php"
                                  onsubmit="return confirm('Haluatko varmasti poistaa tämän ajoneuvon?');">

                                <input type="hidden" name="poista_id"
                                       value="<?php echo $rivi['auto_id']; ?>">

                                <input type="submit" value="Poista">
                            </form>
                        </div>
                    </td>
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
