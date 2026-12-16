/* =========================================================
   Intern Tracker — JavaScript kecil untuk tiga perkara:
     1. Tukar tema cerah / gelap
     2. Hantar borang status dalam kad secara automatik
     3. Pengesahan sebelum padam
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
