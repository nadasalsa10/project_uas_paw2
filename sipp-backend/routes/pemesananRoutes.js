const express = require('express');
const router = express.Router();
const pemesananController = require('../controllers/pemesananController');
const cekToken = require('../middlewares/cekToken');
const cekPeran = require('../middlewares/cekPeran');

// Antrean daftar tunggu (waiting list)
router.get('/waiting-list', cekToken, pemesananController.getWaitingList);
router.post('/waiting-list', cekToken, pemesananController.gabungWaitingList);
router.delete('/waiting-list/:id', cekToken, pemesananController.batalWaitingList);

// Validasi tiket / scan QR (dapat diakses sopir & admin)
router.post('/validasi', cekToken, cekPeran('admin', 'sopir'), pemesananController.validasiTiket);

// Riwayat pesanan saya (khusus pengguna yang sedang login)
router.get('/saya', cekToken, pemesananController.getPesananSaya);

// Detail pemesanan berdasarkan ID
router.get('/:id', cekToken, pemesananController.getPemesananById);

// Buat pemesanan tiket baru
router.post('/', cekToken, pemesananController.buatPemesanan);

// Bayar pemesanan tiket (simulasi pembayaran)
router.patch('/:id/bayar', cekToken, pemesananController.bayarPemesanan);

// Batalkan pemesanan tiket
router.patch('/:id/batal', cekToken, pemesananController.batalkanPemesanan);

// Lihat seluruh pemesanan (khusus admin)
router.get('/', cekToken, cekPeran('admin'), pemesananController.getAllPemesanan);

module.exports = router;
