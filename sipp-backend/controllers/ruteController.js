const Rute = require('../models/ruteModel');
const Jadwal = require('../models/jadwalModel');
const { errorHttp } = require('../middlewares/errorHandler');

exports.getAllRute = async (req, res) => {
  const filter = {};
  if (req.query.asal) filter.asal = new RegExp(req.query.asal, 'i');
  if (req.query.tujuan) filter.tujuan = new RegExp(req.query.tujuan, 'i');
  if (req.query.aktif !== undefined) filter.aktif = req.query.aktif === 'true';

  const daftarRute = await Rute.find(filter).sort({ createdAt: -1 });
  res.json({
    message: 'Berhasil mengambil data rute',
    total: daftarRute.length,
    data: daftarRute,
  });
};

exports.getRuteById = async (req, res) => {
  const rute = await Rute.findById(req.params.id);
  if (!rute) throw errorHttp(404, 'Data rute tidak ditemukan');

  res.json({
    message: 'Berhasil mengambil detail rute',
    data: rute,
  });
};

exports.tambahRute = async (req, res) => {
  const { asal, tujuan, jarakKm, durasiMenit, hargaDasar, aktif } = req.body;

  if (!asal || !tujuan || hargaDasar === undefined) {
    throw errorHttp(400, 'asal, tujuan, dan hargaDasar wajib diisi');
  }
  if (asal.trim().toLowerCase() === tujuan.trim().toLowerCase()) {
    throw errorHttp(400, 'Kota asal dan kota tujuan harus berbeda');
  }
  const duplikat = await Rute.findOne({ asal: asal.trim(), tujuan: tujuan.trim() });
  if (duplikat) {
    throw errorHttp(409, 'Rute asal dan tujuan tersebut sudah terdaftar');
  }

  const ruteBaru = await Rute.create({
    asal: asal.trim(),
    tujuan: tujuan.trim(),
    jarakKm: jarakKm !== undefined ? Number(jarakKm) : 0,
    durasiMenit: durasiMenit !== undefined ? Number(durasiMenit) : 300,
    hargaDasar: Number(hargaDasar),
    aktif: aktif !== undefined ? aktif : true,
  });

  res.status(201).json({
    message: 'Rute baru berhasil ditambahkan',
    data: ruteBaru,
  });
};

exports.ubahRute = async (req, res) => {
  const { asal, tujuan, jarakKm, durasiMenit, hargaDasar, aktif } = req.body;

  const rute = await Rute.findById(req.params.id);
  if (!rute) throw errorHttp(404, 'Data rute tidak ditemukan');

  if (asal) rute.asal = asal.trim();
  if (tujuan) rute.tujuan = tujuan.trim();
  if (jarakKm !== undefined) rute.jarakKm = Number(jarakKm);
  if (durasiMenit !== undefined) rute.durasiMenit = Number(durasiMenit);
  if (hargaDasar !== undefined) rute.hargaDasar = Number(hargaDasar);
  if (aktif !== undefined) rute.aktif = Boolean(aktif);

  await rute.save();

  res.json({
    message: 'Data rute berhasil diperbarui',
    data: rute,
  });
};

exports.hapusRute = async (req, res) => {
  const dipakai = await Jadwal.exists({ rute: req.params.id });
  if (dipakai) {
    throw errorHttp(409, 'Rute tidak dapat dihapus karena masih memiliki jadwal perjalanan');
  }

  const rute = await Rute.findByIdAndDelete(req.params.id);
  if (!rute) throw errorHttp(404, 'Data rute tidak ditemukan');

  res.json({
    message: 'Data rute berhasil dihapus',
    data: { id: req.params.id },
  });
};
