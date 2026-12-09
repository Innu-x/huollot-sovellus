<?php
require_once "../db.php";

$virhe = "";

$auto_id = "";
$katsastuspaiva = "";
$seuraava_katsastus = "";
$kilometrimaara = "";
$huomautukset = "";

// Haetaan ajoneuvot pudotusvalikkoa varten
$sql = "SELECT auto_id, merkki, malli, reknro
        FROM ajoneuvot
        ORDER BY merkki, malli";

$ajoneuvot = $yhteys->query($sql);

// Käsitellään lomakkeen lähetys
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $auto_id = trim($_POST["auto_id"] ?? "");
    $katsastuspaiva = trim($_POST["katsastuspaiva"] ?? "");
    $seuraava_katsastus = trim($_POST["seuraava_katsastus"] ?? "");
    $kilometrimaara = trim($_POST["kilometrimaara"] ?? "");
    $huomautukset = trim($_POST["huomautukset"] ?? "");
    
    // Tarkistetaan tiedot
    if (
        $auto_id === "" ||
        $katsastuspaiva === "" ||
        $seuraava_katsastus === "" ||
        $kilometrimaara === ""
    ) {
        $virhe = "Täytä kaikki pakolliset kentät.";

    } elseif ($seuraava_katsastus < $katsastuspaiva) {
        $virhe = "Seuraava katsastus ei voi olla ennen katsastuspäivää.";

    } elseif (!ctype_digit($kilometrimaara)) {
        $virhe = "Kilometrimäärän pitää olla numero.";

        } else {

        // Tallennetaan katsastus tietokantaan
        $sql = "INSERT INTO katsastukset
                (auto_id, katsastuspaiva, seuraava_katsastus,
                kilometrimaara, huomautukset)
                VALUES (?, ?, ?, ?, ?)";

        $stmt = $yhteys->prepare($sql);

        $stmt->bind_param(
            "issis",
            $auto_id,
            $katsastuspaiva,
            $seuraava_katsastus,
            $kilometrimaara,
            $huomautukset
        );

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: katsele_katsastuksia.php?viesti=katsastus_lisatty");
            exit();

        } else {
            $virhe = "Katsastuksen lisääminen epäonnistui: " . $stmt->error;
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lisää katsastus</title>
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
        <a href="katsele_katsastuksia.php">Katsastukset</a>
        <a href="lisaa_katsastus.php" class="active">Lisää katsastus</a>
</header>

<main>
    <div class="content-container">
        <p class="eyebrow">Katsastukset</p>
        <h1>Lisää uusi katsastus</h1>
        <p>Syötä ajoneuvon katsastustiedot.</p>
        <?php if ($virhe !== "") { ?>
            <div class="virhe">
                <?php echo htmlspecialchars($virhe); ?>
            </div>
        <?php } ?>
        <?php if ($ajoneuvot->num_rows > 0) { ?>
            <form method="POST">
                <label for="auto_id">Ajoneuvo:</label>
                <select id="auto_id" name="auto_id" required>
                    <option value="">Valitse ajoneuvo</option>
                    <?php while ($ajoneuvo = $ajoneuvot->fetch_assoc()) { ?>
                        <option
                            value="<?php echo $ajoneuvo["auto_id"]; ?>"
                            <?php echo ($auto_id == $ajoneuvo["auto_id"]) ? "selected" : ""; ?>
                        >
                            <?php
                            echo htmlspecialchars(
                                $ajoneuvo["merkki"] . " " .
                                $ajoneuvo["malli"] . " (" .
                                $ajoneuvo["reknro"] . ")"
                            );
                            ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="katsastuspaiva">Katsastuspäivämäärä:</label>
                <input type="date"
                       id="katsastuspaiva"
                       name="katsastuspaiva"
                       value="<?php echo htmlspecialchars($katsastuspaiva); ?>"
                       required>

                <label for="seuraava_katsastus">Seuraava katsastus:</label>
                <input type="date"
                       id="seuraava_katsastus"
                       name="seuraava_katsastus"
                       value="<?php echo htmlspecialchars($seuraava_katsastus); ?>"
                       required>

                <label for="kilometrimaara">Kilometrimäärä:</label>
                <input type="number"
                       id="kilometrimaara"
                       name="kilometrimaara"
                       min="0"
                       value="<?php echo htmlspecialchars($kilometrimaara); ?>"
                       required>

                <label for="huomautukset">Huomautukset:</label>
                <textarea id="huomautukset"
                          name="huomautukset"><?php
                    echo htmlspecialchars($huomautukset);
                ?></textarea>

                <button type="submit">Lisää katsastus</button>
            </form>
        <?php } else { ?>
            <p>Et ole vielä lisännyt yhtään ajoneuvoa.</p>
            <a href="lisaa_ajoneuvo.php">Lisää ensin ajoneuvo</a>
        <?php } ?>
        <p>
            <a href="katsele_katsastuksia.php">
                ← Takaisin katsastusten listaukseen
            </a>
        </p>
    </div>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi katsastukset</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
