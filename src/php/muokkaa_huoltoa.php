<?php
require_once "../db.php";

$virhe = "";

$id = isset($_GET["id"]) ? (int) $_GET["id"] : (int) ($_POST["id"] ?? 0);

$kuvakansio = __DIR__ . "/../uploads/huollot/";

// Haetaan muokattava huolto
$stmt = $yhteys->prepare(
    "SELECT * FROM huollot WHERE huolto_id = ?"
);
$stmt->bind_param("i", $id);
$stmt->execute();

$tulos = $stmt->get_result();
$huolto = $tulos->fetch_assoc();
$stmt->close();

// Alustetaan lomakkeen tiedot
if ($huolto) {
    $auto_id = $huolto["auto_id"];
    $paivamaara = $huolto["paivamaara"];
    $kilometrimaara = $huolto["kilometrimaara"];
    $huollon_nimi = $huolto["huollon_nimi"];
    $kuvaus = $huolto["kuvaus"];
    $hinta = $huolto["hinta"];
}

// Käsitellään yksittäisen kuvan poistaminen
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["toiminto"] ?? "") === "poista_kuva" &&
    $huolto
) {
    $kuva_id = (int) ($_POST["kuva_id"] ?? 0);

    $stmt = $yhteys->prepare(
        "SELECT tiedostopolku
         FROM huollon_kuvat
         WHERE kuva_id = ? AND huolto_id = ?"
    );
    $stmt->bind_param("ii", $kuva_id, $id);
    $stmt->execute();

    $kuvatulos = $stmt->get_result();
    $kuva = $kuvatulos->fetch_assoc();
    $stmt->close();

    if ($kuva) {
        $stmt = $yhteys->prepare(
            "DELETE FROM huollon_kuvat
             WHERE kuva_id = ? AND huolto_id = ?"
        );
        $stmt->bind_param("ii", $kuva_id, $id);

        if ($stmt->execute()) {
            $polku = $kuvakansio . basename($kuva["tiedostopolku"]);

            if (is_file($polku)) {
                unlink($polku);
            }

            $stmt->close();

            header("Location: muokkaa_huoltoa.php?id=" . $id);
            exit();
        }

        $virhe = "Kuvan poistaminen epäonnistui.";
        $stmt->close();
    } else {
        $virhe = "Kuvaa ei löytynyt.";
    }
}

// Käsitellään lomakkeen lähetys
if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["toiminto"] ?? "") !== "poista_kuva" &&
    $huolto
) {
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
        $hinta = ($hinta === "") ? 0 : (float) $hinta;

        // Tarkistetaan mahdolliset uudet kuvat ennen tallentamista
        $uudetKuvat = [];
        $kuvavirhe = "";

        if (isset($_FILES["kuittikuvat"])) {
            $tiedostot = $_FILES["kuittikuvat"];

            $sallitutTyypit = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            for ($i = 0; $i < count($tiedostot["name"]); $i++) {

                if ($tiedostot["error"][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                if ($tiedostot["error"][$i] !== UPLOAD_ERR_OK) {
                    $kuvavirhe = "Kuvan lataamisessa tapahtui virhe.";
                    break;
                }

                if ($tiedostot["size"][$i] > 5 * 1024 * 1024) {
                    $kuvavirhe = "Yhden kuvan enimmäiskoko on 5 Mt.";
                    break;
                }

                $valiaikainen = $tiedostot["tmp_name"][$i];

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($valiaikainen);

                if (
                    !isset($sallitutTyypit[$mime]) ||
                    getimagesize($valiaikainen) === false
                ) {
                    $kuvavirhe = "Vain JPG-, PNG- ja WEBP-kuvat ovat sallittuja.";
                    break;
                }

                $uudetKuvat[] = [
                    "tmp_name" => $valiaikainen,
                    "nimi" => bin2hex(random_bytes(16)) . "." . $sallitutTyypit[$mime]
                ];
            }
        }

        if ($kuvavirhe !== "") {
            $virhe = $kuvavirhe;

        } else {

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

                // Tallennetaan mahdolliset uudet kuvat
                $kuvienTallennusOnnistui = true;

                if (!empty($uudetKuvat)) {

                    if (!is_dir($kuvakansio) || !is_writable($kuvakansio)) {
                        $kuvienTallennusOnnistui = false;
                    } else {

                        $kuvastmt = $yhteys->prepare(
                            "INSERT INTO huollon_kuvat
                             (huolto_id, tiedostopolku)
                             VALUES (?, ?)"
                        );

                        foreach ($uudetKuvat as $uusiKuva) {

                            $kohde = $kuvakansio . $uusiKuva["nimi"];
                            $tiedostopolku = "uploads/huollot/" . $uusiKuva["nimi"];

                            if (!move_uploaded_file($uusiKuva["tmp_name"], $kohde)) {
                                $kuvienTallennusOnnistui = false;
                                break;
                            }

                            $kuvastmt->bind_param(
                                "is",
                                $id,
                                $tiedostopolku
                            );

                            if (!$kuvastmt->execute()) {
                                unlink($kohde);
                                $kuvienTallennusOnnistui = false;
                                break;
                            }
                        }

                        $kuvastmt->close();
                    }
                }

                if ($kuvienTallennusOnnistui) {
                    header("Location: katsele_huoltoja.php?viesti=huolto_muokattu");
                    exit();
                } else {
                    $virhe = "Huollon tiedot tallentuivat, mutta kaikkien kuvien tallentaminen ei onnistunut.";
                }

            } else {
                $virhe = "Huollon päivittäminen epäonnistui: " . $stmt->error;
                $stmt->close();
            }
        }
    }
}

// Haetaan ajoneuvot pudotusvalikkoa varten
$ajoneuvot = $yhteys->query(
    "SELECT auto_id, merkki, malli, reknro
     FROM ajoneuvot
     ORDER BY merkki, malli"
);

// Haetaan huollon nykyiset kuvat
$kuvastmt = $yhteys->prepare(
    "SELECT kuva_id, tiedostopolku
     FROM huollon_kuvat
     WHERE huolto_id = ?
     ORDER BY kuva_id ASC"
);
$kuvastmt->bind_param("i", $id);
$kuvastmt->execute();

$kuvat = $kuvastmt->get_result();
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
            <h2>Nykyiset kuittikuvat</h2>
            <?php if ($kuvat->num_rows > 0) { ?>
                <div class="kuittikuvat">
                    <?php while ($kuva = $kuvat->fetch_assoc()) {
                        $kuvanOsoite = "../" . $kuva["tiedostopolku"];?>
                        <div class="kuittikuva">
                            <a href="<?php echo htmlspecialchars($kuvanOsoite); ?>"
                               target="_blank"
                               rel="noopener noreferrer">
                                <img
                                    src="<?php echo htmlspecialchars($kuvanOsoite); ?>"
                                    alt="Huollon kuittikuva"
                                    style="width: 120px; height: 120px; object-fit: cover; border-radius: 6px;">
                            </a>
                            <form method="POST"
                                  onsubmit="return confirm('Haluatko varmasti poistaa tämän kuvan?');">
                                <input type="hidden" name="id"
                                       value="<?php echo (int) $id; ?>">
                                <input type="hidden" name="kuva_id"
                                       value="<?php echo (int) $kuva["kuva_id"]; ?>">
                                <input type="hidden" name="toiminto"
                                       value="poista_kuva">
                                <button type="submit">Poista kuva</button>
                            </form>
                        </div>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <p>Tälle huollolle ei ole vielä lisätty kuittikuvia.</p>
            <?php } ?>
            <h2>Huollon tiedot</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="id"
                       value="<?php echo (int) $id; ?>">
                <label for="auto_id">Ajoneuvo:</label>
                <select id="auto_id" name="auto_id" required>
                    <option value="">Valitse ajoneuvo</option>
                    <?php while ($rivi = $ajoneuvot->fetch_assoc()) { ?>
                        <option
                            value="<?php echo (int) $rivi["auto_id"]; ?>"
                            <?php echo $auto_id == $rivi["auto_id"] ? "selected" : ""; ?>>
                            <?php echo htmlspecialchars($rivi["merkki"] . " " .($rivi["malli"] ?? "") . " (" .$rivi["reknro"] . ")");?>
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

                <label for="kuittikuvat">Lisää uusia kuittikuvia:</label>
                <input
                    type="file"
                    id="kuittikuvat"
                    name="kuittikuvat[]"
                    accept="image/jpeg,image/png,image/webp"
                    multiple>

                <p>Voit lisätä useita kuvia kerralla. Yhden kuvan enimmäiskoko on 5 Mt.</p>
                <button type="submit">Tallenna muutokset</button>
            </form>
        <?php } else { ?>
            <p>Huoltoa ei löytynyt.</p>
        <?php } ?>
        <p>
            <a href="katsele_huoltoja.php">← Takaisin huoltoihin</a>
        </p>
    </div>
</main>

<footer class="site-footer">
    <p><strong>Ajoneuvosi huollot</strong> · Huollot-sovellus</p>
    <p>© Iina Hirvonen 2026</p>
</footer>

</body>
</html>
