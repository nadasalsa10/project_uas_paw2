const bcrypt = require('bcryptjs');
const jwt = require('jsonwebtoken');
const Pengguna = require('../models/penggunaModel');
const { errorHttp } = require('../middlewares/errorHandler');

// Membuat token JWT berisi id dan peran pengguna
function buatToken(pengguna) {
  return jwt.sign(
    { id: pengguna._id, peran: pengguna.peran },
    process.env.JWT_SECRET || 'kunci_rahasia_jwt_sipp_kelompok_5',
    { expiresIn: process.env.JWT_EXPIRES_IN || '1d' }
  );
}

exports.register = async (req, res) => {
  const { nama, email, kataSandi, peran, telepon, nomorSim, kodeAdmin } = req.body;

  if (!nama || !email || !kataSandi) {
    throw errorHttp(400, 'nama, email, dan kataSandi wajib diisi');
  }
  if (kataSandi.length < 6) {
    throw errorHttp(400, 'kataSandi minimal 6 karakter');
  }

  // Peran bawaan penumpang/customer; admin hanya jika kode admin benar
  let peranFinal = 'penumpang';
  if (peran === 'sopir' || peran === 'driver') peranFinal = 'sopir';
  if (peran === 'admin') {
    const kodeAdminValid = process.env.KODE_ADMIN || 'admin123';
    if (kodeAdmin !== kodeAdminValid) {
      throw errorHttp(403, 'Kode admin tidak valid');
    }
    peranFinal = 'admin';
  }

  const kataSandiHash = await bcrypt.hash(kataSandi, 10);
  const pengguna = await Pengguna.create({
    nama: nama.trim(),
    email: email.trim().toLowerCase(),
    kataSandi: kataSandiHash,
    peran: peranFinal,
    telepon,
    nomorSim,
  });

  res.status(201).json({
    message: 'Registrasi berhasil',
    token: buatToken(pengguna),
    data: { id: pengguna._id, nama: pengguna.nama, email: pengguna.email, peran: pengguna.peran },
  });
};

exports.login = async (req, res) => {
  const { email, kataSandi } = req.body;

  if (!email || !kataSandi) {
    throw errorHttp(400, 'email dan kataSandi wajib diisi');
  }

  // kataSandi bersifat select:false, jadi harus diminta eksplisit
  const pengguna = await Pengguna.findOne({ email: email.trim().toLowerCase() }).select('+kataSandi');
  const cocok = pengguna && (await bcrypt.compare(kataSandi, pengguna.kataSandi));

  // Pesan sengaja sama agar tidak membocorkan email mana yang terdaftar
  if (!cocok) throw errorHttp(401, 'Email atau kata sandi salah');

  res.json({
    message: 'Login berhasil',
    token: buatToken(pengguna),
    data: {
      id: pengguna._id,
      nama: pengguna.nama,
      email: pengguna.email,
      peran: pengguna.peran,
      telepon: pengguna.telepon,
      nomorSim: pengguna.nomorSim,
    },
  });
};

exports.profil = async (req, res) => {
  const pengguna = await Pengguna.findById(req.pengguna.id);
  if (!pengguna) throw errorHttp(404, 'Pengguna tidak ditemukan');
  res.json({ data: pengguna });
};

exports.updateProfil = async (req, res) => {
  const { nama, telepon, nomorSim } = req.body;
  const pengguna = await Pengguna.findById(req.pengguna.id);
  if (!pengguna) throw errorHttp(404, 'Pengguna tidak ditemukan');

  if (nama) pengguna.nama = nama.trim();
  if (telepon !== undefined) pengguna.telepon = telepon.trim();
  if (nomorSim !== undefined && pengguna.peran === 'sopir') {
    pengguna.nomorSim = nomorSim.trim();
  }

  await pengguna.save();

  res.json({
    message: 'Profil berhasil diperbarui',
    data: pengguna,
  });
};

exports.getAllPengguna = async (req, res) => {
  const filter = {};
  if (req.query.peran) {
    let peranFilter = req.query.peran.toLowerCase();
    if (peranFilter === 'driver') peranFilter = 'sopir';
    if (peranFilter === 'customer') peranFilter = 'penumpang';
    filter.peran = peranFilter;
  }

  const daftarPengguna = await Pengguna.find(filter).sort({ createdAt: -1 });
  res.json({
    message: 'Berhasil mengambil data pengguna',
    total: daftarPengguna.length,
    data: daftarPengguna,
  });
};
