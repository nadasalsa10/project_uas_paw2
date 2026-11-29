const express = require('express');
const router = express.Router();
const ruteController = require('../controllers/ruteController');
const cekToken = require('../middlewares/cekToken');
const cekPeran = require('../middlewares/cekPeran');

// Endpoint publik
router.get('/', ruteController.getAllRute);
router.get('/:id', ruteController.getRuteById);

// Endpoint terproteksi khusus admin
router.post('/', cekToken, cekPeran('admin'), ruteController.tambahRute);
router.put('/:id', cekToken, cekPeran('admin'), ruteController.ubahRute);
router.delete('/:id', cekToken, cekPeran('admin'), ruteController.hapusRute);

module.exports = router;
