<?php
require_once "../db.php";

$virhe = "";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// Haetaan muokattava katsastus
$stmt = $yhteys->prepare(
    "SELECT * FROM katsastukset WHERE katsastus_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$tulos = $stmt->get_result();
$katsastus = $tulos->fetch_assoc();

$stmt->close();

// Haetaan ajoneuvot pudotusvalikkoa varten
$ajoneuvot = $yhteys->query(
    "SELECT auto_id, merkki, malli, reknro
     FROM ajoneuvot
     ORDER BY merkki, malli"
);

// Alustetaan lomakkeen tiedot
if ($katsastus) {
    $auto_id = $katsastus["auto_id"];
    $katsastuspaiva = $katsastus["katsastuspaiva"];
    $seuraava_katsastus = $katsastus["seuraava_katsastus"];
    $huomautukset = $katsastus["huomautukset"];
}

// Käsitellään lomakkeen lähetys
if ($_SERVER["REQUEST_METHOD"] === "POST" && $katsastus) {

    $id = (int) $_POST["id"];
    $auto_id = (int) ($_POST["auto_id"] ?? 0);
    $katsastuspaiva = trim($_POST["katsastuspaiva"] ?? "");
    $seuraava_katsastus = trim($_POST["seuraava_katsastus"] ?? "");
    $huomautukset = trim($_POST["huomautukset"] ?? "");

    // Tarkistetaan pakolliset kentät
    if ($auto_id <= 0 || $katsastuspaiva === "") {
        $virhe = "Täytä kaikki pakolliset kentät.";

    } elseif (
        $seuraava_katsastus !== "" &&
        $seuraava_katsastus < $katsastuspaiva
    ) {
        $virhe = "Seuraavan katsastuksen päivämäärä ei voi olla ennen katsastuspäivää.";

    } else {

        // Tyhjät vapaaehtoiset tiedot tallennetaan NULL-arvoina
        $seuraava_katsastus =
            ($seuraava_katsastus === "") ? null : $seuraava_katsastus;

        $huomautukset =
            ($huomautukset === "") ? null : $huomautukset;

        // Päivitetään katsastuksen tiedot
        $sql = "UPDATE katsastukset SET
                auto_id = ?,
                katsastuspaiva = ?,
                seuraava_katsastus = ?,
                huomautukset = ?
                WHERE katsastus_id = ?";

        $stmt = $yhteys->prepare($sql);

        $stmt->bind_param(
            "isssi",
            $auto_id,
            $katsastuspaiva,
            $seuraava_katsastus,
            $huomautukset,
            $id
        );

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: katsele_katsastuksia.php?viesti=katsastus_muokattu");
            exit();

        } else {
            $virhe = "Katsastuksen päivittäminen epäonnistui: " . $stmt->error;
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
    <title>Muokkaa katsastusta</title>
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
        <a href="lisaa_katsastus.php">Lisää katsastus</a>
    </nav>
</header>

<main>
    <div class="content-container">
        <p class="eyebrow">KATSASTUKSET</p>
        <h1>Muokkaa katsastuksen tietoja</h1>
        <?php if ($virhe !== "") { ?>
            <div class="virhe">
                <?php echo htmlspecialchars($virhe); ?>
            </div>
        <?php } ?>
        <?php if ($katsastus) { ?>
            <form method="POST">
                <input type="hidden" name="id"
                       value="<?php echo (int) $id; ?>">
                <label for="auto_id">Ajoneuvo:</label>
                <select id="auto_id" name="auto_id" required>
                    <option value="">Valitse ajoneuvo</option>
                    <?php while ($rivi = $ajoneuvot->fetch_assoc()) { ?>
                        <option
                            value="<?php echo (int) $rivi["auto_id"]; ?>"
                            <?php echo $auto_id == $rivi["auto_id"] ? "selected" : ""; ?>>
                            <?php
                            echo htmlspecialchars(
                                $rivi["merkki"] . " " .
                                ($rivi["malli"] ?? "") . " (" .
                                $rivi["reknro"] . ")"
                            );
                            ?>
                        </option>
                    <?php } ?>
                </select>
                <label for="katsastuspaiva">Katsastuspäivä:</label>
                <input type="date"
                       id="katsastuspaiva"
                       name="katsastuspaiva"
                       value="<?php echo htmlspecialchars($katsastuspaiva); ?>"
                       required>

                <label for="seuraava_katsastus">Seuraava katsastus:</label>
                <input type="date"
                       id="seuraava_katsastus"
                       name="seuraava_katsastus"
                       value="<?php echo htmlspecialchars($seuraava_katsastus ?? ''); ?>">

                <label for="huomautukset">Huomautukset:</label>
                <textarea id="huomautukset"
                          name="huomautukset"><?php
                    echo htmlspecialchars($huomautukset ?? '');
                ?></textarea>

                <button type="submit">Tallenna muutokset</button>
            </form>
        <?php } else { ?>
            <p>Katsastusta ei löytynyt.</p>
        <?php } ?>
        <p>
            <a href="katsele_katsastuksia.php">
                ← Takaisin katsastuksiin
            </a>
        </p>
    </div>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
