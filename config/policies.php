<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Halaman kebijakan
    |--------------------------------------------------------------------------
    |
    | Slug => judul + isi. Isi dipisah baris kosong menjadi paragraf.
    | Semua teks harus sesuai operasi nyata toko: kalau prosesnya berubah,
    | halaman ini ikut diperbarui.
    |
    */

    'shipping' => [
        'title' => 'Pengiriman',
        'body' => <<<'BODY'
Setiap produk thrift di toko ini adalah satu-satunya atau berjumlah sangat terbatas, sehingga pesanan disiapkan secara manual. Paket dikirim 1–2 hari kerja setelah pembayaran terverifikasi. Pesanan yang masuk pada akhir pekan atau hari libur diproses pada hari kerja berikutnya.

Kami mengirim ke seluruh Indonesia melalui kurir rekanan. Nomor resi diunggah ke halaman pesanan akunmu setelah paket diserahkan ke kurir, dan status pengiriman bisa dilacak dari sana. Ongkos kirim bersifat tetap Rp 25.000 per pesanan untuk seluruh Indonesia dan ditampilkan di halaman checkout sebelum kamu membayar.

Pastikan alamat dan nomor telepon pada pesanan sudah benar. Jika paket dikembalikan karena alamat tidak ditemukan atau penerima tidak bisa dihubungi, kami akan menghubungi kamu untuk pengiriman ulang dengan biaya kirim tambahan.
BODY,
    ],

    'refund' => [
        'title' => 'Pengembalian dan Refund',
        'body' => <<<'BODY'
Karena setiap item adalah satu-satunya, pengembalian hanya kami proses bila barang yang diterima tidak sesuai deskripsi, rusak saat pengiriman, atau salah kirim. Ukuran, kondisi, dan cacat yang sudah kami tulis di halaman produk bukan alasan pengembalian.

Hubungi kami maksimal 3 hari setelah paket diterima, sertakan nomor pesanan dan foto barang beserta kemasannya. Kami akan memeriksa laporan tersebut dan memberi keputusan dalam 2 hari kerja. Barang yang sudah dicuci, diubah, atau dipakai di luar keperluan pengecekan tidak dapat dikembalikan.

Jika pengembalian disetujui, kami mengirim ulang barang pengganti bila tersedia, atau mengembalikan dana sebesar harga barang. Dana dikembalikan ke metode pembayaran asal melalui Midtrans; waktu penerimaan dana mengikuti kebijakan bank atau penyedia pembayaran, umumnya 3–7 hari kerja. Ongkos kirim awal tidak dikembalikan kecuali kesalahan berasal dari kami.
BODY,
    ],

    'privacy' => [
        'title' => 'Privasi',
        'body' => <<<'BODY'
Kami mengumpulkan data yang kamu berikan saat mendaftar, menyimpan alamat, dan melakukan pemesanan: nama, email, nomor telepon, dan alamat pengiriman. Data tersebut dipakai untuk memproses pesanan, mengirim notifikasi status, dan menjawab pertanyaan yang kamu kirim melalui halaman kontak.

Pembayaran diproses oleh Midtrans. Kami tidak menerima dan tidak menyimpan nomor kartu, CVV, atau kredensial pembayaran apa pun; data sensitif tersebut hanya ditangani oleh halaman pembayaran Midtrans. Riwayat transaksi kami simpan untuk keperluan pembukuan, penanganan sengketa, dan kewajiban hukum.

Kami memakai cookie untuk menjaga sesi masuk dan menyimpan isi keranjang. Keranjang tamu disimpan pada sesi browser dan tetap ada setelah kamu masuk, lalu menjadi dasar pesanan saat checkout. Kami tidak menjual data pelanggan. Kamu dapat meminta salinan atau penghapusan data akun dengan menghubungi kami; data yang wajib kami simpan untuk catatan transaksi akan dipertahankan sesuai kebutuhan hukum.
BODY,
    ],

    'terms' => [
        'title' => 'Syarat dan Ketentuan',
        'body' => <<<'BODY'
Dengan berbelanja di toko ini, kamu menyetujui bahwa setiap produk thrift dijual apa adanya sesuai deskripsi di halaman produk, termasuk catatan kondisi dan cacat yang kami tulis. Foto produk diambil dari barang yang dijual; warna bisa sedikit berbeda karena pengaturan layar.

Harga tercantum dalam Rupiah dan sudah termasuk pajak yang berlaku, belum termasuk ongkos kirim. Pesanan dianggap sah setelah pembayaran terverifikasi melalui Midtrans. Stok berkurang hanya setelah pembayaran terverifikasi; pesanan yang tidak dibayar dalam batas waktu akan dibatalkan dan stoknya tersedia kembali.

Kami berhak membatalkan pesanan bila terjadi kesalahan harga yang jelas, stok tidak tersedia karena pembelian bersamaan, atau indikasi penyalahgunaan. Dalam kasus tersebut dana yang sudah dibayar dikembalikan penuh. Penggunaan situs ini untuk aktivitas yang melanggar hukum, termasuk percobaan pembobolan atau penyalahgunaan data, tidak diizinkan.
BODY,
    ],

];
