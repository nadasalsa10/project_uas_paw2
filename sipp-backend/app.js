require('dotenv').config();

const path = require('path');
const express = require('express');
const mongoose = require('mongoose');
const cors = require('cors');

const logger = require('./middlewares/logger');
const { notFoundHandler, errorHandler, errorHttp } = require('./middlewares/errorHandler');

const authRoutes = require('./routes/authRoutes');
const ruteRoutes = require('./routes/ruteRoutes');
const kendaraanRoutes = require('./routes/kendaraanRoutes');
const jadwalRoutes = require('./routes/jadwalRoutes');
const pemesananRoutes = require('./routes/pemesananRoutes');

const app = express();
const PORT = process.env.PORT || 3000;

// ---------- Koneksi Database (Serverless & Local Friendly) ----------
const mongoURI = process.env.MONGODB_URI || 'mongodb://localhost:27017/project-uas-paw2';

const connectDB = async () => {
  if (mongoose.connection.readyState === 1) return mongoose.connection;

  if (!global._mongoosePromise) {
    global._mongoosePromise = mongoose
      .connect(mongoURI, {
        serverSelectionTimeoutMS: 5000,
      })
      .then((conn) => {
        console.log('Terhubung ke MongoDB');
        return conn;
      })
      .catch((err) => {
        global._mongoosePromise = null;
        throw err;
      });
  }

  return global._mongoosePromise;
};

// Middleware koneksi DB khusus untuk endpoint API yang membutuhkan database
const pastikanDB = async (req, res, next) => {
  try {
    await connectDB();
    next();
  } catch (err) {
    console.error('Koneksi MongoDB gagal:', err.message);
    next(
      errorHttp(
        503,
        'Database belum terhubung. Pastikan MongoDB lokal aktif atau MONGODB_URI Atlas sudah diatur.'
      )
    );
  }
};

// ---------- Middleware global ----------
app.use(logger);
app.use(cors({
  origin: process.env.CORS_ORIGIN || '*',
  methods: ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'],
}));
app.use(express.json());
app.use((req, res, next) => {
  req.body = req.body ?? {};
  next();
});

// ---------- Antarmuka Frontend Terintegrasi (/app) ----------
const publicDir = path.join(__dirname, 'public');
app.use('/app', express.static(publicDir));
app.get('/app', (req, res) => {
  res.sendFile(path.join(publicDir, 'index.html'));
});

// ---------- Route dasar ----------
app.get('/', (req, res) => {
  res.send('Server SIPP berjalan!');
});

app.get('/api', (req, res) => {
  res.json({ message: 'Server SIPP REST API berjalan!' });
});

// ---------- Route per modul (mendukung URL / dan /api/) ----------
// 1. Autentikasi JWT
app.use('/auth', pastikanDB, authRoutes);
app.use('/api/auth', pastikanDB, authRoutes);

// 2. Rute Perjalanan
app.use('/rute', pastikanDB, ruteRoutes);
app.use('/api/rute', pastikanDB, ruteRoutes);

// 3. Armada Kendaraan
app.use('/kendaraan', pastikanDB, kendaraanRoutes);
app.use('/api/kendaraan', pastikanDB, kendaraanRoutes);

// 4. Jadwal Keberangkatan
app.use('/jadwal', pastikanDB, jadwalRoutes);
app.use('/api/jadwal', pastikanDB, jadwalRoutes);

// 5. Transaksi Pemesanan Tiket
app.use('/pemesanan', pastikanDB, pemesananRoutes);
app.use('/api/pemesanan', pastikanDB, pemesananRoutes);

// ---------- Handler 404 dan error handler ----------
app.use(notFoundHandler);
app.use(errorHandler);

// Jalankan server jika dijalankan secara lokal (bukan Vercel Serverless)
if (!process.env.VERCEL) {
  connectDB().catch((err) => {
    console.error('Koneksi awal MongoDB ditunda:', err.message);
  });
  app.listen(PORT, () => console.log(`Server berjalan di http://localhost:${PORT}`));
}

module.exports = app;
