# Huollot-sovellus

## 1. Projektin esittely
Huollot-sovellus on PHP:llä ja MySQL-tietokannalla toteutettu verkkosovellus ajoneuvojen huoltohistorian hallintaan.

Sovelluksen avulla käyttäjä voi tallentaa omat ajoneuvonsa sekä seurata niiden huoltoja ja katsastuksia. Sovellukseen tallennetut tiedot säilyvät tietokannassa, ja niitä voi tarkastella, lisätä, muokata ja poistaa.

## 2. Käytetyt teknologiat
- PHP
- MySQL / MariaDB
- HTML
- CSS
- JavaScript
- XAMPP
- Visual Studio Code

## 3. Sovelluksen ominaisuudet
### Ajoneuvojen hallinta
- Ajoneuvojen lisääminen
- Ajoneuvojen tietojen tarkastelu
- Ajoneuvojen tietojen muokkaaminen
- Ajoneuvojen poistaminen

### Huoltojen hallinta
- Huoltojen lisääminen ajoneuvoille
- Huoltohistorian tarkastelu
- Huoltotietojen muokkaaminen
- Huoltojen poistaminen

### Katsastusten hallinta
- Katsastustietojen lisääminen
- Katsastushistorian tarkastelu
- Seuraavan katsastusajankohdan tallentaminen
- Katsastustietojen muokkaaminen
- Katsastusten poistaminen

## 4. Tietokanta
Sovellus käyttää MySQL-tietokantaa nimeltä `huollot-sovellus`.
Tietokanta sisältää kolme taulua:
- **ajoneuvot** – sisältää ajoneuvojen perustiedot.
- **huollot** – sisältää ajoneuvojen huoltotiedot.
- **katsastukset** – sisältää ajoneuvojen katsastustiedot.

Huollot- ja katsastukset-taulut liittyvät ajoneuvot-tauluun
ajoneuvon tunnisteen (`auto_id`) avulla.

## 5. Käyttöönotto
1. Asenna XAMPP.
2. Käynnistä Apache ja MySQL.
3. Kopioi projekti XAMPPin `htdocs`-kansioon.
4. Luo tietokanta phpMyAdminissa.
5. Tuo projektin SQL-tiedosto tietokantaan.
6. Tarkista tietokantayhteyden asetukset `db.php`-tiedostosta.
7. Avaa sovellus selaimessa:

   `http://localhost/huollot-sovellus/src/index.php`

## 6. AI:n käyttö
Kuittikuvien tallentamisessa tuli vastaan palvelimen kansio-oikeuksiin liittyviä ongelmia. Selvitin ChatGPT:n avulla, millä käyttäjällä XAMPP:n Apache-palvelin toimii, ja sain ohjeet kansion kirjoitusoikeuksien korjaamiseen. 

## 7. Projektin tekijä
Iina Hirvonen
2026
