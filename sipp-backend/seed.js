require('dotenv').config();

const mongoose = require('mongoose');
const bcrypt = require('bcryptjs');

const Pengguna = require('./models/penggunaModel');
const Rute = require('./models/ruteModel');
const Kendaraan = require('./models/kendaraanModel');
const Jadwal = require('./models/jadwalModel');

const mongoURI = process.env.MONGODB_URI || 'mongodb://localhost:27017/project-uas-paw2';

async function jalankanSeeder() {
  try {
    await mongoose.connect(mongoURI);
    console.log('Terhubung ke MongoDB untuk seeding data awal...');

    const passwordDefault = await bcrypt.hash('password123', 10);

    // 1. Seed Pengguna (Admin, Sopir, Penumpang)
    const daftarPengguna = [
      {
        nama: 'Admin SIPP',
        email: 'admin@sipp.id',
        kataSandi: passwordDefault,
        peran: 'admin',
        telepon: '081234567800',
      },
      {
        nama: 'Customer Demo',
        email: 'customerdemo@gmail.com',
        kataSandi: passwordDefault,
        peran: 'penumpang',
        telepon: '0895393859635',
      },
      {
        nama: 'Driver Demo',
        email: 'driverdemo@gmail.com',
        kataSandi: passwordDefault,
        peran: 'sopir',
        telepon: '081234567802',
        nomorSim: 'SIM-A1-00001',
      },
      {
        nama: 'Nada Salsabilah',
        email: 'neocity234@gmail.com',
        kataSandi: passwordDefault,
        peran: 'sopir',
        telepon: '089503215283',
        nomorSim: 'SIM-A1-12345',
      },
      {
        nama: 'Aqila Nike Indriani',
        email: 'aqilanike@gmail.com',
        kataSandi: passwordDefault,
        peran: 'sopir',
        telepon: '0898478634345',
        nomorSim: 'SIM-A3-12345',
      },
    ];

    const sopirTersimpan = [];
    for (const data of daftarPengguna) {
      let user = await Pengguna.findOne({ email: data.email });
      if (!user) {
        user = await Pengguna.create(data);
      }
      if (user.peran === 'sopir') {
        sopirTersimpan.push(user);
      }
    }
    console.log('Data pengguna siap (admin@sipp.id, customerdemo@gmail.com, driverdemo@gmail.com).');

    // 2. Seed Rute Perjalanan
    const daftarRute = [
      { asal: 'Palembang', tujuan: 'Jambi', jarakKm: 275, durasiMenit: 360, hargaDasar: 200000 },
      { asal: 'Jambi', tujuan: 'Palembang', jarakKm: 275, durasiMenit: 360, hargaDasar: 200000 },
      { asal: 'Palembang', tujuan: 'Lahat', jarakKm: 220, durasiMenit: 300, hargaDasar: 150000 },
      { asal: 'Lahat', tujuan: 'Palembang', jarakKm: 220, durasiMenit: 300, hargaDasar: 150000 },
      { asal: 'Palembang', tujuan: 'Bandar Lampung', jarakKm: 365, durasiMenit: 300, hargaDasar: 220000 },
      { asal: 'Bandar Lampung', tujuan: 'Palembang', jarakKm: 365, durasiMenit: 300, hargaDasar: 220000 },
    ];

    const ruteTersimpan = [];
    for (const r of daftarRute) {
      let rute = await Rute.findOne({ asal: r.asal, tujuan: r.tujuan });
      if (!rute) {
        rute = await Rute.create(r);
      }
      ruteTersimpan.push(rute);
    }
    console.log(`Data ${ruteTersimpan.length} rute perjalanan siap.`);

    // 3. Seed Armada Kendaraan
    const daftarKendaraan = [
      {
        nama: 'Toyota Hiace Executive',
        tipe: 'Executive Van',
        platNomor: 'BG 1234 XX',
        kapasitas: 12,
        fasilitas: ['AC', 'Reclining Seats', 'USB Charger', 'Air Mineral'],
        kursi: ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B'],
        status: 'AKTIF',
      },
      {
        nama: 'Isuzu Elf Long Luxury',
        tipe: 'Minibus Long',
        platNomor: 'BG 7777 AB',
        kapasitas: 14,
        fasilitas: ['AC', 'TV LED', 'Reclining Seats', 'Power Socket', 'Selimut'],
        kursi: ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B', '6A', '6B', '7A', '7B'],
        status: 'AKTIF',
      },
      {
        nama: 'Toyota Hiace Premio VIP',
        tipe: 'VIP Shuttle',
        platNomor: 'BG 9999 CD',
        kapasitas: 10,
        fasilitas: ['Captain Seats', 'AC Dual Zone', 'Free WiFi', 'Air Mineral'],
        kursi: ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B'],
        status: 'AKTIF',
      },
    ];

    const kendaraanTersimpan = [];
    for (const k of daftarKendaraan) {
      let veh = await Kendaraan.findOne({ platNomor: k.platNomor });
      if (!veh) {
        veh = await Kendaraan.create(k);
      }
      kendaraanTersimpan.push(veh);
    }
    console.log(`Data ${kendaraanTersimpan.length} kendaraan siap.`);

    // 4. Seed Jadwal Keberangkatan (Hari ini + 5 hari ke depan)
    const jamSlots = [8, 14, 20];
    const hariIni = new Date();
    hariIni.setHours(0, 0, 0, 0);

    let jumlahJadwalBaru = 0;
    for (let offsetHari = 0; offsetHari <= 5; offsetHari++) {
      for (let rIdx = 0; rIdx < ruteTersimpan.length; rIdx++) {
        const rute = ruteTersimpan[rIdx];
        const jam = jamSlots[(rIdx + offsetHari) % jamSlots.length];

        const waktuBerangkat = new Date(hariIni);
        waktuBerangkat.setDate(hariIni.getDate() + offsetHari);
        waktuBerangkat.setHours(jam, 0, 0, 0);

        const waktuTiba = new Date(waktuBerangkat.getTime() + rute.durasiMenit * 60000);
        const kendaraan = kendaraanTersimpan[(rIdx + offsetHari) % kendaraanTersimpan.length];
        const sopir = sopirTersimpan[(rIdx + offsetHari) % sopirTersimpan.length];

        const sudahAda = await Jadwal.findOne({
          rute: rute._id,
          waktuBerangkat,
        });

        if (!sudahAda) {
          await Jadwal.create({
            rute: rute._id,
            kendaraan: kendaraan._id,
            sopir: sopir ? sopir._id : null,
            waktuBerangkat,
            waktuTiba,
            harga: rute.hargaDasar,
            status: 'MENUNGGU',
          });
          jumlahJadwalBaru++;
        }
      }
    }

    console.log(`Seeder selesai! (${jumlahJadwalBaru} jadwal baru ditambahkan)`);
    process.exit(0);
  } catch (err) {
    console.error('Gagal menjalankan seeder:', err.message);
    process.exit(1);
  }
}

jalankanSeeder();
