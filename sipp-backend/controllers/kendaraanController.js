const Kendaraan = require('../models/kendaraanModel');
const Jadwal = require('../models/jadwalModel');
const { errorHttp } = require('../middlewares/errorHandler');

exports.getAllKendaraan = async (req, res) => {
  const filter = {};
  if (req.query.status) filter.status = req.query.status.toUpperCase();

  const daftarKendaraan = await Kendaraan.find(filter).sort({ createdAt: -1 });
  res.json({
    message: 'Berhasil mengambil data armada kendaraan',
    total: daftarKendaraan.length,
    data: daftarKendaraan,
  });
};

exports.getKendaraanById = async (req, res) => {
  const kendaraan = await Kendaraan.findById(req.params.id);
  if (!kendaraan) throw errorHttp(404, 'Data kendaraan tidak ditemukan');

  res.json({
    message: 'Berhasil mengambil detail kendaraan',
    data: kendaraan,
  });
};

exports.tambahKendaraan = async (req, res) => {
  const { nama, tipe, platNomor, kapasitas, fasilitas, kursi, status } = req.body;

  if (!nama || !platNomor) {
    throw errorHttp(400, 'nama dan platNomor wajib diisi');
  }

  const cekPlat = await Kendaraan.findOne({ platNomor: platNomor.trim().toUpperCase() });
  if (cekPlat) throw errorHttp(409, 'Plat nomor kendaraan sudah terdaftar');

  const kap = kapasitas ? Number(kapasitas) : 12;

  // Generate kursi otomatis jika tidak diisi manual
  let daftarKursi = kursi;
  if (!daftarKursi || !Array.isArray(daftarKursi) || daftarKursi.length === 0) {
    daftarKursi = [];
    const baris = Math.ceil(kap / 2);
    for (let r = 1; r <= baris; r++) {
      daftarKursi.push(`${r}A`);
      if (daftarKursi.length < kap) daftarKursi.push(`${r}B`);
    }
  }

  const kendaraanBaru = await Kendaraan.create({
    nama: nama.trim(),
    tipe: tipe ? tipe.trim() : 'Travel',
    platNomor: platNomor.trim().toUpperCase(),
    kapasitas: kap,
    fasilitas: Array.isArray(fasilitas) ? fasilitas : (fasilitas ? [fasilitas] : []),
    kursi: daftarKursi,
    status: status ? status.toUpperCase() : 'AKTIF',
  });

  res.status(201).json({
    message: 'Kendaraan baru berhasil ditambahkan',
    data: kendaraanBaru,
  });
};

exports.ubahKendaraan = async (req, res) => {
  const { nama, tipe, platNomor, kapasitas, fasilitas, kursi, status } = req.body;

  const kendaraan = await Kendaraan.findById(req.params.id);
  if (!kendaraan) throw errorHttp(404, 'Data kendaraan tidak ditemukan');

  if (platNomor && platNomor.trim().toUpperCase() !== kendaraan.platNomor) {
    const cekPlat = await Kendaraan.findOne({ platNomor: platNomor.trim().toUpperCase() });
    if (cekPlat) throw errorHttp(409, 'Plat nomor kendaraan sudah terdaftar');
    kendaraan.platNomor = platNomor.trim().toUpperCase();
  }

  if (nama) kendaraan.nama = nama.trim();
  if (tipe) kendaraan.tipe = tipe.trim();
  if (kapasitas !== undefined) kendaraan.kapasitas = Number(kapasitas);
  if (fasilitas !== undefined) {
    kendaraan.fasilitas = Array.isArray(fasilitas) ? fasilitas : [fasilitas];
  }
  if (kursi !== undefined && Array.isArray(kursi)) kendaraan.kursi = kursi;
  if (status) kendaraan.status = status.toUpperCase();

  await kendaraan.save();

  res.json({
    message: 'Data kendaraan berhasil diperbarui',
    data: kendaraan,
  });
};

exports.hapusKendaraan = async (req, res) => {
  const dipakai = await Jadwal.exists({ kendaraan: req.params.id });
  if (dipakai) {
    throw errorHttp(409, 'Kendaraan tidak dapat dihapus karena masih terkait dengan jadwal perjalanan');
  }

  const kendaraan = await Kendaraan.findByIdAndDelete(req.params.id);
  if (!kendaraan) throw errorHttp(404, 'Data kendaraan tidak ditemukan');

  res.json({
    message: 'Data kendaraan berhasil dihapus',
    data: { id: req.params.id },
  });
};
