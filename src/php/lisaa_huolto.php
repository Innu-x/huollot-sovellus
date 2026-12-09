<?php
require_once "../db.php";

$virhe = "";

$auto_id = "";
$paivamaara = "";
$kilometrimaara = "";
$huollon_nimi = "";
$kuvaus = "";
$hinta = "";

// Haetaan ajoneuvot pudotusvalikkoa varten
$sql = "SELECT auto_id, merkki, malli, reknro
        FROM ajoneuvot
        ORDER BY merkki, malli";

$ajoneuvot = $yhteys->query($sql);

// Käsitellään lomakkeen lähetys
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $auto_id = trim($_POST["auto_id"] ?? "");
    $paivamaara = trim($_POST["paivamaara"] ?? "");
    $kilometrimaara = trim($_POST["kilometrimaara"] ?? "");
    $huollon_nimi = trim($_POST["huollon_nimi"] ?? "");
    $kuvaus = trim($_POST["kuvaus"] ?? "");
    $hinta = trim($_POST["hinta"] ?? "");

    // Tarkistetaan pakolliset tiedot
    if (
        $auto_id === "" ||
        $paivamaara === "" ||
        $kilometrimaara === "" ||
        $huollon_nimi === ""
    ) {
        $virhe = "Täytä kaikki pakolliset kentät.";

    } elseif (!ctype_digit($kilometrimaara)) {
        $virhe = "Kilometrimäärän pitää olla numero.";

    } elseif ($hinta !== "" && (!is_numeric($hinta) || $hinta < 0)) {
        $virhe = "Anna kelvollinen hinta.";

    } else {

        // Tyhjä hinta tallennetaan arvona 0
        $hinta = ($hinta === "") ? 0 : (float) $hinta;

        // Tallennetaan huolto tietokantaan
        $sql = "INSERT INTO huollot
                (auto_id, paivamaara, kilometrimaara,
                 huollon_nimi, kuvaus, hinta)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $yhteys->prepare($sql);

        $stmt->bind_param(
            "isissd",
            $auto_id,
            $paivamaara,
            $kilometrimaara,
            $huollon_nimi,
            $kuvaus,
            $hinta
        );

        if ($stmt->execute()) {

            $stmt->close();

            header("Location: katsele_huoltoja.php?viesti=huolto_lisatty");
            exit();

        } else {
            $virhe = "Huollon lisääminen epäonnistui: " . $stmt->error;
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
    <title>Lisää huolto</title>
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
        <a href="lisaa_huolto.php" class="active">Lisää huolto</a>
        <a href="katsele_katsastuksia.php">Katsastukset</a>
        <a href="lisaa_katsastus.php">Lisää katsastus</a>
    </nav>
</header>

<main>
    <div class="content-container">
        <p class="eyebrow">Huollot</p>
        <h1>Lisää uusi huolto</h1>
        <p>Syötä uuden huollon tiedot.</p>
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
                <label for="paivamaara">Päivämäärä:</label>
                <input type="date" id="paivamaara" name="paivamaara"
                       value="<?php echo htmlspecialchars($paivamaara); ?>"
                       required>

                <label for="kilometrimaara">Kilometrimäärä:</label>
                <input type="number" id="kilometrimaara" name="kilometrimaara"
                       min="0"
                       value="<?php echo htmlspecialchars($kilometrimaara); ?>"
                       required>

                <label for="huollon_nimi">Huolto:</label>
                <input type="text" id="huollon_nimi" name="huollon_nimi"
                       placeholder="Esim. öljyjen vaihto"
                       value="<?php echo htmlspecialchars($huollon_nimi); ?>"
                       required>

                <label for="kuvaus">Kuvaus:</label>
                <textarea id="kuvaus" name="kuvaus"><?php
                    echo htmlspecialchars($kuvaus);
                ?></textarea>

                <label for="hinta">Hinta (€):</label>
                <input type="number" id="hinta" name="hinta"
                       min="0" step="0.01"
                       value="<?php echo htmlspecialchars($hinta); ?>">

                <button type="submit">Lisää huolto</button>
            </form>
        <?php } else { ?>
            <p>Et ole vielä lisännyt yhtään ajoneuvoa.</p>
            <a href="lisaa_ajoneuvo.php">
                Lisää ensin ajoneuvo
            </a>
        <?php } ?>
        <p>
            <a href="katsele_huoltoja.php">
                ← Takaisin huoltojen listaukseen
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
