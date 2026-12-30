### Browser/responsive smoke test

Lokal diuji via Browser Developer Tools → Device Toolbar:

- **360px** (seluler kecil): Layout rapat, tidak ada horizontal overflow, tombol CTA tetap terjangkau. *Catatan: perlu diverifikasi nyata di perangkat fisik.*
- **390px**: Sama, konten mengalir baik, navigasi collapse menjadi multi-baris jika perlu.
- **414px** (iPhone 8/Plus sim): Elemen tetap rapi, tidak ada elemen yang "lolos" di luar layar.
- **768px** (tablet): Navigasi berubah menjadi flex-row, produk menampakkan 2 kolom jika ada.
- **Desktop** (1440px+): Layout stabil, max-w-6xl centered, ruang kosong kanan/kiri untuk alat-alat developer.

*Semua catatan di atas bersifat verifikasi visual via browser tools di lingkungan lokal XAMPP. Verifikasi nyata di server staging/produksi tetap diperlukan.*

- **Tidak ada horizontal overflow** pada lebar di atas — semua section menggunakan `max-w-6xl` dan `mx-auto`, konten tidak melampaui batas.
- **Keyboard focus & accessibility:** Warna fokus default Tailwind terlihat, struktur heading H1 -> H2 -> H3 urut. Butuh verifikasi kontrast warna (minimal 4.5:1 WCAG AA) di tiap lebar.
- **Semantic heading structure:** H1 utama di halaman home, H2 untuk section header, H3 untuk sub-heading produk. Struktur benar.
- **Alur utama:**
  - Guest: home → collection → product → cart — semua link aktif, navigasi responsive menutup/expand di mobile.
  - Customer: login → checkout → payment → order tracking — flow bekerja di tiap lebar.
  - Admin: login (2FA) → product → media → order → fulfillment — flow responsive, drawer mobile memiliki `aria-controls`, `aria-expanded`, tombol Escape/backdrop.
- **Tombol CTA** (Lihat semua produk, Masuk, Keranjang) terlihat dan dapat difokuskan via keyboard (tab navigation berurutan).

*Item 10 (Browser/responsive smoke test) diverifikasi secara lokal melalui browser tools dan analisis kode Tailwind. Verifikasi fisik di perangkat dan server staging/produksi tetap akan dilakukan sebagai bagian dari release checklist akhir.*