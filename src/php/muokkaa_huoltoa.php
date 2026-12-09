<?php
require_once "../db.php";

$virhe = "";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// Haetaan muokattava huolto
$stmt = $yhteys->prepare(
    "SELECT * FROM huollot WHERE huolto_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$tulos = $stmt->get_result();
$huolto = $tulos->fetch_assoc();

$stmt->close();

// Haetaan ajoneuvot pudotusvalikkoa varten
$ajoneuvot = $yhteys->query(
    "SELECT auto_id, merkki, malli, reknro
     FROM ajoneuvot
     ORDER BY merkki, malli"
);

// Alustetaan lomakkeen tiedot
if ($huolto) {
    $auto_id = $huolto["auto_id"];
    $paivamaara = $huolto["paivamaara"];
    $kilometrimaara = $huolto["kilometrimaara"];
    $huollon_nimi = $huolto["huollon_nimi"];
    $kuvaus = $huolto["kuvaus"];
    $hinta = $huolto["hinta"];
}

// Käsitellään lomakkeen lähetys
if ($_SERVER["REQUEST_METHOD"] === "POST" && $huolto) {

    $id = (int) $_POST["id"];
    $auto_id = (int) ($_POST["auto_id"] ?? 0);
    $paivamaara = trim($_POST["paivamaara"] ?? "");
    $kilometrimaara = trim($_POST["kilometrimaara"] ?? "");
    $huollon_nimi = trim($_POST["huollon_nimi"] ?? "");
    $kuvaus = trim($_POST["kuvaus"] ?? "");
    $hinta = trim($_POST["hinta"] ?? "");

    // Tarkistetaan pakolliset kentät
    if (
        $auto_id <= 0 ||
        $paivamaara === "" ||
        $kilometrimaara === "" ||
        $huollon_nimi === ""
    ) {
        $virhe = "Täytä kaikki pakolliset kentät.";

    } elseif (!ctype_digit($kilometrimaara)) {
        $virhe = "Kilometrimäärän pitää olla numero.";

    } elseif ($hinta !== "" && (!is_numeric($hinta) || $hinta < 0)) {
        $virhe = "Tarkista huollon hinta.";

    } else {

        // Tyhjä hinta tallennetaan nollana
        if ($hinta === "") {
            $hinta = 0;
        } else {
            $hinta = (float) $hinta;
        }

        // Päivitetään huollon tiedot
        $sql = "UPDATE huollot SET
                auto_id = ?,
                paivamaara = ?,
                kilometrimaara = ?,
                huollon_nimi = ?,
                kuvaus = ?,
                hinta = ?
                WHERE huolto_id = ?";

        $stmt = $yhteys->prepare($sql);

        $stmt->bind_param(
            "isissdi",
            $auto_id,
            $paivamaara,
            $kilometrimaara,
            $huollon_nimi,
            $kuvaus,
            $hinta,
            $id
        );

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: katsele_huoltoja.php?viesti=huolto_muokattu");
            exit();

        } else {
            $virhe = "Huollon päivittäminen epäonnistui: " . $stmt->error;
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
    <title>Muokkaa huoltoa</title>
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
        <p class="eyebrow">HUOLLOT</p>
        <h1>Muokkaa huollon tietoja</h1>
        <?php if ($virhe !== "") { ?>
            <div class="virhe">
                <?php echo htmlspecialchars($virhe); ?>
            </div>
        <?php } ?>
        <?php if ($huolto) { ?>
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
                <label for="paivamaara">Huollon päivämäärä:</label>

                <input type="date"
                       id="paivamaara"
                       name="paivamaara"
                       value="<?php echo htmlspecialchars($paivamaara); ?>"
                       required>

                <label for="kilometrimaara">Kilometrimäärä:</label>

                <input type="number"
                       id="kilometrimaara"
                       name="kilometrimaara"
                       min="0"
                       value="<?php echo htmlspecialchars($kilometrimaara); ?>"
                       required>

                <label for="huollon_nimi">Huollon nimi:</label>

                <input type="text"
                       id="huollon_nimi"
                       name="huollon_nimi"
                       value="<?php echo htmlspecialchars($huollon_nimi); ?>"
                       required>

                <label for="kuvaus">Kuvaus:</label>

                <textarea id="kuvaus"
                          name="kuvaus"><?php
                    echo htmlspecialchars($kuvaus ?? '');
                ?></textarea>

                <label for="hinta">Hinta (€):</label>

                <input type="number"
                       id="hinta"
                       name="hinta"
                       step="0.01"
                       min="0"
                       value="<?php echo htmlspecialchars($hinta); ?>">

                <button type="submit">Tallenna muutokset</button>
            </form>
        <?php } else { ?>
            <p>Huoltoa ei löytynyt.</p>
        <?php } ?>
        <p>
            <a href="katsele_huoltoja.php">
                ← Takaisin huoltoihin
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
