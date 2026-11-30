const API_BASE = window.location.protocol === 'file:' ? 'http://localhost:3000' : '';

const state = {
  token: localStorage.getItem('sipp_token') || '',
  user: JSON.parse(localStorage.getItem('sipp_user') || 'null'),
  halaman: 'beranda',
  ruteList: [],
  kendaraanList: [],
  jadwalList: [],
  sopirList: [],
  pesananSaya: [],
  waitingListSaya: [],
  semuaPemesanan: [],
  filterCari: {
    asal: '',
    tujuan: '',
    tanggal: '',
    tanggalPulang: '',
    tipePerjalanan: 'SEKALI_JALAN',
    jumlahPenumpang: 1,
  },
  bookingDraft: {
    jadwalPergi: null,
    jadwalPulang: null,
    kursiTerpesanPergi: [],
    kursiTerpesanPulang: [],
    kursiDipilihPergi: [],
    kursiDipilihPulang: [],
    langkah: 1,
  },
  adminTab: 'rute',
};

// ---------- Lenis + GSAP ScrollTrigger + Motion Setup ----------
let lenisInstance = null;

function setupSmoothScroll() {
  if (lenisInstance || !window.Lenis || !window.gsap || !window.ScrollTrigger) return;
  gsap.registerPlugin(ScrollTrigger);
  lenisInstance = new Lenis({
    duration: 1.15,
    easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
    smoothWheel: true,
  });
  lenisInstance.on('scroll', ScrollTrigger.update);
  gsap.ticker.add((time) => {
    lenisInstance.raf(time * 1000);
  });
  gsap.ticker.lagSmoothing(0);
}

function splitWordsAndAnimate() {
  if (!window.gsap || !window.ScrollTrigger) return;
  gsap.registerPlugin(ScrollTrigger);

  document.querySelectorAll('#appMain h1, #appMain h2, #appMain h3').forEach((el) => {
    if (el.dataset.wordsInit) return;
    el.dataset.wordsInit = '1';

    const originalNodes = Array.from(el.childNodes);
    const fragment = document.createDocumentFragment();
    originalNodes.forEach((node) => {
      if (node.nodeType === Node.TEXT_NODE) {
        node.textContent.split(/(\s+)/).forEach((part) => {
          if (!part) return;
          if (/^\s+$/.test(part)) {
            fragment.appendChild(document.createTextNode(' '));
          } else {
            const outer = document.createElement('span');
            outer.className = 'inline-block overflow-hidden align-bottom';
            const inner = document.createElement('span');
            inner.className = 'gsap-word inline-block will-change-transform';
            inner.textContent = part;
            outer.appendChild(inner);
            fragment.appendChild(outer);
          }
        });
      } else {
        fragment.appendChild(node.cloneNode(true));
      }
    });

    el.innerHTML = '';
    el.appendChild(fragment);

    const words = el.querySelectorAll('.gsap-word');
    if (words.length) {
      gsap.fromTo(
        words,
        { yPercent: 115, opacity: 0 },
        {
          yPercent: 0,
          opacity: 1,
          duration: 0.65,
          stagger: 0.055,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: el,
            start: 'top 93%',
            once: true,
          },
        }
      );
    }
  });
  ScrollTrigger.refresh();
}

function setupMotionCards() {
  if (!window.Motion) return;
  const { animate, inView } = window.Motion;

  let idx = 0;
  document.querySelectorAll('#appMain div[class*="rounded-2xl"], #appMain form[class*="rounded-2xl"]').forEach((card) => {
    if (card.dataset.motionCard) return;
    if (card.parentElement && card.parentElement.closest('[data-motion-card]')) return;
    const rect = card.getBoundingClientRect();
    if (rect.width < 120 || rect.height < 56) return;

    card.dataset.motionCard = '1';
    card.style.transitionProperty = 'color, background-color, border-color, box-shadow';
    const delay = Math.min((idx % 6) * 0.05, 0.25);
    idx++;

    card.style.opacity = '0';
    card.style.transform = 'translateY(18px)';

    inView(
      card,
      () => {
        animate(
          card,
          { opacity: [0, 1], y: [18, 0] },
          { duration: 0.45, delay, easing: [0.22, 1, 0.36, 1] }
        );
      },
      { amount: 0.04 }
    );

    card.addEventListener('mouseenter', () => {
      animate(card, { y: -3, scale: 1.008 }, { duration: 0.2, easing: 'ease-out' });
    });
    card.addEventListener('mouseleave', () => {
      animate(card, { y: 0, scale: 1 }, { duration: 0.2, easing: 'ease-out' });
    });
  });

  document.querySelectorAll('#appMain button[type="submit"], #appMain button[class*="rounded-xl"], header button[class*="rounded-lg"]').forEach((btn) => {
    if (btn.dataset.motionTile) return;
    btn.dataset.motionTile = '1';
    btn.style.transitionProperty = 'color, background-color, border-color, box-shadow';

    btn.addEventListener('mouseenter', () => {
      animate(btn, { y: -2, scale: 1.02 }, { duration: 0.16, easing: 'ease-out' });
    });
    btn.addEventListener('mouseleave', () => {
      animate(btn, { y: 0, scale: 1 }, { duration: 0.16, easing: 'ease-out' });
    });
    btn.addEventListener('mousedown', () => {
      animate(btn, { scale: 0.97 }, { duration: 0.09 });
    });
    btn.addEventListener('mouseup', () => {
      animate(btn, { scale: 1.02 }, { duration: 0.1 });
    });
  });
}

function initAnimations() {
  setupSmoothScroll();
  requestAnimationFrame(() => {
    splitWordsAndAnimate();
    setupMotionCards();
  });
}

// ---------- Helper HTTP & Toast ----------
async function apiFetch(endpoint, options = {}) {
  const headers = { ...(options.headers || {}) };
  if (!(options.body instanceof FormData)) {
    headers['Content-Type'] = 'application/json';
  }
  if (state.token) {
    headers['Authorization'] = `Bearer ${state.token}`;
  }

  const res = await fetch(`${API_BASE}${endpoint}`, { ...options, headers });
  const data = await res.json().catch(() => ({}));

  if (!res.ok) {
    if (res.status === 401 && state.token && !endpoint.includes('/auth/login')) {
      keluarAkun(false);
    }
    throw new Error(data.message || `Request gagal (${res.status})`);
  }
  return data;
}

function showToast(pesan, tipe = 'success') {
  const box = document.getElementById('toastBox');
  const warna =
    tipe === 'error'
      ? 'bg-rose-600 text-white'
      : tipe === 'info'
      ? 'bg-blue-600 text-white'
      : 'bg-emerald-600 text-white';
  const ikon =
    tipe === 'error' ? 'fa-circle-exclamation' : tipe === 'info' ? 'fa-circle-info' : 'fa-circle-check';

  const el = document.createElement('div');
  el.className = `${warna} px-4 py-3 rounded-xl shadow-lg text-xs font-semibold flex items-center space-x-2 pointer-events-auto`;
  el.innerHTML = `<i class="fa-solid ${ikon}"></i><span>${pesan}</span>`;
  box.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

function formatRupiah(angka) {
  return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
}

function formatWaktu(iso) {
  if (!iso) return '-';
  return new Date(iso).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
}

function formatJam(iso) {
  if (!iso) return '-';
  return new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
}

function bukaModal(html) {
  const overlay = document.getElementById('modalOverlay');
  document.getElementById('modalCard').innerHTML = html;
  overlay.classList.remove('hidden');
  overlay.classList.add('flex');
  if (lenisInstance) lenisInstance.stop();
}

function tutupModal() {
  const overlay = document.getElementById('modalOverlay');
  overlay.classList.add('hidden');
  overlay.classList.remove('flex');
  if (lenisInstance) lenisInstance.start();
}

// ---------- Navigasi & Autentikasi ----------
function renderNavbar() {
  const navLinks = document.getElementById('navLinks');
  const mobileNav = document.getElementById('mobileNav');
  const navAuth = document.getElementById('navAuth');

  const peran = state.user?.peran;
  const links = [];

  if (peran === 'admin') {
    links.push({ id: 'admin', label: 'Portal Admin', icon: 'fa-shield-halved' });
    links.push({ id: 'beranda', label: 'Lihat Jadwal Publik', icon: 'fa-calendar-days' });
  } else if (peran === 'sopir') {
    links.push({ id: 'sopir', label: 'Portal Sopir & Scan QR', icon: 'fa-steering-wheel' });
    links.push({ id: 'beranda', label: 'Jadwal Umum', icon: 'fa-calendar-days' });
  } else {
    links.push({ id: 'beranda', label: 'Cari Travel', icon: 'fa-magnifying-glass' });
    if (state.user) {
      links.push({ id: 'pesanan', label: 'Pesanan Saya', icon: 'fa-ticket' });
    }
  }

  navLinks.innerHTML = links
    .map(
      (l) => `
    <button onclick="gantiHalaman('${l.id}')" class="px-3 py-1.5 rounded-lg transition ${
        state.halaman === l.id ? 'bg-blue-700 text-white font-bold' : 'text-blue-100 hover:text-white'
      }">
      <i class="fa-solid ${l.icon} mr-1"></i> ${l.label}
    </button>`
    )
    .join('');

  mobileNav.innerHTML = links
    .map(
      (l) => `
    <button onclick="gantiHalaman('${l.id}')" class="whitespace-nowrap py-1 ${
        state.halaman === l.id ? 'text-white font-bold border-b-2 border-blue-400' : 'text-blue-200'
      }">
      ${l.label}
    </button>`
    )
    .join('');

  if (state.user) {
    navAuth.innerHTML = `
      <span class="hidden sm:inline text-xs bg-blue-800 px-3 py-1.5 rounded-lg font-semibold">
        <i class="fa-solid fa-user mr-1"></i> ${state.user.nama} (${state.user.peran})
      </span>
      <button onclick="keluarAkun(true)" class="bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold px-3 py-1.5 rounded-lg transition">
        Keluar
      </button>`;
  } else {
    navAuth.innerHTML = `
      <button onclick="gantiHalaman('login')" class="bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition">
        Masuk / Daftar
      </button>`;
  }
}

async function gantiHalaman(nama) {
  state.halaman = nama;
  renderNavbar();
  if (lenisInstance) lenisInstance.scrollTo(0, { immediate: true });
  else window.scrollTo(0, 0);
  const main = document.getElementById('appMain');
  main.innerHTML = `<div class="p-12 text-center text-gray-500 text-sm"><i class="fa-solid fa-spinner fa-spin mr-2"></i>Memuat data...</div>`;

  try {
    if (nama === 'login') renderLogin();
    else if (nama === 'beranda') await renderBeranda();
    else if (nama === 'pesanan') await renderPesananSaya();
    else if (nama === 'sopir') await renderPortalSopir();
    else if (nama === 'admin') await renderPortalAdmin();

    initAnimations();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function simpanSesi(token, user) {
  state.token = token;
  state.user = user;
  localStorage.setItem('sipp_token', token);
  localStorage.setItem('sipp_user', JSON.stringify(user));
}

function keluarAkun(tampilkanPesan = true) {
  state.token = '';
  state.user = null;
  localStorage.removeItem('sipp_token');
  localStorage.removeItem('sipp_user');
  if (tampilkanPesan) showToast('Anda telah keluar dari akun', 'info');
  gantiHalaman('beranda');
}

// ---------- Halaman Login & Register ----------
function renderLogin(tab = 'login') {
  const main = document.getElementById('appMain');
  main.innerHTML = `
    <div class="max-w-md mx-auto my-10 bg-white rounded-2xl shadow-xl border border-gray-100 overflow-hidden">
      <div class="bg-gradient-to-r from-blue-800 to-indigo-900 p-6 text-center text-white">
        <h2 class="text-xl font-extrabold">Portal Akun SIPP</h2>
        <p class="text-xs text-blue-200 mt-1">Terhubung dengan Express.js JWT Authentication</p>
      </div>

      <div class="flex border-b border-gray-100 text-xs font-bold">
        <button onclick="renderLogin('login'); initAnimations();" class="flex-1 py-3 ${tab === 'login' ? 'text-blue-700 border-b-2 border-blue-700 bg-blue-50/40' : 'text-gray-500'}">Masuk</button>
        <button onclick="renderLogin('register'); initAnimations();" class="flex-1 py-3 ${tab === 'register' ? 'text-blue-700 border-b-2 border-blue-700 bg-blue-50/40' : 'text-gray-500'}">Daftar Baru</button>
      </div>

      <div class="p-6">
        ${
          tab === 'login'
            ? `
          <form onsubmit="prosesLogin(event)" class="space-y-4">
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
              <input id="loginEmail" type="email" required placeholder="email@contoh.com" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi</label>
              <input id="loginPass" type="password" required placeholder="••••••" class="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl text-sm transition">Masuk Sekarang</button>
          </form>
          <div class="mt-5 pt-4 border-t border-gray-100">
            <p class="text-[11px] font-bold text-gray-500 uppercase mb-2">Isi Cepat Akun Demo (Seeder):</p>
            <div class="grid grid-cols-3 gap-2 text-[11px]">
              <button type="button" onclick="isiDemo('customerdemo@gmail.com','password123')" class="bg-blue-50 text-blue-700 font-semibold py-1.5 rounded-lg hover:bg-blue-100">Customer</button>
              <button type="button" onclick="isiDemo('driverdemo@gmail.com','password123')" class="bg-amber-50 text-amber-700 font-semibold py-1.5 rounded-lg hover:bg-amber-100">Sopir</button>
              <button type="button" onclick="isiDemo('admin@sipp.id','password123')" class="bg-slate-100 text-slate-800 font-semibold py-1.5 rounded-lg hover:bg-slate-200">Admin</button>
            </div>
          </div>`
            : `
          <form onsubmit="prosesRegister(event)" class="space-y-3">
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Peran Akun</label>
              <select id="regPeran" onchange="toggleFieldRegister()" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm">
                <option value="penumpang">Customer / Penumpang</option>
                <option value="sopir">Driver / Sopir</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Nama Lengkap</label>
              <input id="regNama" type="text" required class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Email</label>
              <input id="regEmail" type="email" required class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Nomor HP / WhatsApp</label>
              <input id="regTelp" type="text" class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div id="wrapSim" class="hidden">
              <label class="block text-xs font-bold text-gray-700 mb-1">Nomor SIM</label>
              <input id="regSim" type="text" placeholder="SIM-A1-xxxxx" class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div id="wrapKodeAdmin" class="hidden">
              <label class="block text-xs font-bold text-gray-700 mb-1">Kode Verifikasi Admin</label>
              <input id="regKodeAdmin" type="password" placeholder="Masukkan kode admin" class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-700 mb-1">Kata Sandi (min. 6 karakter)</label>
              <input id="regPass" type="password" minlength="6" required class="w-full border border-gray-300 rounded-xl px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-2.5 rounded-xl text-sm transition">Daftar Akun</button>
          </form>`
        }
      </div>
    </div>`;
}

function isiDemo(email, pass) {
  document.getElementById('loginEmail').value = email;
  document.getElementById('loginPass').value = pass;
}

function toggleFieldRegister() {
  const peran = document.getElementById('regPeran').value;
  document.getElementById('wrapSim').classList.toggle('hidden', peran !== 'sopir');
  document.getElementById('wrapKodeAdmin').classList.toggle('hidden', peran !== 'admin');
}

async function prosesLogin(e) {
  e.preventDefault();
  try {
    const email = document.getElementById('loginEmail').value;
    const kataSandi = document.getElementById('loginPass').value;
    const res = await apiFetch('/api/auth/login', {
      method: 'POST',
      body: JSON.stringify({ email, kataSandi }),
    });
    simpanSesi(res.token, res.data);
    showToast(`Selamat datang, ${res.data.nama}!`);
    if (res.data.peran === 'admin') gantiHalaman('admin');
    else if (res.data.peran === 'sopir') gantiHalaman('sopir');
    else gantiHalaman('beranda');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function prosesRegister(e) {
  e.preventDefault();
  try {
    const payload = {
      peran: document.getElementById('regPeran').value,
      nama: document.getElementById('regNama').value,
      email: document.getElementById('regEmail').value,
      telepon: document.getElementById('regTelp').value,
      nomorSim: document.getElementById('regSim').value,
      kodeAdmin: document.getElementById('regKodeAdmin').value,
      kataSandi: document.getElementById('regPass').value,
    };
    const res = await apiFetch('/api/auth/register', {
      method: 'POST',
      body: JSON.stringify(payload),
    });
    simpanSesi(res.token, res.data);
    showToast('Registrasi berhasil!');
    if (res.data.peran === 'admin') gantiHalaman('admin');
    else if (res.data.peran === 'sopir') gantiHalaman('sopir');
    else gantiHalaman('beranda');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ---------- Halaman Beranda & Pencarian Jadwal (Customer) ----------
async function renderBeranda() {
  const [ruteRes, jadwalRes] = await Promise.all([
    apiFetch('/api/rute'),
    apiFetch(buildJadwalQuery()),
  ]);
  state.ruteList = ruteRes.data || [];
  state.jadwalList = jadwalRes.data || [];

  const kotaAsal = [...new Set(state.ruteList.map((r) => r.asal))];
  const kotaTujuan = [...new Set(state.ruteList.map((r) => r.tujuan))];

  const main = document.getElementById('appMain');
  main.innerHTML = `
    <div class="bg-gradient-to-br from-sipp-900 via-blue-900 to-indigo-900 text-white pt-8 pb-14 px-4 shadow-xl">
      <div class="max-w-4xl mx-auto">
        <div class="text-center mb-6">
          <span class="bg-blue-600/50 border border-blue-400/30 text-blue-100 text-xs px-3 py-1 rounded-full font-semibold uppercase">Layanan Travel Antar Kota</span>
          <h1 class="text-2xl sm:text-4xl font-extrabold mt-3">Pesan Tiket Travel Pulang-Pergi</h1>
          <p class="text-xs sm:text-sm text-blue-200 mt-1">Terhubung langsung ke REST API Express & MongoDB</p>
        </div>

        <form onsubmit="cariJadwal(event)" class="bg-white text-gray-800 rounded-2xl shadow-2xl p-5 border border-gray-100">
          <div class="flex space-x-2 bg-gray-100 p-1 rounded-xl mb-4 max-w-xs text-xs">
            <button type="button" onclick="setTipePerjalanan('SEKALI_JALAN')" class="flex-1 py-1.5 rounded-lg transition ${state.filterCari.tipePerjalanan === 'SEKALI_JALAN' ? 'bg-blue-600 text-white font-bold shadow' : 'text-gray-600'}">Sekali Jalan</button>
            <button type="button" onclick="setTipePerjalanan('PULANG_PERGI')" class="flex-1 py-1.5 rounded-lg transition ${state.filterCari.tipePerjalanan === 'PULANG_PERGI' ? 'bg-blue-600 text-white font-bold shadow' : 'text-gray-600'}">Pulang-Pergi</button>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div>
              <label class="block font-bold text-gray-700 mb-1">Kota Asal</label>
              <select id="cariAsal" class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-gray-50 font-semibold">
                <option value="">Semua Kota Asal</option>
                ${kotaAsal.map((k) => `<option value="${k}" ${state.filterCari.asal === k ? 'selected' : ''}>${k}</option>`).join('')}
              </select>
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">Kota Tujuan</label>
              <select id="cariTujuan" class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-gray-50 font-semibold">
                <option value="">Semua Kota Tujuan</option>
                ${kotaTujuan.map((k) => `<option value="${k}" ${state.filterCari.tujuan === k ? 'selected' : ''}>${k}</option>`).join('')}
              </select>
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">Tanggal Berangkat</label>
              <input id="cariTanggal" type="date" value="${state.filterCari.tanggal}" class="w-full border border-gray-300 rounded-xl px-3 py-2 bg-gray-50 font-semibold">
            </div>
            <div>
              <label class="block font-bold text-gray-700 mb-1">Penumpang</label>
              <select id="cariPenumpang" class="w-full border border-gray-300 rounded-xl px-3 py-2.5 bg-gray-50 font-semibold">
                ${[1, 2, 3, 4, 5, 6].map((n) => `<option value="${n}" ${state.filterCari.jumlahPenumpang == n ? 'selected' : ''}>${n} Penumpang</option>`).join('')}
              </select>
            </div>
          </div>

          <div class="flex flex-col sm:flex-row gap-2 mt-4">
            <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-sm shadow transition">
              <i class="fa-solid fa-magnifying-glass mr-1"></i> Cari Jadwal Travel
            </button>
            <button type="button" onclick="resetFilterJadwal()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold px-4 py-3 rounded-xl text-xs transition">
              Reset Filter
            </button>
          </div>
        </form>
      </div>
    </div>

    <div class="max-w-5xl mx-auto px-4 py-8">
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-lg font-bold text-gray-900"><i class="fa-solid fa-route text-blue-600 mr-2"></i>Jadwal Tersedia (${state.jadwalList.length})</h2>
        ${
          state.filterCari.tipePerjalanan === 'PULANG_PERGI' && state.bookingDraft.jadwalPergi
            ? `<span class="text-xs bg-blue-100 text-blue-800 px-3 py-1 rounded-full font-bold">Jadwal pergi dipilih — Sekarang pilih jadwal pulang</span>`
            : ''
        }
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        ${
          state.jadwalList.length === 0
            ? `<div class="col-span-2 bg-white border border-gray-200 rounded-2xl p-8 text-center text-gray-500 text-sm">Belum ada jadwal perjalanan yang sesuai filter.</div>`
            : state.jadwalList.map((j) => renderKartuJadwal(j)).join('')
        }
      </div>
    </div>`;
}

function buildJadwalQuery() {
  const params = new URLSearchParams();
  if (state.filterCari.asal) params.set('asal', state.filterCari.asal);
  if (state.filterCari.tujuan) params.set('tujuan', state.filterCari.tujuan);
  if (state.filterCari.tanggal) params.set('tanggal', state.filterCari.tanggal);
  const qs = params.toString();
  return `/api/jadwal${qs ? '?' + qs : ''}`;
}

function setTipePerjalanan(tipe) {
  state.filterCari.tipePerjalanan = tipe;
  state.bookingDraft.jadwalPergi = null;
  state.bookingDraft.jadwalPulang = null;
  renderBeranda().then(initAnimations);
}

function cariJadwal(e) {
  e.preventDefault();
  state.filterCari.asal = document.getElementById('cariAsal').value;
  state.filterCari.tujuan = document.getElementById('cariTujuan').value;
  state.filterCari.tanggal = document.getElementById('cariTanggal').value;
  state.filterCari.jumlahPenumpang = Number(document.getElementById('cariPenumpang').value);
  renderBeranda().then(initAnimations);
}

function resetFilterJadwal() {
  state.filterCari.asal = '';
  state.filterCari.tujuan = '';
  state.filterCari.tanggal = '';
  renderBeranda().then(initAnimations);
}

function renderKartuJadwal(j) {
  const sisa = j.sisaKursi ?? 0;
  const cukup = sisa >= state.filterCari.jumlahPenumpang;
  return `
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between">
      <div>
        <div class="flex justify-between items-start border-b border-gray-100 pb-3 mb-3">
          <div>
            <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md inline-block">
              ${j.rute?.asal || '-'} <i class="fa-solid fa-arrow-right text-[10px] mx-1"></i> ${j.rute?.tujuan || '-'}
            </span>
            <h4 class="font-extrabold text-gray-900 text-base mt-1.5">${formatWaktu(j.waktuBerangkat)}</h4>
            <p class="text-[11px] text-gray-500">Estimasi tiba: ${formatJam(j.waktuTiba)} WIB</p>
          </div>
          <div class="text-right">
            <span class="text-[11px] text-gray-400 block">Harga / Kursi</span>
            <span class="font-black text-emerald-600 text-base">${formatRupiah(j.harga)}</span>
          </div>
        </div>
        <div class="text-xs text-gray-600 space-y-1 mb-4">
          <p><i class="fa-solid fa-bus text-gray-400 w-4"></i> ${j.kendaraan?.nama || '-'} (${j.kendaraan?.platNomor || '-'})</p>
          <p><i class="fa-solid fa-user-tie text-gray-400 w-4"></i> Sopir: ${j.sopir?.nama || 'Menunggu Penugasan'}</p>
          <p><i class="fa-solid fa-chair text-gray-400 w-4"></i> Sisa Kursi: <strong class="${cukup ? 'text-emerald-600' : 'text-rose-600'}">${sisa} tersedia</strong> | Status: <span class="font-semibold">${j.status}</span></p>
        </div>
      </div>

      <div class="flex gap-2">
        ${
          cukup && ['MENUNGGU', 'BOARDING'].includes(j.status)
            ? `<button onclick="mulaiPemesanan('${j._id}')" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs py-2.5 rounded-xl transition">Pesan Kursi</button>`
            : `<button onclick="gabungWaitingList('${j._id}')" class="flex-1 bg-amber-500 hover:bg-amber-600 text-white font-bold text-xs py-2.5 rounded-xl transition">Gabung Waiting List</button>`
        }
      </div>
    </div>`;
}

async function gabungWaitingList(jadwalId) {
  if (!state.user) {
    showToast('Silakan masuk terlebih dahulu untuk bergabung ke daftar tunggu', 'info');
    return gantiHalaman('login');
  }
  try {
    await apiFetch('/api/pemesanan/waiting-list', {
      method: 'POST',
      body: JSON.stringify({ jadwalId, jumlahPenumpang: state.filterCari.jumlahPenumpang }),
    });
    showToast('Berhasil masuk antrean waiting list!');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ---------- Alur Pemilihan Kursi & Checkout ----------
async function mulaiPemesanan(jadwalId) {
  if (!state.user) {
    showToast('Silakan masuk akun terlebih dahulu untuk memesan tiket', 'info');
    return gantiHalaman('login');
  }

  try {
    const res = await apiFetch(`/api/jadwal/${jadwalId}`);
    const jadwal = res.data;

    if (state.filterCari.tipePerjalanan === 'PULANG_PERGI' && !state.bookingDraft.jadwalPergi) {
      state.bookingDraft.jadwalPergi = jadwal;
      state.bookingDraft.kursiTerpesanPergi = jadwal.kursiTerpesan || [];
      // Filter jadwal pulang otomatis (rute kebalikan)
      state.filterCari.asal = jadwal.rute.tujuan;
      state.filterCari.tujuan = jadwal.rute.asal;
      showToast('Jadwal berangkat dipilih! Silakan pilih jadwal pulang.');
      return renderBeranda().then(initAnimations);
    }

    if (state.filterCari.tipePerjalanan === 'PULANG_PERGI' && state.bookingDraft.jadwalPergi) {
      state.bookingDraft.jadwalPulang = jadwal;
      state.bookingDraft.kursiTerpesanPulang = jadwal.kursiTerpesan || [];
    } else {
      state.bookingDraft.jadwalPergi = jadwal;
      state.bookingDraft.kursiTerpesanPergi = jadwal.kursiTerpesan || [];
      state.bookingDraft.jadwalPulang = null;
      state.bookingDraft.kursiTerpesanPulang = [];
    }

    state.bookingDraft.kursiDipilihPergi = [];
    state.bookingDraft.kursiDipilihPulang = [];
    bukaModalPemesanan();
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function bukaModalPemesanan() {
  const jPergi = state.bookingDraft.jadwalPergi;
  const jPulang = state.bookingDraft.jadwalPulang;
  const jml = state.filterCari.jumlahPenumpang;
  const kursiListPergi = jPergi.kendaraan?.kursi?.length ? jPergi.kendaraan.kursi : ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B'];

  let html = `
    <div class="flex justify-between items-center border-b border-gray-100 pb-3 mb-4">
      <div>
        <h3 class="font-extrabold text-base text-gray-900">Pilih Kursi & Data Penumpang</h3>
        <p class="text-xs text-gray-500">${jPergi.rute.asal} → ${jPergi.rute.tujuan} (${jml} Penumpang)</p>
      </div>
      <button onclick="tutupModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
    </div>

    <div class="mb-4">
      <p class="text-xs font-bold text-gray-700 mb-2">1. Pilih ${jml} Kursi Berangkat:</p>
      <div class="grid grid-cols-4 gap-2" id="gridKursiPergi">
        ${kursiListPergi
          .map((k) => {
            const terisi = state.bookingDraft.kursiTerpesanPergi.includes(k);
            const dipilih = state.bookingDraft.kursiDipilihPergi.includes(k);
            return `<button type="button" ${terisi ? 'disabled' : ''} onclick="toggleKursi('pergi','${k}')"
              class="py-2 rounded-lg text-xs font-bold border transition ${
                terisi
                  ? 'bg-rose-100 text-rose-400 border-rose-200 cursor-not-allowed'
                  : dipilih
                  ? 'bg-blue-600 text-white border-blue-700'
                  : 'bg-gray-50 hover:bg-blue-50 text-gray-700 border-gray-300'
              }">${k}</button>`;
          })
          .join('')}
      </div>
    </div>`;

  if (jPulang) {
    const kursiListPulang = jPulang.kendaraan?.kursi?.length ? jPulang.kendaraan.kursi : ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B'];
    html += `
      <div class="mb-4">
        <p class="text-xs font-bold text-gray-700 mb-2">2. Pilih ${jml} Kursi Pulang (${jPulang.rute.asal} → ${jPulang.rute.tujuan}):</p>
        <div class="grid grid-cols-4 gap-2">
          ${kursiListPulang
            .map((k) => {
              const terisi = state.bookingDraft.kursiTerpesanPulang.includes(k);
              const dipilih = state.bookingDraft.kursiDipilihPulang.includes(k);
              return `<button type="button" ${terisi ? 'disabled' : ''} onclick="toggleKursi('pulang','${k}')"
                class="py-2 rounded-lg text-xs font-bold border transition ${
                  terisi
                    ? 'bg-rose-100 text-rose-400 border-rose-200 cursor-not-allowed'
                    : dipilih
                    ? 'bg-indigo-600 text-white border-indigo-700'
                    : 'bg-gray-50 hover:bg-indigo-50 text-gray-700 border-gray-300'
                }">${k}</button>`;
            })
            .join('')}
        </div>
      </div>`;
  }

  let formPenumpang = '';
  for (let i = 0; i < jml; i++) {
    formPenumpang += `
      <div class="bg-gray-50 p-3 rounded-xl border border-gray-200 space-y-2">
        <p class="text-[11px] font-bold text-blue-700">Penumpang ${i + 1} (Kursi: ${state.bookingDraft.kursiDipilihPergi[i] || '-'})</p>
        <input id="penNama${i}" type="text" required placeholder="Nama Lengkap" value="${i === 0 ? state.user.nama : ''}" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs bg-white">
        <input id="penTelp${i}" type="text" placeholder="No. HP (Opsional)" value="${i === 0 && state.user.telepon ? state.user.telepon : ''}" class="w-full border border-gray-300 rounded-lg px-3 py-1.5 text-xs bg-white">
      </div>`;
  }

  const total = ((jPergi.harga || 0) + (jPulang ? jPulang.harga || 0 : 0)) * jml;

  html += `
    <form onsubmit="kirimPemesanan(event)" class="space-y-3">
      <p class="text-xs font-bold text-gray-700">Data Penumpang:</p>
      ${formPenumpang}
      <div>
        <label class="block text-xs font-bold text-gray-700 mb-1">Metode Pembayaran</label>
        <select id="metodeBayar" class="w-full border border-gray-300 rounded-xl px-3 py-2 text-xs font-semibold">
          <option value="QRIS">QRIS (Otomatis)</option>
          <option value="TRANSFER_BANK">Transfer Bank</option>
          <option value="VIRTUAL_ACCOUNT">Virtual Account</option>
          <option value="E_WALLET">E-Wallet</option>
        </select>
      </div>
      <div class="bg-blue-50 p-3 rounded-xl flex justify-between items-center text-sm font-extrabold text-blue-900">
        <span>Total Bayar</span>
        <span>${formatRupiah(total)}</span>
      </div>
      <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-sm transition">Buat Pemesanan</button>
    </form>`;

  bukaModal(html);
}

function toggleKursi(arah, kode) {
  const jml = state.filterCari.jumlahPenumpang;
  const arr = arah === 'pulang' ? state.bookingDraft.kursiDipilihPulang : state.bookingDraft.kursiDipilihPergi;
  const idx = arr.indexOf(kode);
  if (idx >= 0) {
    arr.splice(idx, 1);
  } else {
    if (arr.length >= jml) arr.shift();
    arr.push(kode);
  }
  bukaModalPemesanan();
}

async function kirimPemesanan(e) {
  e.preventDefault();
  const jml = state.filterCari.jumlahPenumpang;
  if (state.bookingDraft.kursiDipilihPergi.length < jml) {
    return showToast(`Pilih tepat ${jml} kursi berangkat terlebih dahulu`, 'error');
  }
  if (state.bookingDraft.jadwalPulang && state.bookingDraft.kursiDipilihPulang.length < jml) {
    return showToast(`Pilih tepat ${jml} kursi pulang terlebih dahulu`, 'error');
  }

  const penumpang = [];
  for (let i = 0; i < jml; i++) {
    penumpang.push({
      nama: document.getElementById(`penNama${i}`).value,
      telepon: document.getElementById(`penTelp${i}`).value,
      nomorKursi: state.bookingDraft.kursiDipilihPergi[i],
      nomorKursiPulang: state.bookingDraft.jadwalPulang ? state.bookingDraft.kursiDipilihPulang[i] : undefined,
    });
  }

  try {
    await apiFetch('/api/pemesanan', {
      method: 'POST',
      body: JSON.stringify({
        jadwalId: state.bookingDraft.jadwalPergi._id,
        jadwalPulangId: state.bookingDraft.jadwalPulang?._id || null,
        tipePerjalanan: state.bookingDraft.jadwalPulang ? 'PULANG_PERGI' : 'SEKALI_JALAN',
        penumpang,
        metodePembayaran: document.getElementById('metodeBayar').value,
      }),
    });
    tutupModal();
    state.bookingDraft.jadwalPergi = null;
    state.bookingDraft.jadwalPulang = null;
    showToast('Pemesanan berhasil! Silakan lakukan konfirmasi pembayaran.');
    gantiHalaman('pesanan');
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ---------- Halaman Pesanan Saya (Customer) ----------
async function renderPesananSaya() {
  const [pesananRes, wlRes] = await Promise.all([
    apiFetch('/api/pemesanan/saya'),
    apiFetch('/api/pemesanan/waiting-list'),
  ]);
  state.pesananSaya = pesananRes.data || [];
  state.waitingListSaya = wlRes.data || [];

  const main = document.getElementById('appMain');
  main.innerHTML = `
    <div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
      <h2 class="text-xl font-extrabold text-gray-900"><i class="fa-solid fa-ticket text-blue-600 mr-2"></i>Pesanan & E-Tiket Saya</h2>
      <div class="space-y-4">
        ${
          state.pesananSaya.length === 0
            ? `<div class="bg-white border border-gray-200 rounded-2xl p-8 text-center text-sm text-gray-500">Anda belum memiliki riwayat pemesanan tiket.</div>`
            : state.pesananSaya.map((p) => renderKartuPesanan(p)).join('')
        }
      </div>

      <h3 class="text-base font-bold text-gray-900 pt-4"><i class="fa-solid fa-clock text-amber-500 mr-2"></i>Antrean Daftar Tunggu (Waiting List)</h3>
      <div class="space-y-3">
        ${
          state.waitingListSaya.length === 0
            ? `<p class="text-xs text-gray-500">Tidak ada antrean daftar tunggu.</p>`
            : state.waitingListSaya
                .map(
                  (w) => `
          <div class="bg-white border border-gray-200 rounded-xl p-4 flex justify-between items-center text-xs">
            <div>
              <p class="font-bold text-gray-900">${w.jadwal?.rute?.asal || '-'} → ${w.jadwal?.rute?.tujuan || '-'}</p>
              <p class="text-gray-500">${formatWaktu(w.jadwal?.waktuBerangkat)} | ${w.jumlahPenumpang} Penumpang | Status: <strong>${w.status}</strong></p>
            </div>
            ${
              w.status === 'MENUNGGU'
                ? `<button onclick="batalWaitingList('${w._id}')" class="bg-rose-100 text-rose-700 font-bold px-3 py-1.5 rounded-lg">Batalkan</button>`
                : ''
            }
          </div>`
                )
                .join('')
        }
      </div>
    </div>`;
}

function renderKartuPesanan(p) {
  const badge =
    p.status === 'LUNAS'
      ? 'bg-emerald-100 text-emerald-700'
      : p.status === 'MENUNGGU'
      ? 'bg-amber-100 text-amber-700'
      : 'bg-rose-100 text-rose-700';

  return `
    <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm">
      <div class="flex flex-wrap justify-between items-start gap-2 border-b border-gray-100 pb-3 mb-3">
        <div>
          <span class="font-mono text-xs font-extrabold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md">${p.kodePemesanan}</span>
          <span class="ml-2 text-[11px] font-bold px-2.5 py-1 rounded-full ${badge}">${p.status}</span>
          <h4 class="font-bold text-gray-900 mt-2">
            ${p.jadwal?.rute?.asal || '-'} → ${p.jadwal?.rute?.tujuan || '-'}
            ${p.tipePerjalanan === 'PULANG_PERGI' ? '<span class="text-xs text-indigo-600 ml-1">(Pulang-Pergi)</span>' : ''}
          </h4>
          <p class="text-xs text-gray-500">Berangkat: ${formatWaktu(p.jadwal?.waktuBerangkat)}</p>
        </div>
        <div class="text-right">
          <span class="text-[11px] text-gray-400 block">Total Bayar (${p.pembayaran?.metode || '-'})</span>
          <span class="font-black text-gray-900 text-base">${formatRupiah(p.totalBayar)}</span>
        </div>
      </div>

      <div class="text-xs text-gray-600 mb-4">
        <strong>Penumpang:</strong>
        ${(p.penumpang || []).map((pen) => `${pen.nama} (Kursi ${pen.nomorKursi})`).join(', ')}
      </div>

      <div class="flex flex-wrap gap-2 text-xs">
        ${
          p.status === 'MENUNGGU'
            ? `<button onclick="bayarPesanan('${p._id}')" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2 rounded-xl">Simulasi Bayar Lunas</button>`
            : ''
        }
        ${
          p.status === 'LUNAS'
            ? `<button onclick="lihatEtiket('${p._id}')" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded-xl"><i class="fa-solid fa-qrcode mr-1"></i>Lihat E-Tiket</button>`
            : ''
        }
        ${
          ['MENUNGGU', 'LUNAS'].includes(p.status)
            ? `<button onclick="batalkanPesanan('${p._id}')" class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold px-4 py-2 rounded-xl">Batalkan</button>`
            : ''
        }
      </div>
    </div>`;
}

async function bayarPesanan(id) {
  try {
    await apiFetch(`/api/pemesanan/${id}/bayar`, { method: 'PATCH', body: JSON.stringify({}) });
    showToast('Pembayaran berhasil dikonfirmasi! E-Tiket aktif.');
    renderPesananSaya().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function batalkanPesanan(id) {
  try {
    await apiFetch(`/api/pemesanan/${id}/batal`, { method: 'PATCH' });
    showToast('Pemesanan berhasil dibatalkan', 'info');
    renderPesananSaya().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function batalWaitingList(id) {
  try {
    await apiFetch(`/api/pemesanan/waiting-list/${id}`, { method: 'DELETE' });
    showToast('Dihapus dari daftar tunggu', 'info');
    renderPesananSaya().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

function lihatEtiket(id) {
  const p = state.pesananSaya.find((item) => item._id === id);
  if (!p) return;
  const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=${encodeURIComponent(p.kodePemesanan)}`;
  bukaModal(`
    <div class="text-center space-y-4">
      <div class="flex justify-between items-center border-b border-gray-100 pb-3">
        <span class="font-extrabold text-blue-900">E-TIKET SIPP TRAVEL</span>
        <button onclick="tutupModal()" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <img src="${qrUrl}" alt="QR Tiket" class="mx-auto border p-2 rounded-xl bg-white">
      <div>
        <p class="text-[11px] text-gray-400 uppercase font-bold">Kode Tiket Check-In</p>
        <p class="text-xl font-mono font-black text-blue-700">${p.kodePemesanan}</p>
        <p class="text-xs mt-1 ${p.sudahCheckIn ? 'text-emerald-600 font-bold' : 'text-gray-500'}">
          ${p.sudahCheckIn ? 'Sudah Check-In' : 'Tunjukkan kode ini ke sopir saat boarding'}
        </p>
      </div>
      <div class="bg-gray-50 rounded-xl p-4 text-left text-xs space-y-1.5">
        <p><strong>Rute:</strong> ${p.jadwal?.rute?.asal} → ${p.jadwal?.rute?.tujuan}</p>
        <p><strong>Berangkat:</strong> ${formatWaktu(p.jadwal?.waktuBerangkat)}</p>
        <p><strong>Armada:</strong> ${p.jadwal?.kendaraan?.nama} (${p.jadwal?.kendaraan?.platNomor})</p>
        <p><strong>Penumpang:</strong> ${(p.penumpang || []).map((x) => `${x.nama} [${x.nomorKursi}]`).join(', ')}</p>
      </div>
    </div>`);
}

// ---------- Portal Sopir (Driver) ----------
async function renderPortalSopir() {
  const res = await apiFetch(`/api/jadwal?sopir=${state.user.id}`);
  const jadwalSopir = res.data || [];

  const main = document.getElementById('appMain');
  main.innerHTML = `
    <div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
      <div class="bg-white rounded-2xl border border-gray-200 p-5 shadow-sm">
        <h2 class="text-lg font-extrabold text-gray-900 mb-3"><i class="fa-solid fa-qrcode text-blue-600 mr-2"></i>Validasi & Check-In E-Tiket Penumpang</h2>
        <form onsubmit="validasiTiketDriver(event)" class="flex flex-col sm:flex-row gap-2">
          <input id="inputKodeTiket" type="text" required placeholder="Masukkan kode tiket (misal: TKT-20261129-XXXX)" class="flex-1 border border-gray-300 rounded-xl px-4 py-2.5 text-sm font-mono uppercase">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm">Validasi Tiket</button>
        </form>
        <div id="hasilValidasiTiket" class="mt-4"></div>
      </div>

      <div>
        <h3 class="text-lg font-extrabold text-gray-900 mb-3"><i class="fa-solid fa-clipboard-list text-blue-600 mr-2"></i>Jadwal Tugas Saya (${jadwalSopir.length})</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          ${
            jadwalSopir.length === 0
              ? `<div class="col-span-2 bg-white border border-gray-200 rounded-2xl p-6 text-center text-xs text-gray-500">Belum ada jadwal perjalanan yang ditugaskan kepada Anda.</div>`
              : jadwalSopir
                  .map(
                    (j) => `
            <div class="bg-white border border-gray-200 rounded-2xl p-5 shadow-sm space-y-3">
              <div class="flex justify-between items-start">
                <div>
                  <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md">${j.rute?.asal} → ${j.rute?.tujuan}</span>
                  <h4 class="font-bold text-gray-900 mt-1.5">${formatWaktu(j.waktuBerangkat)}</h4>
                  <p class="text-xs text-gray-500">${j.kendaraan?.nama} (${j.kendaraan?.platNomor}) | Terisi: ${j.kursiTerisi} kursi</p>
                </div>
                <span class="text-xs font-bold bg-slate-100 px-2.5 py-1 rounded-full">${j.status}</span>
              </div>
              <div class="flex flex-wrap gap-1.5 text-[11px]">
                ${['BOARDING', 'DALAM_PERJALANAN', 'TIBA', 'SELESAI']
                  .map(
                    (st) => `
                  <button onclick="ubahStatusTrip('${j._id}','${st}')" class="px-2.5 py-1.5 rounded-lg font-bold border ${
                      j.status === st ? 'bg-blue-600 text-white border-blue-700' : 'bg-gray-50 hover:bg-blue-50 text-gray-700 border-gray-200'
                    }">${st}</button>`
                  )
                  .join('')}
              </div>
            </div>`
                  )
                  .join('')
          }
        </div>
      </div>
    </div>`;
}

async function validasiTiketDriver(e) {
  e.preventDefault();
  const kodePemesanan = document.getElementById('inputKodeTiket').value;
  const box = document.getElementById('hasilValidasiTiket');
  try {
    const res = await apiFetch('/api/pemesanan/validasi', {
      method: 'POST',
      body: JSON.stringify({ kodePemesanan }),
    });
    const d = res.data;
    box.innerHTML = `
      <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4 text-xs text-emerald-900 space-y-1">
        <p class="font-bold text-sm"><i class="fa-solid fa-circle-check mr-1"></i> ${res.message}</p>
        <p><strong>Pemesan:</strong> ${d.pengguna?.nama} | <strong>Rute:</strong> ${d.jadwal?.rute?.asal} → ${d.jadwal?.rute?.tujuan}</p>
        <p><strong>Penumpang:</strong> ${(d.penumpang || []).map((x) => `${x.nama} (${x.nomorKursi})`).join(', ')}</p>
      </div>`;
  } catch (err) {
    box.innerHTML = `<div class="bg-rose-50 border border-rose-200 rounded-xl p-4 text-xs text-rose-800 font-bold"><i class="fa-solid fa-circle-xmark mr-1"></i> ${err.message}</div>`;
  }
}

async function ubahStatusTrip(jadwalId, status) {
  try {
    await apiFetch(`/api/jadwal/${jadwalId}/status`, {
      method: 'PATCH',
      body: JSON.stringify({ status }),
    });
    showToast(`Status perjalanan diubah ke ${status}`);
    renderPortalSopir().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ---------- Portal Admin ----------
async function renderPortalAdmin() {
  const [ruteRes, kendRes, jadwalRes, sopirRes, pesanRes] = await Promise.all([
    apiFetch('/api/rute'),
    apiFetch('/api/kendaraan'),
    apiFetch('/api/jadwal'),
    apiFetch('/api/auth/pengguna?peran=sopir'),
    apiFetch('/api/pemesanan'),
  ]);
  state.ruteList = ruteRes.data || [];
  state.kendaraanList = kendRes.data || [];
  state.jadwalList = jadwalRes.data || [];
  state.sopirList = sopirRes.data || [];
  state.semuaPemesanan = pesanRes.data || [];

  const tab = state.adminTab;
  const main = document.getElementById('appMain');
  main.innerHTML = `
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-xs">
        <div class="bg-white p-4 rounded-2xl border shadow-sm"><span class="text-gray-400">Total Rute</span><p class="text-2xl font-black text-blue-700">${state.ruteList.length}</p></div>
        <div class="bg-white p-4 rounded-2xl border shadow-sm"><span class="text-gray-400">Armada Aktif</span><p class="text-2xl font-black text-emerald-600">${state.kendaraanList.length}</p></div>
        <div class="bg-white p-4 rounded-2xl border shadow-sm"><span class="text-gray-400">Jadwal Terjadwal</span><p class="text-2xl font-black text-indigo-600">${state.jadwalList.length}</p></div>
        <div class="bg-white p-4 rounded-2xl border shadow-sm"><span class="text-gray-400">Total Pemesanan</span><p class="text-2xl font-black text-amber-600">${state.semuaPemesanan.length}</p></div>
      </div>

      <div class="flex space-x-2 border-b border-gray-200 text-xs font-bold overflow-x-auto">
        ${[
          { id: 'rute', label: 'Kelola Rute' },
          { id: 'kendaraan', label: 'Kelola Kendaraan' },
          { id: 'jadwal', label: 'Kelola Jadwal' },
          { id: 'pemesanan', label: 'Data Pemesanan' },
        ]
          .map(
            (t) => `<button onclick="state.adminTab='${t.id}'; renderPortalAdmin().then(initAnimations)" class="px-4 py-2.5 whitespace-nowrap ${
              tab === t.id ? 'text-blue-700 border-b-2 border-blue-700' : 'text-gray-500'
            }">${t.label}</button>`
          )
          .join('')}
      </div>

      <div id="adminTabBody">${renderAdminTabBody()}</div>
    </div>`;
}

function renderAdminTabBody() {
  if (state.adminTab === 'rute') {
    return `
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form onsubmit="adminTambahRute(event)" class="bg-white p-5 rounded-2xl border space-y-3 text-xs h-fit">
          <h4 class="font-bold text-sm text-gray-900">Tambah Rute Baru</h4>
          <input id="rAsal" required placeholder="Kota Asal (mis: Palembang)" class="w-full border rounded-xl px-3 py-2">
          <input id="rTujuan" required placeholder="Kota Tujuan (mis: Jambi)" class="w-full border rounded-xl px-3 py-2">
          <input id="rJarak" type="number" placeholder="Jarak (km)" class="w-full border rounded-xl px-3 py-2">
          <input id="rDurasi" type="number" value="300" required placeholder="Durasi (menit)" class="w-full border rounded-xl px-3 py-2">
          <input id="rHarga" type="number" required placeholder="Harga Dasar (Rp)" class="w-full border rounded-xl px-3 py-2">
          <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl">Simpan Rute</button>
        </form>
        <div class="lg:col-span-2 bg-white rounded-2xl border overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-[10px]">
              <tr><th class="p-3">Trayek</th><th class="p-3">Jarak / Durasi</th><th class="p-3">Tarif</th><th class="p-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              ${state.ruteList
                .map(
                  (r) => `
                <tr>
                  <td class="p-3 font-bold">${r.asal} → ${r.tujuan}</td>
                  <td class="p-3">${r.jarakKm || 0} km / ${r.durasiMenit} mnt</td>
                  <td class="p-3 font-semibold text-emerald-600">${formatRupiah(r.hargaDasar)}</td>
                  <td class="p-3"><button onclick="adminHapus('rute','${r._id}')" class="text-rose-600 font-bold hover:underline">Hapus</button></td>
                </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>
      </div>`;
  }

  if (state.adminTab === 'kendaraan') {
    return `
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form onsubmit="adminTambahKendaraan(event)" class="bg-white p-5 rounded-2xl border space-y-3 text-xs h-fit">
          <h4 class="font-bold text-sm text-gray-900">Tambah Armada</h4>
          <input id="kNama" required placeholder="Nama Armada (mis: Toyota Hiace)" class="w-full border rounded-xl px-3 py-2">
          <input id="kTipe" placeholder="Tipe (mis: Executive Van)" class="w-full border rounded-xl px-3 py-2">
          <input id="kPlat" required placeholder="Plat Nomor (mis: BG 1234 XX)" class="w-full border rounded-xl px-3 py-2 uppercase">
          <input id="kKapasitas" type="number" value="12" required placeholder="Kapasitas Kursi" class="w-full border rounded-xl px-3 py-2">
          <input id="kFasilitas" placeholder="Fasilitas (pisahkan koma, mis: AC, WiFi)" class="w-full border rounded-xl px-3 py-2">
          <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl">Simpan Armada</button>
        </form>
        <div class="lg:col-span-2 bg-white rounded-2xl border overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-[10px]">
              <tr><th class="p-3">Armada</th><th class="p-3">Plat</th><th class="p-3">Kapasitas</th><th class="p-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              ${state.kendaraanList
                .map(
                  (k) => `
                <tr>
                  <td class="p-3 font-bold">${k.nama}<span class="block text-[11px] font-normal text-gray-400">${(k.fasilitas || []).join(', ')}</span></td>
                  <td class="p-3 font-mono">${k.platNomor}</td>
                  <td class="p-3">${k.kapasitas} kursi</td>
                  <td class="p-3"><button onclick="adminHapus('kendaraan','${k._id}')" class="text-rose-600 font-bold hover:underline">Hapus</button></td>
                </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>
      </div>`;
  }

  if (state.adminTab === 'jadwal') {
    return `
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <form onsubmit="adminTambahJadwal(event)" class="bg-white p-5 rounded-2xl border space-y-3 text-xs h-fit">
          <h4 class="font-bold text-sm text-gray-900">Terbitkan Jadwal Baru</h4>
          <select id="jRute" required class="w-full border rounded-xl px-3 py-2">
            <option value="">Pilih Rute</option>
            ${state.ruteList.map((r) => `<option value="${r._id}">${r.asal} → ${r.tujuan} (${formatRupiah(r.hargaDasar)})</option>`).join('')}
          </select>
          <select id="jKendaraan" required class="w-full border rounded-xl px-3 py-2">
            <option value="">Pilih Kendaraan</option>
            ${state.kendaraanList.map((k) => `<option value="${k._id}">${k.nama} (${k.platNomor})</option>`).join('')}
          </select>
          <select id="jSopir" class="w-full border rounded-xl px-3 py-2">
            <option value="">Pilih Sopir (Opsional)</option>
            ${state.sopirList.map((s) => `<option value="${s._id}">${s.nama} (${s.nomorSim || '-'})</option>`).join('')}
          </select>
          <input id="jWaktu" type="datetime-local" required class="w-full border rounded-xl px-3 py-2">
          <input id="jHarga" type="number" required placeholder="Harga Tiket (Rp)" class="w-full border rounded-xl px-3 py-2">
          <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-xl">Simpan Jadwal</button>
        </form>
        <div class="lg:col-span-2 bg-white rounded-2xl border overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-[10px]">
              <tr><th class="p-3">Rute & Waktu</th><th class="p-3">Armada & Sopir</th><th class="p-3">Sisa Kursi</th><th class="p-3">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              ${state.jadwalList
                .map(
                  (j) => `
                <tr>
                  <td class="p-3"><strong>${j.rute?.asal} → ${j.rute?.tujuan}</strong><span class="block text-gray-500">${formatWaktu(j.waktuBerangkat)}</span></td>
                  <td class="p-3">${j.kendaraan?.nama}<span class="block text-gray-500">Sopir: ${j.sopir?.nama || '-'}</span></td>
                  <td class="p-3 font-bold">${j.sisaKursi}</td>
                  <td class="p-3"><button onclick="adminHapus('jadwal','${j._id}')" class="text-rose-600 font-bold hover:underline">Hapus</button></td>
                </tr>`
                )
                .join('')}
            </tbody>
          </table>
        </div>
      </div>`;
  }

  return `
    <div class="bg-white rounded-2xl border overflow-x-auto">
      <table class="w-full text-left text-xs">
        <thead class="bg-gray-50 text-gray-500 uppercase font-bold text-[10px]">
          <tr><th class="p-3">Kode</th><th class="p-3">Pemesan</th><th class="p-3">Rute</th><th class="p-3">Total</th><th class="p-3">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          ${state.semuaPemesanan
            .map(
              (p) => `
            <tr>
              <td class="p-3 font-mono font-bold text-blue-700">${p.kodePemesanan}</td>
              <td class="p-3">${p.pengguna?.nama || '-'}</td>
              <td class="p-3">${p.jadwal?.rute?.asal || '-'} → ${p.jadwal?.rute?.tujuan || '-'}</td>
              <td class="p-3 font-semibold">${formatRupiah(p.totalBayar)}</td>
              <td class="p-3 font-bold">${p.status}</td>
            </tr>`
            )
            .join('')}
        </tbody>
      </table>
    </div>`;
}

async function adminTambahRute(e) {
  e.preventDefault();
  try {
    await apiFetch('/api/rute', {
      method: 'POST',
      body: JSON.stringify({
        asal: document.getElementById('rAsal').value,
        tujuan: document.getElementById('rTujuan').value,
        jarakKm: Number(document.getElementById('rJarak').value || 0),
        durasiMenit: Number(document.getElementById('rDurasi').value),
        hargaDasar: Number(document.getElementById('rHarga').value),
      }),
    });
    showToast('Rute baru berhasil ditambahkan');
    renderPortalAdmin().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function adminTambahKendaraan(e) {
  e.preventDefault();
  try {
    const fasilitasRaw = document.getElementById('kFasilitas').value;
    await apiFetch('/api/kendaraan', {
      method: 'POST',
      body: JSON.stringify({
        nama: document.getElementById('kNama').value,
        tipe: document.getElementById('kTipe').value,
        platNomor: document.getElementById('kPlat').value,
        kapasitas: Number(document.getElementById('kKapasitas').value),
        fasilitas: fasilitasRaw ? fasilitasRaw.split(',').map((s) => s.trim()) : [],
      }),
    });
    showToast('Armada baru berhasil ditambahkan');
    renderPortalAdmin().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function adminTambahJadwal(e) {
  e.preventDefault();
  try {
    await apiFetch('/api/jadwal', {
      method: 'POST',
      body: JSON.stringify({
        rute: document.getElementById('jRute').value,
        kendaraan: document.getElementById('jKendaraan').value,
        sopir: document.getElementById('jSopir').value || null,
        waktuBerangkat: new Date(document.getElementById('jWaktu').value).toISOString(),
        harga: Number(document.getElementById('jHarga').value),
      }),
    });
    showToast('Jadwal baru berhasil diterbitkan');
    renderPortalAdmin().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

async function adminHapus(modul, id) {
  if (!confirm(`Yakin ingin menghapus data ${modul} ini?`)) return;
  try {
    await apiFetch(`/api/${modul}/${id}`, { method: 'DELETE' });
    showToast(`Data ${modul} dihapus`, 'info');
    renderPortalAdmin().then(initAnimations);
  } catch (err) {
    showToast(err.message, 'error');
  }
}

// ---------- Inisialisasi Awal ----------
(async function init() {
  setupSmoothScroll();
  try {
    const apiRes = await apiFetch('/api');
    document.getElementById('apiStatusText').textContent = `API Online: ${apiRes.message}`;
  } catch {
    document.getElementById('apiStatusText').textContent = 'Mode Offline / API tidak terjangkau';
  }

  if (state.user?.peran === 'admin') gantiHalaman('admin');
  else if (state.user?.peran === 'sopir') gantiHalaman('sopir');
  else gantiHalaman('beranda');
})();
