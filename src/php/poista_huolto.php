<?php
require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katsele_huoltoja.php");
    exit();
}

$id = (int) ($_POST["huolto_id"] ?? 0);

if ($id <= 0) {
    header("Location: katsele_huoltoja.php?viesti=virhe");
    exit();
}

$stmt = $yhteys->prepare(
    "DELETE FROM huollot WHERE huolto_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$poistettu = $stmt->affected_rows;
$stmt->close();

if ($poistettu > 0) {
    header("Location: katsele_huoltoja.php?viesti=huolto_poistettu");
} else {
    header("Location: katsele_huoltoja.php?viesti=huolto_ei_loytynyt");
}

exit();
