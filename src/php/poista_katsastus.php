<?php
require_once "../db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: katsele_katsastuksia.php");
    exit();
}

$id = (int) ($_POST["katsastus_id"] ?? 0);

if ($id <= 0) {
    header("Location: katsele_katsastuksia.php?viesti=virhe");
    exit();
}

$stmt = $yhteys->prepare(
    "DELETE FROM katsastukset WHERE katsastus_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$poistettu = $stmt->affected_rows;
$stmt->close();

if ($poistettu > 0) {
    header("Location: katsele_katsastuksia.php?viesti=katsastus_poistettu");
} else {
    header("Location: katsele_katsastuksia.php?viesti=katsastus_ei_loytynyt");
}

exit();
