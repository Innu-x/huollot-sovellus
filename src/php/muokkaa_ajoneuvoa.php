<?php
require_once "../db.php";

$virhe = "";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

$merkki = "";
$malli = "";
$vuosimalli = "";
$reknro = "";
$ajoneuvotyyppi = "";
$kilometrimaara = "";
$lisatiedot = "";

// Haetaan muokattava ajoneuvo
$stmt = $yhteys->prepare(
    "SELECT * FROM ajoneuvot WHERE auto_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$tulos = $stmt->get_result();
$ajoneuvo = $tulos->fetch_assoc();

$stmt->close();

if (!$ajoneuvo) {
    $virhe = "Ajoneuvoa ei löytynyt.";
} else {

    // Täytetään lomakkeen tiedot nykyisillä arvoilla
    $merkki = $ajoneuvo["merkki"];
    $malli = $ajoneuvo["malli"];
    $vuosimalli = $ajoneuvo["vuosimalli"];
    $reknro = $ajoneuvo["reknro"];
    $ajoneuvotyyppi = $ajoneuvo["ajoneuvotyyppi"];
    $kilometrimaara = $ajoneuvo["kilometrimaara"];
    $lisatiedot = $ajoneuvo["lisatiedot"];
}

// Käsitellään lomakkeen lähetys
if ($_SERVER["REQUEST_METHOD"] === "POST" && $ajoneuvo) {

    $merkki = trim($_POST["merkki"] ?? "");
    $malli = trim($_POST["malli"] ?? "");
    $vuosimalli = trim($_POST["vuosimalli"] ?? "");
    $reknro = trim($_POST["reknro"] ?? "");
    $ajoneuvotyyppi = trim($_POST["ajoneuvotyyppi"] ?? "");
    $kilometrimaara = trim($_POST["kilometrimaara"] ?? "");
    $lisatiedot = trim($_POST["lisatiedot"] ?? "");

    // Tarkistetaan pakolliset tiedot
    if (
        $reknro === "" ||
        $merkki === "" ||
        $ajoneuvotyyppi === "" ||
        $kilometrimaara === ""
    ) {
        $virhe = "Täytä kaikki pakolliset kentät.";

    } elseif (!ctype_digit($kilometrimaara)) {
        $virhe = "Kilometrimäärän pitää olla numero.";

    } elseif (
        $vuosimalli !== "" &&
        (!ctype_digit($vuosimalli) || strlen($vuosimalli) !== 4)
    ) {
        $virhe = "Tarkista vuosimalli.";

    } else {

        // Tyhjät vapaaehtoiset tiedot tallennetaan NULL-arvoina
        $malli = ($malli === "") ? null : $malli;
        $vuosimalli = ($vuosimalli === "") ? null : (int) $vuosimalli;
        $lisatiedot = ($lisatiedot === "") ? null : $lisatiedot;

        // Tarkistetaan, ettei rekisterinumero ole toisella ajoneuvolla
        $tarkistus = $yhteys->prepare(
            "SELECT auto_id FROM ajoneuvot
             WHERE reknro = ? AND auto_id <> ?"
        );

        $tarkistus->bind_param("si", $reknro, $id);
        $tarkistus->execute();

        $loytyi = $tarkistus->get_result()->num_rows > 0;
        $tarkistus->close();

        if ($loytyi) {
            $virhe = "Rekisterinumero on jo käytössä.";

        } else {

            // Päivitetään ajoneuvon tiedot
            $sql = "UPDATE ajoneuvot SET
                    merkki = ?,
                    malli = ?,
                    vuosimalli = ?,
                    reknro = ?,
                    ajoneuvotyyppi = ?,
                    kilometrimaara = ?,
                    lisatiedot = ?
                    WHERE auto_id = ?";

            $stmt = $yhteys->prepare($sql);

            $stmt->bind_param(
                "ssissisi",
                $merkki,
                $malli,
                $vuosimalli,
                $reknro,
                $ajoneuvotyyppi,
                $kilometrimaara,
                $lisatiedot,
                $id
            );

            if ($stmt->execute()) {

                $stmt->close();

                header("Location: katsele_ajoneuvoja.php?viesti=ajoneuvo_muokattu");
                exit();

            } else {
                $virhe = "Ajoneuvon päivittäminen epäonnistui: " . $stmt->error;
                $stmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Muokkaa ajoneuvoa</title>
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
        <p class="eyebrow">AJONEUVOT</p>
        <h1>Muokkaa ajoneuvon tietoja</h1>
        <?php if ($virhe !== "") { ?>
            <div class="virhe">
                <?php echo htmlspecialchars($virhe); ?>
            </div>
        <?php } ?>
        <?php if ($ajoneuvo) { ?>
            <form method="POST">
                <label for="reknro">Rekisterinumero:</label>
                <input type="text" id="reknro" name="reknro"
                       value="<?php echo htmlspecialchars($reknro); ?>"
                       required>

                <label for="merkki">Merkki:</label>
                <input type="text" id="merkki" name="merkki"
                       value="<?php echo htmlspecialchars($merkki); ?>"
                       required>

                <label for="malli">Malli:</label>
                <input type="text" id="malli" name="malli"
                       value="<?php echo htmlspecialchars($malli ?? ''); ?>">

                <label for="vuosimalli">Vuosimalli:</label>
                <input type="number" id="vuosimalli" name="vuosimalli"
                       min="1886" max="2027"
                       value="<?php echo htmlspecialchars($vuosimalli ?? ''); ?>">

                <label for="ajoneuvotyyppi">Ajoneuvotyyppi:</label>
                <input type="text" id="ajoneuvotyyppi" name="ajoneuvotyyppi"
                       value="<?php echo htmlspecialchars($ajoneuvotyyppi); ?>"
                       required>

                <label for="kilometrimaara">Kilometrimäärä:</label>
                <input type="number" id="kilometrimaara" name="kilometrimaara"
                       min="0"
                       value="<?php echo htmlspecialchars($kilometrimaara); ?>"
                       required>

                <label for="lisatiedot">Lisätiedot:</label>
                <textarea id="lisatiedot" name="lisatiedot"><?php
                    echo htmlspecialchars($lisatiedot ?? '');
                ?></textarea>

                <button type="submit">Tallenna muutokset</button>
            </form>
        <?php } ?>
        <p>
            <a href="katsele_ajoneuvoja.php">
                ← Takaisin ajoneuvojen listaukseen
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
