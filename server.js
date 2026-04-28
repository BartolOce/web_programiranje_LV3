// Učitavanje potrebnih modula
const express = require('express');   // Express framework za HTTP server
const path = require('path');         // Modul za sigurno spajanje putanja
const fs = require('fs');             // Modul za čitanje datoteka i mapa

const app = express();
// PORT: Railway dinamički dodjeljuje port, lokalno koristimo 3000
const PORT = process.env.PORT || 3000;

// Jednostavan CSV parser koji podržava navodnike i zareze unutar navodnika
function parseCsvRow(row) {
  const values = [];
  let current = '';
  let inQuotes = false;

  for (let i = 0; i < row.length; i++) {
    const char = row[i];
    const nextChar = row[i + 1];

    if (char === '"' && inQuotes && nextChar === '"') {
      current += '"';
      i++;
    } else if (char === '"') {
      inQuotes = !inQuotes;
    } else if (char === ',' && !inQuotes) {
      values.push(current.trim());
      current = '';
    } else {
      current += char;
    }
  }

  values.push(current.trim());
  return values;
}

function parseMoviesCsv(csvText) {
  const cleanContent = csvText.replace(/^\uFEFF/, '');
  const lines = cleanContent
    .split(/\r?\n/)
    .map(line => line.trim())
    .filter(line => line.length > 0);

  if (lines.length <= 1) {
    return [];
  }

  return lines.slice(1).map((line, index) => {
    const [naslov = '', zanr = '', godina = '', trajanjeMin = '', ocjena = '', reziser = '', zemljaPorijekla = ''] = parseCsvRow(line);

    return {
      id: index + 1,
      naslov,
      zanr,
      godina: Number(godina) || null,
      trajanjeMin: Number(trajanjeMin) || null,
      ocjena: Number(ocjena) || null,
      reziser,
      zemljaPorijekla
    };
  });
}

// Postavljanje EJS-a kao view engine-a
// Express automatski traži .ejs datoteke unutar mape "views"
app.set('view engine', 'ejs');

// Posluživanje statičkih datoteka iz mape "public"
// Sve unutar public/ dostupno je na root URL-u
// npr. public/style/style.css → http://localhost:3000/style/style.css
// npr. public/images/photo1.jpg → http://localhost:3000/images/photo1.jpg
app.use(express.static(path.join(__dirname, 'public')));

// ===== API RUTA: Dohvat filmova iz CSV datoteke =====
app.get(['/api/movies', '/api/filmovi'], (req, res) => {
  const csvPath = path.join(__dirname, 'public', 'movies.csv');

  fs.readFile(csvPath, 'utf8', (err, csvData) => {
    if (err) {
      res.status(500).json({ error: 'Ne mogu učitati movies.csv datoteku.' });
      return;
    }

    const movies = parseMoviesCsv(csvData);
    res.json(movies);
  });
});

// ===== RUTA: Galerija slika =====
// Dinamički čita sve slike iz mape public/images/
// i prosljeđuje ih EJS predlošku za renderiranje
app.get('/slike', (req, res) => {

  // Apsolutna putanja do mape sa slikama
  const folderPath = path.join(__dirname, 'public', 'images');

  // Čitanje svih datoteka iz mape images/
  const files = fs.readdirSync(folderPath);

  // Filtriranje samo slikovnih datoteka (.jpg, .jpeg, .png, .webp, .svg)
  // i mapiranje u niz objekata s podacima za EJS predložak
  const images = files
    .filter(file =>
      file.endsWith('.jpg') ||
      file.endsWith('.jpeg') ||
      file.endsWith('.png') ||
      file.endsWith('.webp') ||
      file.endsWith('.svg')
    )
    .map((file, index) => ({
      url: `/images/${file}`,              // Putanja do slike (thumbnail i lightbox)
      id: `lightbox-${index + 1}`,         // Jedinstveni ID za CSS :target lightbox
      title: `Slika ${index + 1}`          // Naslov ispod slike
    }));

  // Renderiranje EJS predloška i prosljeđivanje niza slika
  res.render('slike', { images });
});

// Pokretanje servera na zadanom portu
app.listen(PORT, () => {
  console.log(`Server pokrenut na http://localhost:${PORT}`);
});
