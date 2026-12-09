<?php
require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katsele_ajoneuvoja.php");
    exit();
}

$id = (int) ($_POST["auto_id"] ?? 0);

if ($id <= 0) {
    header("Location: katsele_ajoneuvoja.php?viesti=virhe");
    exit();
}

try {
    $stmt = $yhteys->prepare(
        "DELETE FROM ajoneuvot WHERE auto_id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $poistettu = $stmt->affected_rows;
    $stmt->close();

    if ($poistettu > 0) {
        header("Location: katsele_ajoneuvoja.php?viesti=ajoneuvo_poistettu");
    } else {
        header("Location: katsele_ajoneuvoja.php?viesti=ajoneuvo_ei_loytynyt");
    }

    exit();

} catch (mysqli_sql_exception $e) {
    header("Location: katsele_ajoneuvoja.php?viesti=ajoneuvolla_tapahtumia");
    exit();
}
