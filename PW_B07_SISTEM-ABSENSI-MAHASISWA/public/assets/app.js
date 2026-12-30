(() => {
  const csrf = document.querySelector('meta[name=csrf]')?.content || '';
  const toastEl = document.getElementById('toast');
  let timer;

  function toast(pesan, ok = true) {
    toastEl.textContent = pesan;
    toastEl.className = 'toast show' + (ok ? '' : ' err');
    clearTimeout(timer);
    timer = setTimeout(() => toastEl.classList.remove('show'), 3600);
  }

  function confetti() {
    const isi = ['🎉', '⭐', '✨', '🎈', '💛', '🌈'];
    for (let i = 0; i < 28; i++) {
      const s = document.createElement('span');
      s.className = 'confetti';
      s.textContent = isi[i % isi.length];
      s.style.left = Math.random() * 100 + 'vw';
      s.style.animationDelay = Math.random() * 0.5 + 's';
      document.body.appendChild(s);
      setTimeout(() => s.remove(), 2600);
    }
  }

  /** Membaca posisi GPS perangkat. */
  function lokasi(timeout = 12000) {
    return new Promise((res, rej) => {
      if (!navigator.geolocation) return rej(new Error('Browser ini tidak mendukung GPS.'));
      navigator.geolocation.getCurrentPosition(
        p => res({ lat: p.coords.latitude, lng: p.coords.longitude, akurasi: Math.round(p.coords.accuracy) }),
        err => rej(new Error(err.code === 1
          ? 'Izinkan akses lokasi di browser agar bisa absen 📍'
          : 'Lokasi belum terbaca. Coba lagi di tempat yang lebih terbuka.')),
        { enableHighAccuracy: true, timeout, maximumAge: 0 }
      );
    });
  }

  // ---------- Login / daftar ----------
  document.querySelectorAll('.tab').forEach(t => t.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach(x => x.classList.toggle('on', x === t));
    document.querySelectorAll('.pane').forEach(p => p.classList.toggle('show', p.dataset.pane === t.dataset.tab));
  }));
  const role = document.getElementById('role');
  if (role) {
    const sinkron = () => {
      document.querySelectorAll('[data-for]').forEach(el => el.hidden = el.dataset.for !== role.value);
      document.getElementById('lblId').textContent = role.value === 'dosen' ? 'NIP' : 'NIM';
    };
    role.addEventListener('change', sinkron);
    sinkron();
  }

  document.querySelectorAll('.eye').forEach(b => b.addEventListener('click', () => {
    const i = b.previousElementSibling;
    i.type = i.type === 'password' ? 'text' : 'password';
    b.setAttribute('aria-label', i.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
  }));

  // ---------- Mahasiswa: absen dengan kode / QR + GPS ----------
  async function kirimAbsen(matkul, kode, via) {
    toast('Membaca lokasi… 📍');
    let g;
    try { g = await lokasi(); } catch (e) { return toast(e.message, false); }
    const fd = new FormData();
    Object.entries({ matkul, kode, via, csrf, lat: g.lat, lng: g.lng, akurasi: g.akurasi }).forEach(([k, v]) => fd.append(k, v));
    try {
      const r = await fetch('api/absen.php', { method: 'POST', body: fd });
      const d = await r.json();
      toast(d.pesan, d.ok);
      if (d.ok) { confetti(); setTimeout(() => location.reload(), 2200); }
    } catch {
      toast('Koneksi bermasalah. Coba lagi ya.', false);
    }
  }

  document.querySelectorAll('.form-absen').forEach(f => {
    const input = f.querySelector('.kode-input');
    input.addEventListener('input', () => input.value = input.value.replace(/\D/g, '').slice(0, 6));
    f.addEventListener('submit', e => { e.preventDefault(); kirimAbsen(f.dataset.matkul, input.value, 'manual'); });
  });

  const dlg = document.getElementById('scanner');
  if (dlg) {
    let qr = null, matkulAktif = null;
    const berhenti = async () => {
      if (qr) { try { await qr.stop(); qr.clear(); } catch {} qr = null; }
      if (dlg.open) dlg.close();
    };
    document.getElementById('tutupScan').addEventListener('click', berhenti);
    dlg.addEventListener('cancel', berhenti);
    document.querySelectorAll('.btn-scan').forEach(b => b.addEventListener('click', async () => {
      if (!window.Html5Qrcode) return toast('Pemindai QR belum termuat. Periksa koneksi internet.', false);
      matkulAktif = b.dataset.matkul;
      dlg.showModal();
      qr = new Html5Qrcode('reader');
      try {
        await qr.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async teks => {
          const kode = (teks || '').replace(/\D/g, '').slice(0, 6);
          await berhenti();
          kirimAbsen(matkulAktif, kode, 'qr');
        }, () => {});
      } catch {
        await berhenti();
        toast('Kamera tidak bisa dibuka. Izinkan akses kamera, atau isi kode manual.', false);
      }
    }));
  }

  // ---------- Dosen ----------
  // Form yang menyertakan lokasi GPS dosen (mulai pertemuan / perbarui lokasi kelas)
  document.querySelectorAll('form[data-geo]').forEach(f => f.addEventListener('submit', async e => {
    if (f.dataset.done) return;
    e.preventDefault();
    toast('Membaca lokasi… 📍');
    try {
      const g = await lokasi(10000);
      f.elements.lat.value = g.lat; f.elements.lng.value = g.lng;
    } catch (err) {
      if (f.dataset.geo === 'wajib') return toast(err.message, false);
      toast('Lokasi tidak terbaca, pertemuan dibuat tanpa titik kelas.', false);
    }
    f.dataset.done = '1';
    f.submit();
  }));

  // QR code kode absen
  const qrEl = document.getElementById('qr');
  if (qrEl && window.QRCode) new QRCode(qrEl, { text: qrEl.dataset.kode, width: 220, height: 220, colorDark: '#263c30', colorLight: '#ffffff' });

  // Peta posisi mahasiswa
  const peta = document.getElementById('peta');
  if (peta && window.L) {
    const d = JSON.parse(peta.dataset.peta);
    const m = L.map(peta);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '© OpenStreetMap' }).addTo(m);
    const tip = teks => { const el = document.createElement('span'); el.textContent = teks; return el; };
    const pts = [];
    if (d.kelas) {
      L.circle([d.kelas.lat, d.kelas.lng], { radius: d.kelas.radius, color: '#263c30', weight: 2, fillColor: '#477b53', fillOpacity: .25 }).addTo(m);
      L.circleMarker([d.kelas.lat, d.kelas.lng], { radius: 9, color: '#263c30', weight: 3, fillColor: '#e8a04b', fillOpacity: 1 }).addTo(m).bindTooltip(tip('Lokasi kelas'));
      pts.push([d.kelas.lat, d.kelas.lng]);
    }
    d.titik.filter(t => t.status === 'hadir').forEach(t => {
      const jauh = d.kelas && t.jarak !== null && t.jarak > d.kelas.radius;
      L.circleMarker([t.lat, t.lng], { radius: 8, color: '#263c30', weight: 3, fillColor: jauh ? '#c0572b' : '#2f6f8f', fillOpacity: 1 })
        .addTo(m).bindTooltip(tip(t.nama + (t.jarak !== null ? ' · ' + t.jarak + ' m' : '')));
      pts.push([t.lat, t.lng]);
    });
    pts.length ? m.fitBounds(pts, { padding: [30, 30], maxZoom: 19 }) : m.setView([-7.2575, 112.7521], 12);
  }

  const cari = document.getElementById('cari');
  if (cari) cari.addEventListener('input', () => {
    const q = cari.value.toLowerCase();
    document.querySelectorAll('#tabel tbody tr').forEach(r => r.hidden = !r.textContent.toLowerCase().includes(q));
  });

  document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); toast('Kode disalin 📋'); }
    catch { toast('Salin manual ya: ' + b.dataset.copy, false); }
  }));
  document.querySelectorAll('[data-autosubmit]').forEach(s => s.addEventListener('change', () => s.form.submit()));
  const auto = document.querySelector('[data-autorefresh]');
  if (auto) setInterval(() => { const sibuk = document.activeElement?.matches('select,input,textarea') || [...document.querySelectorAll('.keputusan input')].some(i => i.value);
    if (!document.hidden && !sibuk) location.reload(); }, +auto.dataset.autorefresh);
})();
