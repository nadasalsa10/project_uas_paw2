const Jadwal = require('../models/jadwalModel');
const Rute = require('../models/ruteModel');
const Kendaraan = require('../models/kendaraanModel');
const Pengguna = require('../models/penggunaModel');
const Pemesanan = require('../models/pemesananModel');
const { errorHttp } = require('../middlewares/errorHandler');

async function cekBentrokJadwal(field, id, waktuBerangkat, waktuTiba, ignoreId = null) {
  if (!id) return false;
  const query = {
    [field]: id,
    status: { $ne: 'DIBATALKAN' },
    waktuBerangkat: { $lt: waktuTiba },
    waktuTiba: { $gt: waktuBerangkat },
  };
  if (ignoreId) query._id = { $ne: ignoreId };
  return Boolean(await Jadwal.findOne(query).select('_id'));
}

exports.getAllJadwal = async (req, res) => {
  const filter = {};
  if (req.query.status) filter.status = req.query.status.toUpperCase();
  if (req.query.rute) filter.rute = req.query.rute;
  if (req.query.sopir) filter.sopir = req.query.sopir;

  // Filter berdasarkan asal / tujuan rute jika diberikan
  if (req.query.asal || req.query.tujuan) {
    const filterRute = {};
    if (req.query.asal) filterRute.asal = new RegExp(req.query.asal.trim(), 'i');
    if (req.query.tujuan) filterRute.tujuan = new RegExp(req.query.tujuan.trim(), 'i');
    const ruteCocok = await Rute.find(filterRute).select('_id');
    filter.rute = { $in: ruteCocok.map((r) => r._id) };
  }

  // Filter berdasarkan tanggal keberangkatan jika ada
  if (req.query.tanggal) {
    const tgl = new Date(req.query.tanggal);
    if (!isNaN(tgl.getTime())) {
      const awalHari = new Date(tgl);
      awalHari.setHours(0, 0, 0, 0);
      const akhirHari = new Date(tgl);
      akhirHari.setHours(23, 59, 59, 999);
      filter.waktuBerangkat = { $gte: awalHari, $lte: akhirHari };
    }
  }

  const daftarJadwal = await Jadwal.find(filter)
    .populate('rute')
    .populate('kendaraan')
    .populate('sopir', 'nama email telepon nomorSim')
    .sort({ waktuBerangkat: 1 });

  // Hitung kursi terisi dalam 1 query agar efisien
  const jadwalIds = daftarJadwal.map((j) => j._id);
  const pesananAktif = await Pemesanan.find({
    $or: [{ jadwal: { $in: jadwalIds } }, { jadwalPulang: { $in: jadwalIds } }],
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  }).select('jadwal jadwalPulang penumpang');

  const petaTerisi = {};
  pesananAktif.forEach((p) => {
    const jml = p.penumpang ? p.penumpang.length : 0;
    const idPergi = String(p.jadwal);
    petaTerisi[idPergi] = (petaTerisi[idPergi] || 0) + jml;

    if (p.jadwalPulang) {
      const idPulang = String(p.jadwalPulang);
      petaTerisi[idPulang] = (petaTerisi[idPulang] || 0) + jml;
    }
  });

  const hasil = daftarJadwal.map((j) => {
    const kursiTerisi = petaTerisi[String(j._id)] || 0;
    const totalKapasitas = j.kendaraan ? j.kendaraan.kapasitas : 12;
    const sisaKursi = Math.max(0, totalKapasitas - kursiTerisi);

    return {
      ...j.toObject(),
      kursiTerisi,
      sisaKursi,
    };
  });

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

  // Ambil daftar nomor kursi yang sudah dipesan (baik pergi maupun pulang)
  const pesananAktif = await Pemesanan.find({
    $or: [{ jadwal: jadwal._id }, { jadwalPulang: jadwal._id }],
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  });

  const kursiTerpesan = [];
  pesananAktif.forEach((p) => {
    const sebagaiPulang = p.jadwalPulang && String(p.jadwalPulang) === String(jadwal._id);
    if (p.penumpang && Array.isArray(p.penumpang)) {
      p.penumpang.forEach((pen) => {
        const nomor = sebagaiPulang ? pen.nomorKursiPulang : pen.nomorKursi;
        if (nomor) kursiTerpesan.push(nomor);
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

  const tBerangkat = new Date(waktuBerangkat);
  if (isNaN(tBerangkat.getTime())) {
    throw errorHttp(400, 'Format waktuBerangkat tidak valid');
  }

  const cekRute = await Rute.findById(rute);
  if (!cekRute) throw errorHttp(404, 'Rute tidak ditemukan');

  const cekKendaraan = await Kendaraan.findById(kendaraan);
  if (!cekKendaraan) throw errorHttp(404, 'Kendaraan tidak ditemukan');

  if (sopir) {
    const cekSopir = await Pengguna.findById(sopir);
    if (!cekSopir || cekSopir.peran !== 'sopir') {
      throw errorHttp(400, 'Pengguna yang dipilih bukan akun sopir yang valid');
    }
  }

  let tTiba = waktuTiba ? new Date(waktuTiba) : null;
  if (!tTiba || isNaN(tTiba.getTime())) {
    tTiba = new Date(tBerangkat.getTime() + (cekRute.durasiMenit || 300) * 60000);
  }

  if (sopir && (await cekBentrokJadwal('sopir', sopir, tBerangkat, tTiba))) {
    throw errorHttp(409, 'Sopir sudah memiliki jadwal bentrok pada rentang waktu tersebut');
  }

  if (await cekBentrokJadwal('kendaraan', kendaraan, tBerangkat, tTiba)) {
    throw errorHttp(409, 'Kendaraan sedang digunakan pada jadwal lain di rentang waktu tersebut');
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
  if (sopir !== undefined) {
    if (sopir) {
      const cekSopir = await Pengguna.findById(sopir);
      if (!cekSopir || cekSopir.peran !== 'sopir') {
        throw errorHttp(400, 'Pengguna yang dipilih bukan akun sopir yang valid');
      }
    }
    jadwal.sopir = sopir || null;
  }
  if (waktuBerangkat) {
    const tBerangkat = new Date(waktuBerangkat);
    if (isNaN(tBerangkat.getTime())) throw errorHttp(400, 'Format waktuBerangkat tidak valid');
    jadwal.waktuBerangkat = tBerangkat;
  }
  if (waktuTiba) {
    const tTiba = new Date(waktuTiba);
    if (isNaN(tTiba.getTime())) throw errorHttp(400, 'Format waktuTiba tidak valid');
    jadwal.waktuTiba = tTiba;
  }
  if (harga !== undefined) jadwal.harga = Number(harga);
  if (status) jadwal.status = status.toUpperCase();

  if (jadwal.status !== 'DIBATALKAN') {
    if (jadwal.sopir && (await cekBentrokJadwal('sopir', jadwal.sopir, jadwal.waktuBerangkat, jadwal.waktuTiba, jadwal._id))) {
      throw errorHttp(409, 'Sopir sudah memiliki jadwal bentrok pada rentang waktu tersebut');
    }
    if (await cekBentrokJadwal('kendaraan', jadwal.kendaraan, jadwal.waktuBerangkat, jadwal.waktuTiba, jadwal._id)) {
      throw errorHttp(409, 'Kendaraan sedang digunakan pada jadwal lain di rentang waktu tersebut');
    }
  }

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
  const adaPemesanan = await Pemesanan.exists({
    $or: [{ jadwal: req.params.id }, { jadwalPulang: req.params.id }],
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  });
  if (adaPemesanan) {
    throw errorHttp(409, 'Jadwal tidak dapat dihapus karena masih memiliki pemesanan aktif');
  }

  const jadwal = await Jadwal.findByIdAndDelete(req.params.id);
  if (!jadwal) throw errorHttp(404, 'Data jadwal tidak ditemukan');

  res.json({
    message: 'Data jadwal berhasil dihapus',
    data: { id: req.params.id },
  });
};
