<?php
date_default_timezone_set('Europe/Helsinki');

$palvelin = "localhost";
$kayttaja = "root";
$salasana = "";
$tietokanta = "huollot-sovellus";

$yhteys = new mysqli($palvelin, $kayttaja, $salasana, $tietokanta);

if ($yhteys->connect_error) {
    die("Tietokantayhteys epäonnistui: " . $yhteys->connect_error);
}

$yhteys->set_charset("utf8mb4");

?>