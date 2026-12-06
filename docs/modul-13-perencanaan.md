# Perencanaan Praktik Aplikasi Terintegrasi (Modul 13)

- Nama: Auriel Lifta Ekeriana G
- NIM: 2401020071
- Mata Kuliah: Praktikum Pemrograman Web (INF11197)
- Repository: https://github.com/auriellifta/praktikum_web_2401020071
- Versi Rancangan: 1.1 (revisi setelah konsultasi rancangan, belum ada perubahan kode aplikasi)

Dokumen ini berisi rancangan lanjutan dari aplikasi katalog buku pada Modul 12. Pada pertemuan 13 fokusnya masih di tahap perencanaan. Penambahan kode fitur pencarian dan filter kategori baru akan dikerjakan pada Modul 14 di branch `praktik/filter-buku`, sementara branch `main` dibiarkan tetap dalam kondisi baseline Modul 12 yang sudah berjalan.

## 1. Kasus dan Kebutuhan Pengguna

Kasus yang dipakai adalah **Katalog Buku Laboratorium**. Petugas laboratorium (admin) bertugas mengelola data buku, sedangkan mahasiswa (pembaca) perlu mencari buku berdasarkan judul atau kategori tanpa bisa mengubah data. Aplikasi dari Modul 12 sudah punya fitur login/logout, dua peran (`admin` dan `pembaca`), serta CRUD buku dan kategori. Fitur yang direncanakan untuk ditambah adalah pencarian judul (`cari`) dan filter kategori (`kategori_id`) lewat query `GET` pada halaman `/buku`.

| Pengguna | Masalah | Kebutuhan Terukur |
|---|---|---|
| Admin (Petugas Lab) | Daftar buku sulit ditelusuri jika datanya makin banyak. | Bisa cari judul dan filter kategori, tetap bisa tambah/ubah/hapus buku. |
| Pembaca (Mahasiswa) | Tidak cepat menemukan buku yang dicari. | Bisa cari judul dan filter kategori tanpa akses fungsi tulis. |

## 2. Matriks Kebutuhan, Hak Akses, dan Batasan

| Fitur | Admin | Pembaca | Kriteria Penerimaan |
|---|---|---|---|
| Login / logout | Ya | Ya | Password akun tersimpan dalam bentuk hash; logout mengakhiri sesi. |
| Daftar dan cari | Ya | Ya | `GET /buku?cari=Laravel` menampilkan `BK002`. |
| Filter kategori | Ya | Ya | Filter kategori `Pemrograman` menampilkan `BK001` dan `BK002`. |
| Tambah / ubah / hapus | Ya | Tidak | Pembaca mendapat HTTP `403` meskipun mengetik URL secara langsung. |

**Batasan rancangan:**
- Tampilan memakai HTML dan kontrol browser standar tanpa CSS.
- Melanjutkan satu aplikasi dan satu repository individu dari Modul 12 (`praktikum_web_2401020071`), bukan proyek baru atau kelompok.
- Tidak menambah fitur peminjaman atau tabel baru di luar `users`, `kategoris`, dan `bukus`.
- Tidak menyimpan kata sandi aktif, token sesi, atau file `.env` di repository maupun laporan.

## 3. Skema Data dan Alur MVC

### Skema Tiga Tabel
Skema berikut sesuai dengan migrasi yang sudah berjalan di proyek Modul 12:

| Entitas | Atribut Pokok | Relasi / Aturan |
|---|---|---|
| `users` | `id`, `name`, `email`, `password`, `role` | `id` PK; `email` unik; `password` di-hash; `role` `varchar(20)` default `pembaca` (`admin` / `pembaca`). |
| `kategoris` | `id`, `nama` | `id` PK; `nama` unik; satu kategori memiliki banyak buku (`hasMany`). |
| `bukus` | `id`, `kode`, `judul`, `kategori_id` | `id` PK; `kode` `varchar(10)` unik; `kategori_id` FK ke `kategoris.id` (`belongsTo`). |

### Rancangan Route dan Komponen

| Route / Komponen | Fungsi |
|---|---|
| `GET /buku` | Menampilkan daftar buku yang sudah berjalan; direncanakan ditambah filter judul dan kategori. |
| `GET /buku?cari=Laravel` | Rancangan keluaran: hanya menampilkan `BK002`. |
| `GET /buku/create` | Tetap khusus admin (`auth` + `can:kelola-buku`); pembaca mendapat `403`. |
| `POST / PUT / DELETE /buku` | Tetap khusus admin dengan validasi controller dan `@csrf`. |

### Alur MVC Rencana Filter

| Langkah | Komponen | Hasil |
|---|---|---|
| 1. Pembaca memasukkan `cari=Laravel` | `GET /buku` -> `BukuController@index` | Query `cari` dan `kategori_id` divalidasi. |
| 2. Filter data | Model `Buku` dengan relasi `Kategori` | Hanya `BK002` yang ditemukan. |
| 3. Sajikan daftar | `resources/views/buku/index.blade.php` | Tabel tampil satu baris tanpa kolom Aksi untuk pembaca. |
| 4. Pembaca coba `/buku/create` | Middleware `auth` -> `can:kelola-buku` | Ditolak `403` sebelum masuk ke controller CRUD. |

Perubahan kode pada Modul 14 dibatasi pada `BukuController@index`, `resources/views/buku/index.blade.php`, serta pengujian dan dokumentasi.

## 4. Wireframe Rancangan (Acuan Modul 14)

Gambar di bawah adalah rancangan tampilan untuk acuan pembuatan Blade di Modul 14, bukan hasil program yang sudah dijalankan pada Modul 13.

1. Wireframe tampilan Pembaca (`GET /buku?cari=Laravel`, satu baris `BK002`, tanpa tombol Tambah Buku dan tanpa kolom Aksi):

![Wireframe Rancangan Pembaca](wireframe/wireframe-pembaca-filter.png)

2. Wireframe tampilan Admin (form filter sama, namun tetap menampilkan tautan Tambah Buku dan kolom Aksi):

![Wireframe Rancangan Admin](wireframe/wireframe-admin-filter.png)

## 5. Backlog Modul 14 dan Kriteria Penerimaan

### Backlog Praktik Modul 14

| Urutan | Langkah Praktik Modul 14 | Bukti Selesai |
|---|---|---|
| 1 | Validasi input `cari` (`nullable`, `string`, di-`trim`, maksimal 100 karakter) dan `kategori_id` (`nullable`, `exists:kategoris,id`). | Input salah ditolak; input valid atau kosong diterima. |
| 2 | Memfilter data pada `BukuController@index` menggunakan Eloquent. | Hanya `BK002` yang tampil saat `cari=Laravel`. |
| 3 | Menampilkan form filter di `index.blade.php`, mempertahankan nilai filter aktif, menampilkan pesan saat hasil kosong, dan tetap membedakan peran dengan `@can('kelola-buku')`. | Admin melihat kolom Aksi, pembaca tidak, nilai filter tetap tampil, dan hasil kosong ditangani rapi. |
| 4 | Menguji CRUD admin, larangan akses tulis pembaca (`403`), dan relasi kategori. | Tabel uji terisi dan temuan masalah sudah diperbaiki. |
| 5 | Melakukan commit perubahan di branch `praktik/filter-buku` dan menyusun laporan. | Riwayat Git rapi dan bukti tangkapan layar browser asli lengkap. |

### Kriteria Penerimaan

1. **Pembaca mencari judul:** Diberikan akun pembaca serta data `BK001` dan `BK002`; ketika membuka `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil dan tidak ada tautan Tambah Buku maupun kolom Aksi.
2. **Admin mencari judul:** Diberikan akun admin serta data `BK001` dan `BK002`; ketika membuka `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil, sementara tautan Tambah Buku dan kolom Aksi tetap muncul.
3. **Filter kategori:** Diberikan akun admin atau pembaca yang sudah login; ketika memilih kategori `Pemrograman` (`GET /buku?kategori_id=1`); maka buku dengan kategori `Pemrograman` (`BK001` dan `BK002`) tampil di tabel.
4. **Input kosong dan input tidak valid:** Diberikan pengguna pada halaman `/buku`; ketika `cari` dan `kategori_id` kosong maka seluruh buku tampil, sedangkan ketika `cari` lebih dari 100 karakter atau `kategori_id` tidak ada di database maka validasi menolak permintaan.
5. **Akses URL tulis oleh pembaca:** Diberikan akun pembaca yang sedang login; ketika mengakses `GET /buku/create` atau mengirim `POST /buku` maupun `PUT/DELETE /buku/{buku}`; maka server mengembalikan status `403` dan data buku tidak berubah.
6. **Hasil pencarian tidak ditemukan:** Diberikan pengguna terautentikasi pada halaman `/buku`; ketika mengakses `GET /buku?cari=TidakAda`; maka nilai kata kunci tetap tampil di kolom pencarian dan tabel menampilkan pesan bahwa data buku tidak ditemukan tanpa error.

### Rencana Repository
Branch `main` dipertahankan dalam kondisi baseline Modul 12 yang bekerja ditambah folder `docs/`. Pada Modul 14 akan dibuat branch `praktik/filter-buku` dari `main` untuk pengerjaan kode filter.

## 6. Uji Hasil Praktik

| Skenario Uji | Hasil yang Diharapkan | Hasil Aktual |
|---|---|---|
| Dua aktor dan masalah | Admin serta pembaca dan kebutuhannya tertulis. | Sesuai, kebutuhan admin dan pembaca sudah dicatat di Bagian 1. |
| Matriks izin | CRUD admin, baca/cari kedua peran, larangan pembaca jelas. | Sesuai, pembagian hak akses dan batasan sudah disusun di Bagian 2. |
| Skema data | Tiga tabel, kunci, FK, dan aturan unik konsisten. | Sesuai, `users`, `kategoris`, dan `bukus` cocok dengan hasil `php artisan migrate:status`. |
| Wireframe dan alur | Label, keluaran `BK002`, dan alur MVC sesuai. | Sesuai, alur 4 langkah dan wireframe Pembaca/Admin sudah dibuat di Bagian 3 dan 4. |
| Backlog dan kriteria | Langkah dapat diuji pada Modul 14. | Sesuai, 5 butir backlog dan 6 kriteria penerimaan (setelah revisi v1.1) siap dipakai pada Modul 14. |

## 7. Catatan Konsultasi dan Revisi Rancangan

### Catatan Hasil Konsultasi
- **Topik:** Pemeriksaan rancangan filter pencarian judul, filter kategori, hak akses, dan kriteria pengujian untuk acuan Modul 14.
- **Ringkasan masukan:**
  1. Validasi parameter `cari` dan `kategori_id` perlu ditegaskan bersifat opsional (`nullable`) dan spasi berlebih pada `cari` dibersihkan (`trim`) agar permintaan tanpa filter tetap berjalan normal.
  2. Nilai filter yang sedang dipakai perlu tetap ditampilkan kembali di input/dropdown form setelah tombol *Terapkan* diklik, serta disiapkan penanganan tampilan apabila hasil pencarian berjumlah 0 baris.

### Log Revisi Rancangan (v1.0 ke v1.1)

| Bagian | Sebelum Revisi (v1.0) | Sesudah Revisi (v1.1) | Alasan Revisi |
|---|---|---|---|
| Validasi & Backlog #1 | Hanya menyebutkan batas `cari` <= 100 karakter dan `kategori_id` ada di database. | Ditambahkan aturan `nullable` pada kedua parameter dan `trim` untuk `cari`. | Mencegah halaman `/buku` tanpa query gagal validasi saat dibuka pertama kali. |
| Tampilan Filter & Backlog #3 | Hanya menyebutkan menampilkan form filter dan membedakan peran. | Ditambahkan ketentuan mempertahankan nilai filter aktif di form dan menampilkan pesan saat hasil pencarian kosong. | Memudahkan pengguna melihat filter yang aktif dan membedakan hasil kosong dari error sistem. |
| Kriteria Penerimaan | Terdiri dari 5 kriteria (belum mencakup kondisi hasil 0 baris). | Ditambahkan kriteria ke-6 untuk skenario pencarian tanpa hasil (`cari=TidakAda`). | Melengkapi kasus uji negatif/kosong agar siap diuji pada Modul 14. |
