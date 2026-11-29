const Jadwal = require('../models/jadwalModel');
const Rute = require('../models/ruteModel');
const Kendaraan = require('../models/kendaraanModel');
const Pemesanan = require('../models/pemesananModel');
const { errorHttp } = require('../middlewares/errorHandler');

exports.getAllJadwal = async (req, res) => {
  const filter = {};
  if (req.query.status) filter.status = req.query.status.toUpperCase();
  if (req.query.rute) filter.rute = req.query.rute;
  if (req.query.sopir) filter.sopir = req.query.sopir;

  // Filter berdasarkan tanggal keberangkatan jika ada
  if (req.query.tanggal) {
    const awalHari = new Date(req.query.tanggal);
    awalHari.setHours(0, 0, 0, 0);
    const akhirHari = new Date(req.query.tanggal);
    akhirHari.setHours(23, 59, 59, 999);
    filter.waktuBerangkat = { $gte: awalHari, $lte: akhirHari };
  }

  const daftarJadwal = await Jadwal.find(filter)
    .populate('rute')
    .populate('kendaraan')
    .populate('sopir', 'nama email telepon nomorSim')
    .sort({ waktuBerangkat: 1 });

  // Hitung ketersediaan kursi untuk setiap jadwal
  const hasil = await Promise.all(
    daftarJadwal.map(async (j) => {
      const pesananAktif = await Pemesanan.find({
        jadwal: j._id,
        status: { $in: ['MENUNGGU', 'LUNAS'] },
      });

      const kursiTerisi = pesananAktif.reduce(
        (total, p) => total + (p.penumpang ? p.penumpang.length : 0),
        0
      );

      const totalKapasitas = j.kendaraan ? j.kendaraan.kapasitas : 12;
      const sisaKursi = Math.max(0, totalKapasitas - kursiTerisi);

      return {
        ...j.toObject(),
        kursiTerisi,
        sisaKursi,
      };
    })
  );

  res.json({
    message: 'Berhasil mengambil daftar jadwal',
    total: hasil.length,
    data: hasil,
  });
};

exports.getJadwalById = async (req, res) => {
  const jadwal = await Jadwal.findById(req.params.id)
    .populate('rute')
    .populate('kendaraan')
    .populate('sopir', 'nama email telepon nomorSim');

  if (!jadwal) throw errorHttp(404, 'Data jadwal tidak ditemukan');

  // Ambil daftar nomor kursi yang sudah dipesan
  const pesananAktif = await Pemesanan.find({
    jadwal: jadwal._id,
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  });

  const kursiTerpesan = [];
  pesananAktif.forEach((p) => {
    if (p.penumpang && Array.isArray(p.penumpang)) {
      p.penumpang.forEach((pen) => {
        if (pen.nomorKursi) kursiTerpesan.push(pen.nomorKursi);
      });
    }
  });

  const totalKapasitas = jadwal.kendaraan ? jadwal.kendaraan.kapasitas : 12;
  const sisaKursi = Math.max(0, totalKapasitas - kursiTerpesan.length);

  res.json({
    message: 'Berhasil mengambil detail jadwal',
    data: {
      ...jadwal.toObject(),
      kursiTerpesan,
      sisaKursi,
    },
  });
};

exports.tambahJadwal = async (req, res) => {
  const { rute, kendaraan, sopir, waktuBerangkat, waktuTiba, harga, status } = req.body;

  if (!rute || !kendaraan || !waktuBerangkat || harga === undefined) {
    throw errorHttp(400, 'rute, kendaraan, waktuBerangkat, dan harga wajib diisi');
  }

  const cekRute = await Rute.findById(rute);
  if (!cekRute) throw errorHttp(404, 'Rute tidak ditemukan');

  const cekKendaraan = await Kendaraan.findById(kendaraan);
  if (!cekKendaraan) throw errorHttp(404, 'Kendaraan tidak ditemukan');

  const tBerangkat = new Date(waktuBerangkat);
  let tTiba = waktuTiba ? new Date(waktuTiba) : null;

  // Jika waktuTiba tidak diisi, hitung otomatis dari durasiMenit rute
  if (!tTiba || isNaN(tTiba.getTime())) {
    tTiba = new Date(tBerangkat.getTime() + (cekRute.durasiMenit || 300) * 60000);
  }

  const jadwalBaru = await Jadwal.create({
    rute,
    kendaraan,
    sopir: sopir || null,
    waktuBerangkat: tBerangkat,
    waktuTiba: tTiba,
    harga: Number(harga),
    status: status ? status.toUpperCase() : 'MENUNGGU',
  });

  const jadwalPopulated = await Jadwal.findById(jadwalBaru._id)
    .populate('rute')
    .populate('kendaraan')
    .populate('sopir', 'nama email telepon nomorSim');

  res.status(201).json({
    message: 'Jadwal perjalanan berhasil dibuat',
    data: jadwalPopulated,
  });
};

exports.ubahJadwal = async (req, res) => {
  const { rute, kendaraan, sopir, waktuBerangkat, waktuTiba, harga, status } = req.body;

  const jadwal = await Jadwal.findById(req.params.id);
  if (!jadwal) throw errorHttp(404, 'Data jadwal tidak ditemukan');

  if (rute) jadwal.rute = rute;
  if (kendaraan) jadwal.kendaraan = kendaraan;
  if (sopir !== undefined) jadwal.sopir = sopir;
  if (waktuBerangkat) jadwal.waktuBerangkat = new Date(waktuBerangkat);
  if (waktuTiba) jadwal.waktuTiba = new Date(waktuTiba);
  if (harga !== undefined) jadwal.harga = Number(harga);
  if (status) jadwal.status = status.toUpperCase();

  await jadwal.save();

  const hasil = await Jadwal.findById(jadwal._id)
    .populate('rute')
    .populate('kendaraan')
    .populate('sopir', 'nama email telepon nomorSim');

  res.json({
    message: 'Data jadwal berhasil diperbarui',
    data: hasil,
  });
};

exports.updateStatusJadwal = async (req, res) => {
  const { status } = req.body;
  if (!status) throw errorHttp(400, 'status wajib diisi');

  const statusValid = ['MENUNGGU', 'BOARDING', 'DALAM_PERJALANAN', 'TIBA', 'SELESAI', 'DIBATALKAN'];
  const statusUpper = status.toUpperCase();
  if (!statusValid.includes(statusUpper)) {
    throw errorHttp(400, `Status harus salah satu dari: ${statusValid.join(', ')}`);
  }

  const jadwal = await Jadwal.findById(req.params.id);
  if (!jadwal) throw errorHttp(404, 'Data jadwal tidak ditemukan');

  // Jika yang login adalah sopir, pastikan jadwal ini miliknya
  if (req.pengguna.peran === 'sopir' && String(jadwal.sopir) !== String(req.pengguna.id)) {
    throw errorHttp(403, 'Anda hanya dapat mengubah status jadwal yang Anda bawa');
  }

  jadwal.status = statusUpper;
  await jadwal.save();

  res.json({
    message: `Status jadwal berhasil diperbarui menjadi ${statusUpper}`,
    data: jadwal,
  });
};

exports.hapusJadwal = async (req, res) => {
  const jadwal = await Jadwal.findByIdAndDelete(req.params.id);
  if (!jadwal) throw errorHttp(404, 'Data jadwal tidak ditemukan');

  res.json({
    message: 'Data jadwal berhasil dihapus',
    data: { id: req.params.id },
  });
};
