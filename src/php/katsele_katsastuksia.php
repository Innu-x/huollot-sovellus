<?php
require_once "../db.php";

// Haetaan katsastukset ja ajoneuvojen tiedot
$sql = "SELECT katsastukset.*, ajoneuvot.merkki,
        ajoneuvot.malli, ajoneuvot.reknro
        FROM katsastukset
        INNER JOIN ajoneuvot
        ON katsastukset.auto_id = ajoneuvot.auto_id
        ORDER BY katsastukset.katsastuspaiva DESC";

$tulos = $yhteys->query($sql);

// Haetaan mahdollinen viesti
$viesti = $_GET["viesti"] ?? "";
?>

<!DOCTYPE html>
<html lang="fi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajoneuvosi katsastukset</title>
    <link rel="stylesheet" href="../styles.css">
</head>
<body>

<header class="site-header">
    <a href="../index.php" class="logo">Huollot</a>
    <nav>
        <a href="../index.php">Etusivu</a>
        <a href="katsele_ajoneuvoja.php">Ajoneuvot</a>
        <a href="lisaa_ajoneuvo.php">Lisää ajoneuvo</a>
        <a href="katsele_huoltoja.php">Huollot</a>
        <a href="lisaa_huolto.php">Lisää huolto</a>
        <a href="katsele_katsastuksia.php" class="active">Katsastukset</a>
        <a href="lisaa_katsastus.php">Lisää katsastus</a>
    </nav>
</header>

<main class="content-container">
    <p class="eyebrow">KATSASTUKSET</p>
    <h1>Katsastusten hallinta</h1>
    <p>Tarkastele ajoneuvojesi katsastushistoriaa ja seuraavia katsastusajankohtia.</p>
    <?php if ($viesti === "katsastus_poistettu") { ?>
        <p class="viesti onnistuminen">
            Katsastus poistettiin onnistuneesti.
        </p>
    <?php } elseif ($viesti === "katsastus_ei_loytynyt") { ?>
        <p class="viesti virhe">
            Katsastusta ei löytynyt.
        </p>
    <?php } ?>
    <div class="table-container">
        <table>
            <tr>
                <th>Ajoneuvo</th>
                <th>Rekisterinumero</th>
                <th>Viimeisin katsastus</th>
                <th>Seuraava katsastus</th>
                <th>Kilometrit</th>
                <th>Huomiot</th>
                <th>Toiminnot</th>
            </tr>
            <?php if ($tulos->num_rows > 0) { ?>
                <?php while ($rivi = $tulos->fetch_assoc()) { ?>
                    <tr>
                        <td>
                            <?php
                            echo htmlspecialchars(
                                $rivi['merkki'] . " " . ($rivi['malli'] ?? '')
                            );
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($rivi['reknro']); ?></td>
                        <td><?php echo date("d.m.Y", strtotime($rivi['katsastuspaiva'])); ?></td>
                        <td><?php echo !empty($rivi['seuraava_katsastus']) ? date("d.m.Y", strtotime($rivi['seuraava_katsastus'])): '';?></td>
                        <td><?php echo htmlspecialchars($rivi['kilometrimaara'] ?? '');?> km</td>
                        <td><?php echo htmlspecialchars($rivi['huomautukset'] ?? '');?></td>
                        <td>
                            <div class="toiminnot">
                                <a href="muokkaa_katsastusta.php?id=<?php echo (int) $rivi['katsastus_id']; ?>"
                                   class="btn-muokkaa">Muokkaa</a>
                                <form method="POST" action="poista_katsastus.php"
                                      onsubmit="return confirm('Haluatko varmasti poistaa tämän katsastuksen?');">
                                    <input type="hidden" name="katsastus_id"
                                           value="<?php echo (int) $rivi['katsastus_id']; ?>">
                                    <button type="submit">Poista</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php } ?>
            <?php } else { ?>
                <tr>
                    <td colspan="7">Katsastuksia ei ole vielä lisätty.</td>
                </tr>
            <?php } ?>
        </table>
    </div>
    <p><a href="lisaa_katsastus.php">+ Lisää katsastus</a></p>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
