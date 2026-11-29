const express = require('express');
const router = express.Router();
const authController = require('../controllers/authController');
const cekToken = require('../middlewares/cekToken');
const cekPeran = require('../middlewares/cekPeran');

router.post('/register', authController.register);
router.post('/login', authController.login);
router.get('/profil', cekToken, authController.profil);
router.put('/profil', cekToken, authController.updateProfil);
router.get('/pengguna', cekToken, cekPeran('admin'), authController.getAllPengguna);

module.exports = router;
