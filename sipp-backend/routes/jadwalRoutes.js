const express = require('express');
const router = express.Router();
const jadwalController = require('../controllers/jadwalController');
const cekToken = require('../middlewares/cekToken');
const cekPeran = require('../middlewares/cekPeran');

// Endpoint publik
router.get('/', jadwalController.getAllJadwal);
router.get('/:id', jadwalController.getJadwalById);

// Endpoint update status (bisa diakses oleh admin atau sopir yang bertugas)
router.patch('/:id/status', cekToken, cekPeran('admin', 'sopir'), jadwalController.updateStatusJadwal);

// Endpoint khusus admin
router.post('/', cekToken, cekPeran('admin'), jadwalController.tambahJadwal);
router.put('/:id', cekToken, cekPeran('admin'), jadwalController.ubahJadwal);
router.delete('/:id', cekToken, cekPeran('admin'), jadwalController.hapusJadwal);

module.exports = router;
