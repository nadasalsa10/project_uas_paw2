const Pemesanan = require('../models/pemesananModel');
const Jadwal = require('../models/jadwalModel');
const WaitingList = require('../models/waitingListModel');
const { errorHttp } = require('../middlewares/errorHandler');

// Generate kode unik pemesanan tiket (format: TKT-YYYYMMDD-XXXX)
function generateKodeTiket() {
  const tgl = new Date().toISOString().slice(0, 10).replace(/-/g, '');
  const acak = Math.random().toString(36).substring(2, 6).toUpperCase();
  return `TKT-${tgl}-${acak}`;
}

// Ambil daftar kursi yang sudah terpesan pada suatu jadwal
async function ambilKursiTerisi(jadwalId) {
  const pesananAktif = await Pemesanan.find({
    $or: [{ jadwal: jadwalId }, { jadwalPulang: jadwalId }],
    status: { $in: ['MENUNGGU', 'LUNAS'] },
  });

  const terisi = [];
  pesananAktif.forEach((ps) => {
    const sebagaiPulang = ps.jadwalPulang && String(ps.jadwalPulang) === String(jadwalId);
    if (ps.penumpang) {
      ps.penumpang.forEach((p) => {
        const nomor = sebagaiPulang ? p.nomorKursiPulang : p.nomorKursi;
        if (nomor) terisi.push(String(nomor).toUpperCase());
      });
    }
  });
  return terisi;
}

exports.getAllPemesanan = async (req, res) => {
  const filter = {};
  if (req.query.status) filter.status = req.query.status.toUpperCase();

  const daftarPemesanan = await Pemesanan.find(filter)
    .populate('pengguna', 'nama email telepon')
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan', 'sopir'] })
    .populate({ path: 'jadwalPulang', populate: ['rute', 'kendaraan', 'sopir'] })
    .sort({ createdAt: -1 });

  res.json({
    message: 'Berhasil mengambil seluruh data pemesanan',
    total: daftarPemesanan.length,
    data: daftarPemesanan,
  });
};

exports.getPesananSaya = async (req, res) => {
  const pesananSaya = await Pemesanan.find({ pengguna: req.pengguna.id })
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan', 'sopir'] })
    .populate({ path: 'jadwalPulang', populate: ['rute', 'kendaraan', 'sopir'] })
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
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan', 'sopir'] })
    .populate({ path: 'jadwalPulang', populate: ['rute', 'kendaraan', 'sopir'] });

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
  const { jadwalId, jadwalPulangId, tipePerjalanan, penumpang, metodePembayaran } = req.body;

  if (!jadwalId || !penumpang || !Array.isArray(penumpang) || penumpang.length === 0) {
    throw errorHttp(400, 'jadwalId dan daftar penumpang (array) wajib diisi');
  }

  if (penumpang.length > 6) {
    throw errorHttp(400, 'Maksimal pemesanan adalah 6 penumpang per transaksi');
  }

  // Validasi setiap data penumpang
  for (let i = 0; i < penumpang.length; i++) {
    if (!penumpang[i].nama || !String(penumpang[i].nama).trim()) {
      throw errorHttp(400, `Nama penumpang ke-${i + 1} wajib diisi`);
    }
    if (!penumpang[i].nomorKursi || !String(penumpang[i].nomorKursi).trim()) {
      throw errorHttp(400, `Nomor kursi penumpang ke-${i + 1} wajib dipilih`);
    }
  }

  const jadwal = await Jadwal.findById(jadwalId).populate('kendaraan');
  if (!jadwal) throw errorHttp(404, 'Jadwal keberangkatan tidak ditemukan');

  if (['TIBA', 'SELESAI', 'DIBATALKAN'].includes(jadwal.status)) {
    throw errorHttp(400, 'Jadwal ini sudah tidak dapat dipesan (tiba/selesai/dibatalkan)');
  }

  // Cek duplikasi dan validitas kursi berangkat
  const kursiDiminta = penumpang.map((p) => String(p.nomorKursi).trim().toUpperCase());
  const duplikatInput = kursiDiminta.some((item, idx) => kursiDiminta.indexOf(item) !== idx);
  if (duplikatInput) {
    throw errorHttp(400, 'Terdapat nomor kursi ganda dalam formulir penumpang Anda');
  }

  if (jadwal.kendaraan && Array.isArray(jadwal.kendaraan.kursi) && jadwal.kendaraan.kursi.length > 0) {
    const tidakTersedia = kursiDiminta.filter((k) => !jadwal.kendaraan.kursi.includes(k));
    if (tidakTersedia.length > 0) {
      throw errorHttp(400, `Nomor kursi ${tidakTersedia.join(', ')} tidak ada pada armada ini`);
    }
  }

  const kursiTerisiPergi = await ambilKursiTerisi(jadwal._id);
  const bentrokPergi = kursiDiminta.filter((k) => kursiTerisiPergi.includes(k));
  if (bentrokPergi.length > 0) {
    throw errorHttp(409, `Kursi nomor ${bentrokPergi.join(', ')} sudah terisi, silakan pilih kursi lain`);
  }

  // Cek jadwal pulang jika tipe PULANG_PERGI
  let jadwalPulang = null;
  const tipeFinal = jadwalPulangId ? 'PULANG_PERGI' : (tipePerjalanan || 'SEKALI_JALAN');

  if (tipeFinal === 'PULANG_PERGI') {
    if (!jadwalPulangId) {
      throw errorHttp(400, 'jadwalPulangId wajib diisi untuk perjalanan pulang-pergi');
    }
    jadwalPulang = await Jadwal.findById(jadwalPulangId).populate('kendaraan');
    if (!jadwalPulang) throw errorHttp(404, 'Jadwal kepulangan tidak ditemukan');
    if (['TIBA', 'SELESAI', 'DIBATALKAN'].includes(jadwalPulang.status)) {
      throw errorHttp(400, 'Jadwal kepulangan sudah tidak dapat dipesan (tiba/selesai/dibatalkan)');
    }

    const kursiPulangDiminta = penumpang.map((p) =>
      String(p.nomorKursiPulang || p.nomorKursi).trim().toUpperCase()
    );
    const kursiTerisiPulang = await ambilKursiTerisi(jadwalPulang._id);
    const bentrokPulang = kursiPulangDiminta.filter((k) => kursiTerisiPulang.includes(k));
    if (bentrokPulang.length > 0) {
      throw errorHttp(409, `Kursi pulang nomor ${bentrokPulang.join(', ')} sudah terisi`);
    }
  }

  const dataPenumpang = penumpang.map((p) => ({
    nama: String(p.nama).trim(),
    telepon: p.telepon ? String(p.telepon).trim() : '',
    nomorKursi: String(p.nomorKursi).trim().toUpperCase(),
    nomorKursiPulang: jadwalPulang
      ? String(p.nomorKursiPulang || p.nomorKursi).trim().toUpperCase()
      : undefined,
  }));

  const hargaPergi = jadwal.harga || 0;
  const hargaPulang = jadwalPulang ? (jadwalPulang.harga || 0) : 0;
  const totalBayar = (hargaPergi + hargaPulang) * dataPenumpang.length;

  const pemesananBaru = await Pemesanan.create({
    kodePemesanan: generateKodeTiket(),
    pengguna: req.pengguna.id,
    jadwal: jadwal._id,
    jadwalPulang: jadwalPulang ? jadwalPulang._id : null,
    tipePerjalanan: tipeFinal,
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
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan'] })
    .populate({ path: 'jadwalPulang', populate: ['rute', 'kendaraan'] });

  res.status(201).json({
    message: 'Pemesanan tiket berhasil dibuat, silakan selesaikan pembayaran',
    data: hasil,
  });
};

exports.bayarPemesanan = async (req, res) => {
  const pemesanan = await Pemesanan.findById(req.params.id);
  if (!pemesanan) throw errorHttp(404, 'Data pemesanan tidak ditemukan');

  // Hanya pemilik pesanan atau admin yang boleh konfirmasi pembayaran
  if (req.pengguna.peran === 'penumpang' && String(pemesanan.pengguna) !== String(req.pengguna.id)) {
    throw errorHttp(403, 'Anda tidak memiliki akses untuk membayar pesanan ini');
  }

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

  if (pemesanan.status === 'DIBATALKAN') {
    throw errorHttp(400, 'Pemesanan ini sudah dibatalkan sebelumnya');
  }

  pemesanan.status = 'DIBATALKAN';
  if (pemesanan.pembayaran.status === 'MENUNGGU') {
    pemesanan.pembayaran.status = 'GAGAL';
  } else if (pemesanan.pembayaran.status === 'LUNAS') {
    pemesanan.pembayaran.status = 'DIKEMBALIKAN';
  }

  await pemesanan.save();

  // Tandai antrean daftar tunggu jika ada kursi tersedia lagi
  await WaitingList.updateMany(
    { jadwal: pemesanan.jadwal, status: 'MENUNGGU' },
    { status: 'TERPENUHI' }
  );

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
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan', 'sopir'] });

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

  if (pemesanan.sudahCheckIn) {
    return res.json({
      valid: true,
      sudahCheckInSebelumnya: true,
      message: `Tiket sudah pernah check-in pada ${new Date(pemesanan.waktuCheckIn).toLocaleString('id-ID')}`,
      data: pemesanan,
    });
  }

  pemesanan.sudahCheckIn = true;
  pemesanan.waktuCheckIn = new Date();
  await pemesanan.save();

  res.json({
    valid: true,
    sudahCheckInSebelumnya: false,
    message: 'Tiket valid! Penumpang berhasil check-in.',
    data: pemesanan,
  });
};

// ---------- Modul Waiting List (Daftar Tunggu) ----------
exports.gabungWaitingList = async (req, res) => {
  const { jadwalId, jumlahPenumpang, catatan } = req.body;
  if (!jadwalId) throw errorHttp(400, 'jadwalId wajib diisi');

  const jadwal = await Jadwal.findById(jadwalId);
  if (!jadwal) throw errorHttp(404, 'Jadwal tidak ditemukan');

  const sudahAda = await WaitingList.findOne({
    pengguna: req.pengguna.id,
    jadwal: jadwalId,
    status: 'MENUNGGU',
  });
  if (sudahAda) {
    throw errorHttp(409, 'Anda sudah terdaftar di daftar tunggu untuk jadwal ini');
  }

  const entri = await WaitingList.create({
    pengguna: req.pengguna.id,
    jadwal: jadwalId,
    jumlahPenumpang: jumlahPenumpang ? Number(jumlahPenumpang) : 1,
    catatan: catatan ? catatan.trim() : '',
    status: 'MENUNGGU',
  });

  res.status(201).json({
    message: 'Berhasil masuk ke antrean daftar tunggu (waiting list)',
    data: entri,
  });
};

exports.getWaitingList = async (req, res) => {
  const filter = req.pengguna.peran === 'admin' ? {} : { pengguna: req.pengguna.id };
  const daftar = await WaitingList.find(filter)
    .populate('pengguna', 'nama email telepon')
    .populate({ path: 'jadwal', populate: ['rute', 'kendaraan'] })
    .sort({ createdAt: -1 });

  res.json({
    message: 'Berhasil mengambil daftar tunggu',
    total: daftar.length,
    data: daftar,
  });
};

exports.batalWaitingList = async (req, res) => {
  const entri = await WaitingList.findById(req.params.id);
  if (!entri) throw errorHttp(404, 'Data daftar tunggu tidak ditemukan');

  if (req.pengguna.peran !== 'admin' && String(entri.pengguna) !== String(req.pengguna.id)) {
    throw errorHttp(403, 'Anda tidak memiliki akses ke daftar tunggu ini');
  }

  entri.status = 'DIBATALKAN';
  await entri.save();

  res.json({
    message: 'Berhasil keluar dari daftar tunggu',
    data: entri,
  });
};
