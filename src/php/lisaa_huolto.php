<?php
require_once "../db.php";

$virhe = "";

$auto_id = "";
$paivamaara = "";
$kilometrimaara = "";
$huollon_nimi = "";
$kuvaus = "";
$hinta = "";

// Kuvien tallennuskansio
$kuvakansio = __DIR__ . "/../uploads/huollot/";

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

        // Käsitellään valitut kuvat
        $kuvat = [];

        if (isset($_FILES["kuittikuvat"])) {

            $tiedostot = $_FILES["kuittikuvat"];

            $sallitut_tyypit = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);

            foreach ($tiedostot["name"] as $i => $nimi) {

                // Ohitetaan tyhjä tiedostovalinta
                if ($tiedostot["error"][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($tiedostot["error"][$i] !== UPLOAD_ERR_OK) {
                    $virhe = "Kuvan lataamisessa tapahtui virhe.";
                    break;
                }

                // Tarkistetaan kuvan koko (5 Mt)
                if ($tiedostot["size"][$i] > 5 * 1024 * 1024) {
                    $virhe = "Yhden kuvan koko saa olla enintään 5 Mt.";
                    break;
                }

                // Tarkistetaan tiedoston todellinen tyyppi
                $mime = $finfo->file($tiedostot["tmp_name"][$i]);

                if (!isset($sallitut_tyypit[$mime])) {
                    $virhe = "Vain JPG-, PNG- ja WEBP-kuvat ovat sallittuja.";
                    break;
                }

                // Varmistetaan, että tiedosto on oikea kuvatiedosto
                if (getimagesize($tiedostot["tmp_name"][$i]) === false) {
                    $virhe = "Valittu tiedosto ei ole kelvollinen kuva.";
                    break;
                }

                // Luodaan kuvalle yksilöllinen nimi
                $uusi_nimi = bin2hex(random_bytes(16))
                    . "." . $sallitut_tyypit[$mime];

                $kuvat[] = [
                    "tmp" => $tiedostot["tmp_name"][$i],
                    "nimi" => $uusi_nimi,
                    "polku" => "uploads/huollot/" . $uusi_nimi
                ];
            }
        }

        // Tallennetaan huolto ja kuvat
        if ($virhe === "") {

            $siirretyt_kuvat = [];

            try {

                $yhteys->begin_transaction();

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

                $stmt->execute();

                $huolto_id = $yhteys->insert_id;

                $stmt->close();

                // Valmistellaan kuvien tietokantaan tallennus
                $sql = "INSERT INTO huollon_kuvat
                        (huolto_id, tiedostopolku)
                        VALUES (?, ?)";

                $kuva_stmt = $yhteys->prepare($sql);

                foreach ($kuvat as $kuva) {

                    $kohde = $kuvakansio . $kuva["nimi"];

                    // Siirretään kuva palvelimen kansioon
                    if (!move_uploaded_file($kuva["tmp"], $kohde)) {
                        throw new Exception("Kuvan tallentaminen epäonnistui.");
                    }
                    $siirretyt_kuvat[] = $kohde;

                    // Tallennetaan kuvan polku tietokantaan
                    $polku = $kuva["polku"];
                    $kuva_stmt->bind_param(
                        "is",
                        $huolto_id,
                        $polku
                    );
                    $kuva_stmt->execute();
                }
                $kuva_stmt->close();

                // Vahvistetaan tietokantamuutokset
                $yhteys->commit();

                header("Location: katsele_huoltoja.php?viesti=huolto_lisatty");
                exit();

            } catch (Throwable $e) {

                // Perutaan tietokantamuutokset
                $yhteys->rollback();

                // Poistetaan mahdollisesti tallennetut kuvat
                foreach ($siirretyt_kuvat as $polku) {
                    if (file_exists($polku)) {
                        unlink($polku);
                    }
                }

                $virhe = "Tallennusvirhe: " . $e->getMessage();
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
            <div class="virhe"><?php echo htmlspecialchars($virhe); ?></div>
        <?php } ?>
        <?php if ($ajoneuvot->num_rows > 0) { ?>
            <form method="POST" enctype="multipart/form-data">
                <label for="auto_id">Ajoneuvo:</label>
                <select id="auto_id" name="auto_id" required>
                    <option value="">Valitse ajoneuvo</option>
                    <?php while ($ajoneuvo = $ajoneuvot->fetch_assoc()) { ?>
                        <option
                            value="<?php echo $ajoneuvo["auto_id"]; ?>"
                            <?php echo ($auto_id == $ajoneuvo["auto_id"]) ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($ajoneuvo["merkki"] . " " .$ajoneuvo["malli"] . " (" .$ajoneuvo["reknro"] . ")");?>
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

                <label for="kuittikuvat">Kuittikuvat:</label>
                <input type="file"
                       id="kuittikuvat"
                       name="kuittikuvat[]"
                       accept="image/jpeg,image/png,image/webp"
                       multiple>
                <small>
                    Voit valita useita kuvia. Sallitut tiedostomuodot:
                    JPG, PNG ja WEBP. Enimmäiskoko 5 Mt per kuva.
                </small>
                <button type="submit">Lisää huolto</button>
            </form>
        <?php } else { ?>
            <p>Et ole vielä lisännyt yhtään ajoneuvoa.</p>
            <a href="lisaa_ajoneuvo.php">Lisää ensin ajoneuvo</a>
        <?php } ?>
        <p>
            <a href="katsele_huoltoja.php"> ← Takaisin huoltojen listaukseen</a>
        </p>
    </div>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
