/* =========================================================
   Intern Tracker — JavaScript kecil untuk empat perkara:
     1. Tukar tema cerah / gelap
     2. Hantar borang status dalam kad secara automatik
     3. Pengesahan sebelum padam
     4. Pratonton kad 3D di halaman Tambah
   Halaman tetap berfungsi tanpa fail ini.

   Bahagian 1: tukar tema cerah / gelap

   NOTA BELAJAR
   - Fail ini dimuatkan dalam <head>, SEBELUM halaman dilukis. Jadi tema gelap dipakai
     serta-merta dan halaman tidak "berkelip" putih dahulu.
   - localStorage = storan kecil dalam pelayar yang kekal walaupun tab ditutup.
     Kunci yang digunakan: "intern.tema" ("light" atau "dark").
   - Jika pengguna belum pernah memilih, ikut tetapan komputer (prefers-color-scheme).
   - CSS membaca <html data-theme="dark"> untuk menukar semua pembolehubah warna.
   ========================================================= */
(function () {
  const KUNCI = "intern.tema";
  const gelapSistem = window.matchMedia("(prefers-color-scheme: dark)");

  // try/catch: sesetengah pelayar (mod peribadi) menyekat localStorage.
  function temaSimpanan() {
    try { return localStorage.getItem(KUNCI); } catch { return null; }
  }

  function temaSemasa() {
    return temaSimpanan() || (gelapSistem.matches ? "dark" : "light");
  }

  function pakaiTema(tema) {
    document.documentElement.dataset.theme = tema;
    // Label untuk pembaca skrin menerangkan apa yang berlaku jika butang ditekan.
    document.querySelectorAll("[data-tema]").forEach((butang) =>
      butang.setAttribute("aria-label", tema === "dark" ? "Tukar ke mod cerah" : "Tukar ke mod gelap"));
  }

  function tukarTema() {
    const tema = temaSemasa() === "dark" ? "light" : "dark";
    try { localStorage.setItem(KUNCI, tema); } catch {}
    pakaiTema(tema);
  }

  // 1. Pakai tema sekarang (sebelum halaman dilukis).
  pakaiTema(temaSemasa());

  // 2. Bila HTML siap dibaca, butang tema sudah wujud: kemas kini label-nya.
  document.addEventListener("DOMContentLoaded", () => pakaiTema(temaSemasa()));

  // 3. Tekan butang bulan/matahari.
  document.addEventListener("click", (e) => {
    if (e.target.closest("[data-tema]")) tukarTema();
  });

  // 4. Tetapan komputer bertukar, dan pengguna belum pernah memilih sendiri: ikut komputer.
  gelapSistem.addEventListener("change", () => {
    if (!temaSimpanan()) pakaiTema(temaSemasa());
  });
})();

/* =========================================================
   Borang status dalam kad: hantar terus bila dropdown ditukar.

   NOTA BELAJAR
   - Kelas "js" pada <html> memberitahu CSS bahawa JavaScript berjalan,
     jadi butang "Simpan" boleh disembunyikan (lihat style.css, bahagian 7).
   - Masalah papan kekunci: dalam sesetengah pelayar, menekan anak panah ↑/↓ pada
     dropdown yang tertutup terus menukar nilai dan mencetuskan "change". Jika kita
     hantar borang ketika itu, pengguna papan kekunci tidak dapat memilih dengan tenang.
     Jadi jika perubahan datang dari papan kekunci, kita TIDAK hantar; kita tunjukkan
     butang "Simpan" supaya mereka tekan Tab → Enter bila sudah pasti.
   ========================================================= */
(function () {
  document.documentElement.classList.add("js");

  // Tanda dropdown yang sedang digunakan dengan papan kekunci.
  document.addEventListener("keydown", (e) => {
    if (e.target.matches("[data-auto-hantar]")) e.target.dataset.papanKekunci = "1";
  });
  // Klik / sentuh: buang tanda itu (pengguna kembali guna tetikus).
  document.addEventListener("pointerdown", (e) => {
    const pilih = e.target.closest("[data-auto-hantar]");
    if (pilih) delete pilih.dataset.papanKekunci;
  });

  document.addEventListener("change", (e) => {
    const pilih = e.target.closest("[data-auto-hantar]");
    if (!pilih) return;
    if (pilih.dataset.papanKekunci) {
      pilih.form.classList.add("tunjuk-simpan");
    } else {
      pilih.form.requestSubmit();
    }
  });
})();

/* =========================================================
   Bahagian 3: pengesahan sebelum padam.
   Mana-mana <form data-sahkan="mesej"> akan bertanya dahulu sebelum dihantar.
   Tekan "Cancel" → preventDefault() membatalkan penghantaran borang.
   ========================================================= */
document.addEventListener("submit", (e) => {
  const mesej = e.target.dataset.sahkan;
  if (mesej && !confirm(mesej)) e.preventDefault();
});

/* =========================================================
   Bahagian 4: pratonton kad 3D (halaman Tambah).

   NOTA BELAJAR
   - Setiap kali borang berubah (event "input" dan "change"), kad pratonton dikemas kini.
   - Teks dimasukkan dengan textContent, BUKAN innerHTML. Jadi jika pengguna menaip
     <script>, ia dipaparkan sebagai teks biasa dan tidak dijalankan (sama tujuan dengan e() dalam PHP).
   - Condong 3D: kedudukan tetikus di atas pentas ditukar kepada sudut (darjah), kemudian
     disimpan dalam pemboleh ubah CSS --rx dan --ry. CSS yang membuat putaran sebenar.
   - Jika komputer meminta "kurangkan animasi", kad tidak condong ikut tetikus.
   ========================================================= */
document.addEventListener("DOMContentLoaded", () => {
  const panel = document.querySelector("[data-pratonton]");
  if (!panel) return;                                   // halaman lain: tiada pratonton

  const borang = panel.parentElement.querySelector("form");
  const pentas = panel.querySelector("[data-pt-pentas]");
  const condong = panel.querySelector("[data-pt-condong]");
  const kad = panel.querySelector("[data-pt-kad]");
  const ikonLuar = panel.querySelector("[data-pt-ikon]").content;
  const bah = (nama) => panel.querySelector(`[data-pt="${nama}"]`);
  const nilai = (nama) => (borang.elements[nama]?.value || "").trim();
  const kurangAnimasi = window.matchMedia("(prefers-reduced-motion: reduce)");

  // Sama seperti kelasStatus() dalam permohonan.php: "Dah apply" -> "s-dah-apply"
  const kelasStatus = (s) => "s-" + s.toLowerCase().replace(/ /g, "-");

  // Sama seperti bakiHari() di papan: bilangan hari dari hari ini ke tarikh "YYYY-MM-DD".
  function bakiHari(tarikh) {
    const [y, m, d] = tarikh.split("-").map(Number);
    const hariIni = new Date();
    hariIni.setHours(0, 0, 0, 0);
    return Math.round((new Date(y, m - 1, d) - hariIni) / 86400000);
  }

  // Nama syarikat: perkataan terakhir + ikon link dibungkus bersama (seperti kad di papan),
  // supaya ikon tidak tertinggal seorang diri di baris baharu.
  function isiSyarikat(nama, adaLink) {
    const h3 = bah("syarikat");
    h3.replaceChildren();
    h3.classList.toggle("kosong", !nama);
    if (!nama) { h3.textContent = "Nama syarikat"; return; }
    if (!adaLink) { h3.textContent = nama; return; }
    const ruang = nama.lastIndexOf(" ");
    const hujung = document.createElement("span");
    hujung.className = "nowrap";
    hujung.append(nama.slice(ruang + 1), ikonLuar.cloneNode(true));
    h3.append(nama.slice(0, ruang + 1), hujung);
  }

  let statusLama = nilai("status");

  function kemasKini() {
    const status = nilai("status") || "Belum apply";
    const kategori = nilai("kategori");
    const jenis = nilai("jenis_syarikat");
    const trek = nilai("trek");
    const tutup = nilai("tarikh_tutup");

    isiSyarikat(nilai("syarikat"), /^https?:\/\//i.test(nilai("link")));

    bah("kategori").textContent = kategori || "Tiada kategori";
    bah("kategori").classList.toggle("kosong", !kategori);
    bah("jenis").textContent = jenis;
    bah("jenis").hidden = !jenis;
    bah("trek").textContent = trek;
    bah("trek").hidden = !trek;

    // Cip tarikh tutup: sama peraturan dengan papan (hanya sebelum apply).
    const cip = bah("cip");
    const tunjukTutup = status === "Belum apply" && /^\d{4}-\d{2}-\d{2}$/.test(tutup);
    bah("meta").hidden = !tunjukTutup;
    if (tunjukTutup) {
      const baki = bakiHari(tutup);
      cip.className = "cip num" + (baki < 0 ? " lewat" : baki <= 7 ? " amaran" : "");
      cip.textContent = baki < 0 ? "Sudah tutup" : baki === 0 ? "Tutup hari ini" : `Tutup dalam ${baki} hari`;
    }

    // Warna status: tukar kelas s-* pada panel (CSS membaca --c daripadanya).
    panel.className = panel.className.replace(/\bs-[a-z-]+/, kelasStatus(status));
    bah("status").textContent = status;
    bah("lajur").textContent = status;

    // Status bertukar: kad berpusing sekali.
    if (status !== statusLama) {
      statusLama = status;
      kad.classList.remove("pusing");
      void kad.offsetWidth;                 // paksa pelayar "lupa" animasi lama, supaya boleh main semula
      kad.classList.add("pusing");
    }
  }

  kad.addEventListener("animationend", () => kad.classList.remove("pusing"));
  borang.addEventListener("input", kemasKini);
  borang.addEventListener("change", kemasKini);

  // Condong ikut tetikus: -0.5 (kiri/atas) hingga 0.5 (kanan/bawah) ditukar ke darjah.
  pentas.addEventListener("pointermove", (e) => {
    if (kurangAnimasi.matches) return;
    const r = pentas.getBoundingClientRect();
    const x = (e.clientX - r.left) / r.width - 0.5;
    const y = (e.clientY - r.top) / r.height - 0.5;
    condong.classList.add("ikut");
    condong.style.setProperty("--ry", `${(x * 36).toFixed(1)}deg`);
    condong.style.setProperty("--rx", `${(-y * 28).toFixed(1)}deg`);
    kad.style.setProperty("--kx", `${Math.round((x + 0.5) * 100)}%`);
  });
  // Tetikus keluar: kembali perlahan ke sudut rehat (nilai dalam CSS).
  pentas.addEventListener("pointerleave", () => {
    condong.classList.remove("ikut");
    condong.style.removeProperty("--rx");
    condong.style.removeProperty("--ry");
    kad.style.removeProperty("--kx");
  });

  kemasKini();
});
