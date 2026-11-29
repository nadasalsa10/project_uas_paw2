const express = require('express');
const router = express.Router();
const kendaraanController = require('../controllers/kendaraanController');
const cekToken = require('../middlewares/cekToken');
const cekPeran = require('../middlewares/cekPeran');

// Endpoint publik
router.get('/', kendaraanController.getAllKendaraan);
router.get('/:id', kendaraanController.getKendaraanById);

// Endpoint terproteksi khusus admin
router.post('/', cekToken, cekPeran('admin'), kendaraanController.tambahKendaraan);
router.put('/:id', cekToken, cekPeran('admin'), kendaraanController.ubahKendaraan);
router.delete('/:id', cekToken, cekPeran('admin'), kendaraanController.hapusKendaraan);

module.exports = router;
