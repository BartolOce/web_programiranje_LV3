-- =====================================================
-- CineBase - SQL shema baze podataka (LV4)
-- Web programiranje 2024/2025
-- =====================================================
-- Upute: u phpMyAdmin-u (XAMPP) kreirajte bazu 'cinebase'
-- i uvezite ovu SQL datoteku (Import -> Choose File -> Go)
-- =====================================================

CREATE DATABASE IF NOT EXISTS `cinebase`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_croatian_ci;

USE `cinebase`;

-- -----------------------------------------------------
-- Tablica: korisnici (autentifikacija + uloge)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `korisnici` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `korisnicko_ime` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `lozinka_hash` VARCHAR(255) NOT NULL,
  `uloga` ENUM('korisnik','admin') NOT NULL DEFAULT 'korisnik',
  `kreirano` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `korisnicko_ime` (`korisnicko_ime`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;

-- -----------------------------------------------------
-- Tablica: filmovi
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `filmovi` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `naslov` VARCHAR(250) NOT NULL,
  `zanr` VARCHAR(150) NOT NULL,
  `godina` INT(4) NOT NULL,
  `trajanje_min` INT(5) NOT NULL,
  `ocjena` DECIMAL(3,1) NOT NULL DEFAULT 0.0,
  `reziser` VARCHAR(200) NOT NULL,
  `zemlja` VARCHAR(150) NOT NULL,
  `opis` TEXT DEFAULT NULL,
  `kreirano` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_zanr` (`zanr`),
  KEY `idx_godina` (`godina`),
  KEY `idx_zemlja` (`zemlja`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;

-- -----------------------------------------------------
-- Tablica: zeljeni_filmovi (osobna videoteka korisnika)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `zeljeni_filmovi` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `id_korisnik` INT(10) NOT NULL,
  `id_film` INT(10) NOT NULL,
  `dodano` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jedinstven_par` (`id_korisnik`,`id_film`),
  KEY `fk_zf_korisnik` (`id_korisnik`),
  KEY `fk_zf_film` (`id_film`),
  CONSTRAINT `fk_zf_korisnik` FOREIGN KEY (`id_korisnik`)
    REFERENCES `korisnici` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_zf_film` FOREIGN KEY (`id_film`)
    REFERENCES `filmovi` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;

-- -----------------------------------------------------
-- Tablica: slike (galerija fotografija)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `slike` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `naziv_datoteke` VARCHAR(255) NOT NULL,
  `opis` VARCHAR(255) DEFAULT NULL,
  `putanja` VARCHAR(500) NOT NULL,
  `izvor` ENUM('lokalno','api') NOT NULL DEFAULT 'lokalno',
  `kreirano` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `naziv_datoteke` (`naziv_datoteke`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;

-- -----------------------------------------------------
-- Tablica: ocjene (ocjene slika 1-5)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `ocjene` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `id_korisnik` INT(10) NOT NULL,
  `id_slika` INT(10) NOT NULL,
  `ocjena` TINYINT(1) NOT NULL,
  `komentar` VARCHAR(500) DEFAULT NULL,
  `vrijeme_ocjene` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jedinstvena_ocjena` (`id_korisnik`,`id_slika`),
  KEY `fk_oc_korisnik` (`id_korisnik`),
  KEY `fk_oc_slika` (`id_slika`),
  CONSTRAINT `fk_oc_korisnik` FOREIGN KEY (`id_korisnik`)
    REFERENCES `korisnici` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_oc_slika` FOREIGN KEY (`id_slika`)
    REFERENCES `slike` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_ocjena_raspon` CHECK (`ocjena` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_croatian_ci;

-- =====================================================
-- POCETNI PODACI
-- =====================================================

-- NAPOMENA: Demo korisnici se kreiraju kroz install.php (zbog password_hash).
-- Otvori http://localhost/cinebase/install.php nakon importa baze.

-- Filmovi (iz movies.csv)
INSERT INTO `filmovi` (`naslov`, `zanr`, `godina`, `trajanje_min`, `ocjena`, `reziser`, `zemlja`) VALUES
('The Shawshank Redemption','Drama',1994,142,9.3,'Frank Darabont','USA'),
('The Godfather','Crime, Drama',1972,175,9.2,'Francis Ford Coppola','USA'),
('The Dark Knight','Action, Crime',2008,152,9.0,'Christopher Nolan','UK/USA'),
('Schindler''s List','Biography, Drama',1993,195,9.0,'Steven Spielberg','USA'),
('12 Angry Men','Crime, Drama',1957,96,9.0,'Sidney Lumet','USA'),
('Pulp Fiction','Crime, Drama',1994,154,8.9,'Quentin Tarantino','USA'),
('The Lord of the Rings: The Return of the King','Action, Adventure',2003,201,9.0,'Peter Jackson','NZ/USA'),
('Il Buono, il Brutto, il Cattivo','Western',1966,161,8.8,'Sergio Leone','Italy'),
('Fight Club','Drama',1999,139,8.8,'David Fincher','USA'),
('Inception','Action, Adventure',2010,148,8.8,'Christopher Nolan','USA/UK'),
('The Matrix','Action, Sci-Fi',1999,136,8.7,'Lana Wachowski','USA'),
('Goodfellas','Biography, Crime',1990,145,8.7,'Martin Scorsese','USA'),
('One Flew Over the Cuckoo''s Nest','Drama',1975,133,8.7,'Milos Forman','USA'),
('Seven Samurai','Action, Drama',1954,207,8.6,'Akira Kurosawa','Japan'),
('Se7en','Crime, Drama',1995,127,8.6,'David Fincher','USA'),
('The Silence of the Lambs','Crime, Drama',1991,118,8.6,'Jonathan Demme','USA'),
('City of God','Crime, Drama',2002,130,8.6,'Fernando Meirelles','Brazil'),
('Life Is Beautiful','Comedy, Drama',1997,116,8.6,'Roberto Benigni','Italy'),
('Interstellar','Adventure, Drama',2014,169,8.7,'Christopher Nolan','USA/UK'),
('Saving Private Ryan','Drama, War',1998,169,8.6,'Steven Spielberg','USA'),
('Parasite','Drama, Thriller',2019,132,8.5,'Bong Joon Ho','South Korea'),
('The Green Mile','Crime, Drama',1999,189,8.6,'Frank Darabont','USA'),
('Star Wars: Episode IV - A New Hope','Action, Adventure',1977,121,8.6,'George Lucas','USA'),
('Terminator 2: Judgment Day','Action, Sci-Fi',1991,137,8.6,'James Cameron','USA'),
('Back to the Future','Adventure, Comedy',1985,116,8.5,'Robert Zemeckis','USA'),
('The Pianist','Biography, Drama',2002,150,8.5,'Roman Polanski','France/Poland'),
('Psycho','Horror, Mystery',1960,109,8.5,'Alfred Hitchcock','USA'),
('Gladiator','Action, Adventure',2000,155,8.5,'Ridley Scott','USA/UK'),
('The Lion King','Animation, Adventure',1994,88,8.5,'Roger Allers','USA'),
('The Departed','Crime, Drama',2006,151,8.5,'Martin Scorsese','USA');

-- Primjer filma s niskom ocjenom (za testiranje upozorenja)
INSERT INTO `filmovi` (`naslov`, `zanr`, `godina`, `trajanje_min`, `ocjena`, `reziser`, `zemlja`) VALUES
('Plan 9 from Outer Space','Horror, Sci-Fi',1959,79,4.0,'Ed Wood','USA'),
('Disaster Movie','Comedy',2008,87,1.9,'Jason Friedberg','USA');

-- Pocetne slike za galeriju (popunjavaju se i automatski iz /public/images/)
INSERT INTO `slike` (`naziv_datoteke`, `opis`, `putanja`, `izvor`) VALUES
('alina-chernovolova-WgMB-mMl_eI-unsplash.jpg', 'Filmska atmosfera 1', '/images/alina-chernovolova-WgMB-mMl_eI-unsplash.jpg', 'lokalno'),
('caroline-badran--cM9Fa3SvjA-unsplash.jpg', 'Filmska atmosfera 2', '/images/caroline-badran--cM9Fa3SvjA-unsplash.jpg', 'lokalno'),
('clay-banks-FL-ZcDK8tMo-unsplash.jpg', 'Filmska atmosfera 3', '/images/clay-banks-FL-ZcDK8tMo-unsplash.jpg', 'lokalno'),
('doncoombez-iVO3G7TwMd4-unsplash.jpg', 'Filmska atmosfera 4', '/images/doncoombez-iVO3G7TwMd4-unsplash.jpg', 'lokalno'),
('erik-fabian-Hwqc8Mv0KPM-unsplash.jpg', 'Filmska atmosfera 5', '/images/erik-fabian-Hwqc8Mv0KPM-unsplash.jpg', 'lokalno'),
('eugenia-pan-kiv-SDbDUcQX1tg-unsplash.jpg', 'Filmska atmosfera 6', '/images/eugenia-pan-kiv-SDbDUcQX1tg-unsplash.jpg', 'lokalno'),
('jorgen-hendriksen-WRr6TZDRkoU-unsplash.jpg', 'Filmska atmosfera 7', '/images/jorgen-hendriksen-WRr6TZDRkoU-unsplash.jpg', 'lokalno'),
('joshua-kettle-mN9lPqJifwE-unsplash.jpg', 'Filmska atmosfera 8', '/images/joshua-kettle-mN9lPqJifwE-unsplash.jpg', 'lokalno');
