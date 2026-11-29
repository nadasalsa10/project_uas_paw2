const mongoose = require('mongoose');

const waitingListSchema = new mongoose.Schema(
  {
    pengguna: { type: mongoose.Schema.Types.ObjectId, ref: 'Pengguna', required: true },
    jadwal: { type: mongoose.Schema.Types.ObjectId, ref: 'Jadwal', required: true },
    jumlahPenumpang: { type: Number, default: 1, min: 1, max: 6 },
    catatan: { type: String, trim: true },
    status: {
      type: String,
      enum: ['MENUNGGU', 'TERPENUHI', 'DIBATALKAN'],
      default: 'MENUNGGU',
    },
  },
  { timestamps: true }
);

module.exports = mongoose.model('WaitingList', waitingListSchema, 'waiting_list');
