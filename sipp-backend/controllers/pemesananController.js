const Pemesanan = require('../models/pemesananModel');
const Jadwal = require('../models/jadwalModel');
const { errorHttp } = require('../middlewares/errorHandler');

// Fungsi helper generate kode unik pemesanan tiket (format: TKT-YYYYMMDD-XXXX)
function generateKodeTiket() {
  const tgl = new Date().toISOString().slice(0, 10).replace(/-/g, '');
  const acak = Math.random().toString(36).substring(2, 6).toUpperCase();
  return `TKT-${tgl}-${acak}`;
}

exports.getAllPemesanan = async (req, res) => {
  const filter = {};
  if (req.query.status) filter.status = req.query.status.toUpperCase();

  const daftarPemesanan = await Pemesanan.find(filter)
    .populate('pengguna', 'nama email telepon')
    .populate({
      path: 'jadwal',
      populate: ['rute', 'kendaraan', 'sopir'],
    })
    .sort({ createdAt: -1 });

  res.json({
    message: 'Berhasil mengambil seluruh data pemesanan',
    total: daftarPemesanan.length,
    data: daftarPemesanan,
  });
};

exports.getPesananSaya = async (req, res) => {
  const pesananSaya = await Pemesanan.find({ pengguna: req.pengguna.id })
    .populate({
      path: 'jadwal',
      populate: ['rute', 'kendaraan', 'sopir'],
    })
    .sort({ createdAt: -1 });

  res.json({
    message: 'Berhasil mengambil riwayat pesanan saya',
    total: pesananSaya.length,
    data: pesananSaya,
  });
};

exports.getPemesananById = async (req, res) => {
  const pemesanan = await Pemesanan.findById(req.params.id)
    .populate('pengguna', 'nama email telepon')
    .populate({
      path: 'jadwal',
      populate: ['rute', 'kendaraan', 'sopir'],
    });

  if (!pemesanan) throw errorHttp(404, 'Data pemesanan tidak ditemukan');

  // Pengguna biasa hanya boleh melihat pesanannya sendiri
  if (req.pengguna.peran === 'penumpang' && String(pemesanan.pengguna._id) !== String(req.pengguna.id)) {
    throw errorHttp(403, 'Anda tidak memiliki akses ke tiket ini');
  }

  res.json({
    message: 'Berhasil mengambil detail pemesanan',
    data: pemesanan,
  });
};

exports.buatPemesanan = async (req, res) => {
  const { jadwalId, penumpang, metodePembayaran } = req.body;

  if (!jadwalId || !penumpang || !Array.isArray(penumpang) || penumpang.length === 0) {
    throw errorHttp(400, 'jadwalId dan daftar penumpang (array) wajib diisi');
  }

  if (penumpang.length > 6) {
    throw errorHttp(400, 'Maksimal pemesanan adalah 6 penumpang per transaksi');
  }

  const jadwal = await Jadwal.findById(jadwalId).populate('kendaraan');
  if (!jadwal) throw errorHttp(404, 'Jadwal perjalanan tidak ditemukan');

  if (['SELESAI', 'DIBATALKAN'].includes(jadwal.status)) {
    throw errorHttp(400, 'Jadwal ini sudah tidak dapat dipesan (selesai/dibatalkan)');
  }

  // Cek ketersediaan nomor kursi yang dipilih
  const kursiDiminta = penumpang.map((p) => String(p.nomorKursi).trim().toUpperCase());

  // Pastikan tidak ada duplikasi nomor kursi dalam input yang sama
  const duplikatInput = kursiDiminta.some((item, idx) => kursiDiminta.indexOf(item) !== idx);
  if (duplikatInput) {
    throw errorHttp(400, 'Terdapat nomor kursi ganda dalam formulir penumpang Anda');
  }

  // Cek apakah nomor kursi sudah diambil orang lain di jadwal ini
  const pesananSebelumnya = await Pemesanan.find({
    jadwal: jadwal._id,
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  });

  const kursiSudahTerisi = [];
  pesananSebelumnya.forEach((ps) => {
    if (ps.penumpang) {
      ps.penumpang.forEach((p) => {
        if (p.nomorKursi) kursiSudahTerisi.push(String(p.nomorKursi).toUpperCase());
      });
    }
  });

  const bentrok = kursiDiminta.filter((k) => kursiSudahTerisi.includes(k));
  if (bentrok.length > 0) {
    throw errorHttp(409, `Kursi nomor ${bentrok.join(', ')} sudah terisi, silakan pilih kursi lain`);
  }

  // Format data penumpang
  const dataPenumpang = penumpang.map((p) => ({
    nama: p.nama ? p.nama.trim() : 'Penumpang',
    telepon: p.telepon ? p.telepon.trim() : '',
    nomorKursi: String(p.nomorKursi).trim().toUpperCase(),
  }));

  const totalBayar = (jadwal.harga || 0) * dataPenumpang.length;

  const pemesananBaru = await Pemesanan.create({
    kodePemesanan: generateKodeTiket(),
    pengguna: req.pengguna.id,
    jadwal: jadwal._id,
    penumpang: dataPenumpang,
    totalBayar,
    status: 'MENUNGGU',
    pembayaran: {
      metode: metodePembayaran || 'TRANSFER_BANK',
      status: 'MENUNGGU',
    },
  });

  const hasil = await Pemesanan.findById(pemesananBaru._id)
    .populate('pengguna', 'nama email telepon')
    .populate({
      path: 'jadwal',
      populate: ['rute', 'kendaraan'],
    });

  res.status(201).json({
    message: 'Pemesanan tiket berhasil dibuat, silakan selesaikan pembayaran',
    data: hasil,
  });
};

exports.bayarPemesanan = async (req, res) => {
  const pemesanan = await Pemesanan.findById(req.params.id);
  if (!pemesanan) throw errorHttp(404, 'Data pemesanan tidak ditemukan');

  if (pemesanan.status === 'LUNAS') {
    throw errorHttp(400, 'Pemesanan ini sudah lunas');
  }

  if (pemesanan.status === 'DIBATALKAN') {
    throw errorHttp(400, 'Pemesanan ini sudah dibatalkan');
  }

  pemesanan.status = 'LUNAS';
  pemesanan.pembayaran.status = 'LUNAS';
  pemesanan.pembayaran.dibayarPada = new Date();
  if (req.body.metode) pemesanan.pembayaran.metode = req.body.metode;

  await pemesanan.save();

  res.json({
    message: 'Pembayaran berhasil dikonfirmasi, tiket Anda telah aktif!',
    data: pemesanan,
  });
};

exports.batalkanPemesanan = async (req, res) => {
  const pemesanan = await Pemesanan.findById(req.params.id);
  if (!pemesanan) throw errorHttp(404, 'Data pemesanan tidak ditemukan');

  // Penumpang hanya boleh membatalkan pesanannya sendiri
  if (req.pengguna.peran === 'penumpang' && String(pemesanan.pengguna) !== String(req.pengguna.id)) {
    throw errorHttp(403, 'Anda tidak memiliki hak untuk membatalkan pesanan ini');
  }

  pemesanan.status = 'DIBATALKAN';
  if (pemesanan.pembayaran.status === 'MENUNGGU') {
    pemesanan.pembayaran.status = 'GAGAL';
  } else if (pemesanan.pembayaran.status === 'LUNAS') {
    pemesanan.pembayaran.status = 'DIKEMBALIKAN';
  }

  await pemesanan.save();

  res.json({
    message: 'Pemesanan berhasil dibatalkan',
    data: pemesanan,
  });
};

exports.validasiTiket = async (req, res) => {
  const { kodePemesanan } = req.body;
  if (!kodePemesanan) throw errorHttp(400, 'kodePemesanan wajib diisi');

  const pemesanan = await Pemesanan.findOne({ kodePemesanan: kodePemesanan.trim().toUpperCase() })
    .populate('pengguna', 'nama email telepon')
    .populate({
      path: 'jadwal',
      populate: ['rute', 'kendaraan', 'sopir'],
    });

  if (!pemesanan) {
    return res.status(404).json({
      valid: false,
      message: 'Kode tiket tidak ditemukan di sistem SIPP',
    });
  }

  if (pemesanan.status !== 'LUNAS') {
    return res.status(400).json({
      valid: false,
      message: `Tiket tidak valid: Status pemesanan adalah ${pemesanan.status}`,
      data: pemesanan,
    });
  }

  res.json({
    valid: true,
    message: 'Tiket valid! Penumpang terkonfirmasi.',
    data: pemesanan,
  });
};
