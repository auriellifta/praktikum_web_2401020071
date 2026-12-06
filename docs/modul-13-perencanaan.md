# Dokumen Perencanaan Praktik Aplikasi Terintegrasi (Modul 13)

- **Nama:** Auriel Lifta Ekeriana G
- **NIM:** 2401020071
- **Mata Kuliah:** Praktikum Pemrograman Web (INF11197)
- **Repository:** `https://github.com/auriellifta/praktikum_web_2401020071`
- **Status Dokumen:** Versi 1.0 (Rancangan Awal — Belum Menambah Kode Fitur Baru)

> **Catatan Ruang Lingkup:** Modul 13 berfokus pada perancangan aplikasi katalog buku laboratorium lanjutan dari Modul 12. Implementasi kode filter pencarian dan kategori dilakukan pada **Modul 14** di branch `praktik/filter-buku`, sedangkan branch `main` dipertahankan dalam kondisi baseline Modul 12 yang stabil.

---

## 1. Kasus dan Analisis Kebutuhan Pengguna

### Deskripsi Kasus: Katalog Buku Laboratorium
Petugas laboratorium berperan sebagai **admin** yang mengelola data katalog buku. Mahasiswa berperan sebagai **pembaca** yang perlu menemukan buku dengan cepat berdasarkan judul atau kategori tanpa memiliki hak untuk mengubah data. Baseline Modul 12 sudah menyediakan fitur autentikasi (`login`/`logout`), dua peran (`admin` dan `pembaca`), serta pengelolaan data `bukus` dan `kategoris`. Penambahan yang direncanakan untuk Modul 14 adalah fitur pencarian judul (`cari`) dan filter kategori (`kategori_id`) berbasis query string `GET` pada halaman daftar buku (`/buku`).

### Tabel Analisis Dua Aktor dan Masalah
| Pengguna | Peran di Sistem | Masalah | Kebutuhan Terukur |
|---|---|---|---|
| Petugas Laboratorium | `admin` | Daftar buku sulit ditelusuri saat jumlah koleksi bertambah. | Dapat mencari buku berdasarkan judul dan memfilter berdasarkan kategori, serta tetap dapat menambah, mengubah, dan menghapus buku. |
| Mahasiswa | `pembaca` | Tidak cepat menemukan buku yang dibutuhkan pada daftar yang panjang. | Dapat mencari buku berdasarkan judul dan memfilter berdasarkan kategori tanpa memiliki akses fungsi tulis (tambah/ubah/hapus). |

---

## 2. Percobaan 1 — Matriks Kebutuhan, Hak Akses, dan Batasan

### Matriks Kebutuhan dan Hak Akses
| Fitur | Admin | Pembaca | Kriteria Penerimaan Ringkas |
|---|---|---|---|
| Login / Logout | Ya | Ya | Akun tersimpan dengan password ter-hash; logout mengakhiri sesi dan meregenerasi token CSRF. |
| Daftar dan Cari Judul | Ya | Ya | Permintaan `GET /buku?cari=Laravel` menghasilkan `BK002` (*Belajar Laravel*). |
| Filter Kategori | Ya | Ya | Memilih kategori `Pemrograman` menampilkan `BK001` dan `BK002` (beserta buku lain pada kategori tersebut). |
| Tambah / Ubah / Hapus Buku | Ya | Tidak | Pembaca memperoleh respons HTTP `403` walau mengetik URL langsung (`/buku/create`, `/buku/{id}/edit`) atau mengirim request tulis (`POST`/`PUT`/`DELETE`). |

### Batasan Rancangan
1. Antarmuka menggunakan **HTML dan kontrol browser standar tanpa CSS** (fokus pada fungsionalitas dan keamanan).
2. Menggunakan **satu aplikasi dan satu repository individu** lanjutan dari Modul 12 (`praktikum_web_2401020071`), bukan proyek kelompok atau proyek baru.
3. **Tidak menambah fitur peminjaman** atau tabel basis data baru di luar kebutuhan tiga tabel yang sudah ada (`users`, `kategoris`, `bukus`).
4. Tidak mencantumkan kredensial aktif, token sesi, atau berkas `.env` ke dalam repository maupun laporan.

---

## 3. Percobaan 2 — Skema Basis Data (3 Tabel) dan Alur MVC

### A. Skema Tiga Tabel (Konsisten dengan Migrasi Baseline Modul 12)
| Entitas (Tabel) | Atribut Pokok | Kunci, Relasi, dan Aturan Integritas |
|---|---|---|
| `users` | `id`, `name`, `email`, `password`, `role` | `id` Primary Key; `email` `UNIQUE`; `password` di-hash (`bcrypt`/cast `hashed`); `role` `varchar(20)` default `'pembaca'` (nilai: `admin` / `pembaca`, tidak dimasukkan ke mass-assignment `$fillable`). |
| `kategoris` | `id`, `nama` | `id` Primary Key; `nama` `UNIQUE`; relasi *one-to-many* (`Kategori::hasMany(Buku::class)`), satu kategori memiliki banyak buku. |
| `bukus` | `id`, `kode`, `judul`, `kategori_id` | `id` Primary Key; `kode` `varchar(10)` `UNIQUE`; `judul` `varchar(255)`; `kategori_id` Foreign Key ke `kategoris.id` (`Buku::belongsTo(Kategori::class)`). |

### B. Rancangan Rute dan Komponen
| Route atau Komponen | Fungsi |
|---|---|
| `GET /buku` | Menampilkan daftar buku yang sudah berjalan; direncanakan menerima filter opsional judul (`cari`) dan kategori (`kategori_id`). |
| `GET /buku?cari=Laravel` | Rancangan keluaran pencarian judul: hanya menampilkan buku `BK002` (*Belajar Laravel*). |
| `GET /buku/create` | Tetap khusus `admin` (dilindungi `middleware('auth')` + `middleware('can:kelola-buku')`); pembaca mendapat `403`. |
| `POST / PUT / DELETE /buku` | Tetap khusus `admin` dengan validasi input di `BukuController` dan proteksi `@csrf`. |

### C. Alur MVC Rencana Filter dan Proteksi Otorisasi (4 Langkah)
| Langkah | Komponen MVC / Middleware | Hasil yang Diharapkan |
|---|---|---|
| 1. Pembaca memasukkan `cari=Laravel` | `GET /buku` → `BukuController@index` | Parameter query (`cari`, `kategori_id`) tervalidasi. |
| 2. Filter data katalog | Model `Buku` dengan eager loading relasi `Kategori` (`Buku::with('kategori')`) | Hanya data `BK002` yang cocok dengan kata kunci `Laravel` ditemukan. |
| 3. Sajikan daftar buku | View `resources/views/buku/index.blade.php` | Tabel menampilkan satu baris (`BK002`) tanpa tautan *Tambah Buku* dan tanpa kolom *Aksi* untuk pembaca. |
| 4. Pembaca mencoba akses `/buku/create` | Middleware `auth` → `can:kelola-buku` (Gate `kelola-buku`) | Request ditolak dengan status HTTP `403` sebelum `BukuController@create` dijalankan. |

### D. Batas Perubahan Kode pada Modul 14
Sesuai arahan Modul 13, implementasi Modul 14 dibatasi hanya pada:
- `app/Http/Controllers/BukuController.php` (metode `index()` untuk validasi query dan filter Eloquent)
- `resources/views/buku/index.blade.php` (penambahan form filter `GET` dengan tetap mempertahankan arahan `@can('kelola-buku')`)
- Pengujian dan dokumentasi laporan.

---

## 4. Percobaan 3 — Wireframe Rancangan (Acuan Modul 14)

> **Peringatan:** Wireframe di bawah ini adalah **rancangan antarmuka** sebagai acuan implementasi Blade pada Modul 14, **bukan** tangkapan layar hasil program yang sudah dijalankan pada Modul 13.

- **Wireframe Pembaca (hasil pencarian `cari=Laravel`):** `docs/wireframe/wireframe-pembaca-filter.png`
  - Menampilkan judul *Rancangan Daftar Buku*, informasi akun pembaca (`Masuk sebagai Pembaca Uji (pembaca)`), tombol `Keluar`, input `Cari judul` berisi `Laravel`, dropdown `Kategori` bernilai `Semua`, tombol `Terapkan`, dan tabel 3 kolom (`Kode | Judul | Kategori`) dengan satu baris hasil `BK002 | Belajar Laravel | Pemrograman` tanpa kolom `Aksi`.

  ![Wireframe Rancangan Pembaca](wireframe/wireframe-pembaca-filter.png)

- **Wireframe Admin (verifikasi hak akses tulis tetap utuh):** `docs/wireframe/wireframe-admin-filter.png`
  - Memuat form filter `GET` yang sama, namun tetap menampilkan tautan `Tambah Buku` serta kolom `Aksi` (`Ubah`, `Hapus`).

  ![Wireframe Rancangan Admin](wireframe/wireframe-admin-filter.png)

---

## 5. Percobaan 4 — Backlog Modul 14, Kriteria Penerimaan, dan Strategi Repository

### A. Backlog Praktik Modul 14 (5 Butir)
| Urutan | Langkah Praktik Modul 14 | Bukti Selesai (*Definition of Done*) |
|---|---|---|
| 1 | Validasi query `cari` (opsional, string, ≤ 100 karakter) dan `kategori_id` (opsional, harus ada di `kategoris.id`). | Input tidak valid ditolak oleh validasi; input valid atau kosong diterima. |
| 2 | Memperbarui `BukuController@index` untuk memfilter data menggunakan Eloquent (`with('kategori')`, filter `judul` dengan `LIKE`, dan filter `kategori_id`). | Permintaan `GET /buku?cari=Laravel` hanya menampilkan `BK002`; filter kategori menampilkan buku sesuai kategorinya. |
| 3 | Memperbarui `resources/views/buku/index.blade.php` agar menampilkan form filter `GET` (HTML polos tanpa CSS) dan tetap membedakan tampilan peran dengan `@can('kelola-buku')`. | Admin melihat form filter, tautan *Tambah Buku*, dan kolom *Aksi*; pembaca hanya melihat form filter dan tabel daftar tanpa fungsi tulis. |
| 4 | Melakukan pengujian menyeluruh: CRUD admin, pencarian & filter kedua peran, larangan akses tulis pembaca (`403`), dan keutuhan relasi kategori. | Matriks pengujian terisi lengkap dan seluruh temuan/issue ditutup. |
| 5 | Melakukan commit perubahan secara terstruktur pada branch `praktik/filter-buku`, push ke GitHub, dan menyusun laporan Modul 14. | Riwayat commit Git bersih (tanpa `.env`/kredensial) dan bukti tangkapan layar browser asli tersedia. |

### B. Kriteria Penerimaan (*Acceptance Criteria*)
1. **AC-01 (Pencarian Judul — Pembaca):** Diberikan akun `pembaca` yang sudah login serta data buku `BK001` (*Dasar PHP*) dan `BK002` (*Belajar Laravel*); ketika pengguna mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil pada tabel dan tidak ada tautan *Tambah Buku* maupun kolom *Aksi*.
2. **AC-02 (Pencarian Judul — Admin):** Diberikan akun `admin` yang sudah login serta data buku `BK001` dan `BK002`; ketika pengguna mengakses `GET /buku?cari=Laravel`; maka hanya `BK002` yang tampil pada tabel, sementara tautan *Tambah Buku* dan kolom *Aksi* (`Ubah`/`Hapus`) tetap tampil.
3. **AC-03 (Filter Kategori):** Diberikan pengguna terautentikasi (`admin` atau `pembaca`) serta kategori `Pemrograman` (berisi `BK001` dan `BK002`) dan `Basis Data`; ketika pengguna memilih kategori `Pemrograman` (`GET /buku?kategori_id=1`); maka tabel hanya menampilkan buku berkategori `Pemrograman` (`BK001`, `BK002`, dst.) dan tidak menampilkan buku dari kategori lain.
4. **AC-04 (Input Kosong dan Input Tidak Valid):** Diberikan pengguna terautentikasi pada halaman `/buku`; ketika parameter `cari` dan `kategori_id` dikosongkan (`GET /buku`), maka seluruh daftar buku tampil; sedangkan ketika `cari` melebihi 100 karakter atau `kategori_id` tidak terdaftar pada tabel `kategoris`, maka validasi menolak permintaan tanpa menimbulkan error server (`500`).
5. **AC-05 (Perlindungan URL Tulis Terlarang):** Diberikan akun `pembaca` yang sudah login; ketika pengguna mengakses langsung `GET /buku/create` atau mengirim permintaan tulis `POST /buku`, `PUT /buku/{buku}`, maupun `DELETE /buku/{buku}`; maka middleware `can:kelola-buku` mengembalikan respons HTTP `403` dan jumlah data buku di basis data tetap tidak berubah.

### C. Strategi Repository Git
- **Branch `main`:** Dipertahankan dalam kondisi aplikasi baseline Modul 12 yang bekerja stabil (ditambah dokumentasi perencanaan Modul 13 di direktori `docs/`).
- **Branch `praktik/filter-buku`:** Akan dibuat pada **Modul 14** dari `main` khusus untuk mengimplementasikan perubahan `BukuController@index`, `resources/views/buku/index.blade.php`, dan pengujian fitur filter.

---

## 6. Uji Hasil Praktik (Verifikasi Kelengkapan Rancangan Modul 13)

| No | Skenario Uji | Hasil yang Diharapkan | Hasil Aktual Verifikasi |
|---|---|---|---|
| 1 | Dua aktor dan masalah | Admin serta pembaca dan kebutuhannya tertulis jelas. | **Terpenuhi** — Petugas Laboratorium (`admin`) dan Mahasiswa (`pembaca`) beserta masalah dan kebutuhan terukur telah terdokumentasi pada Bagian 1. |
| 2 | Matriks izin | CRUD admin, baca/cari kedua peran, dan larangan pembaca jelas. | **Terpenuhi** — 4 fitur utama, pembagian hak akses `Ya`/`Tidak`, kriteria penerimaan, dan batasan rancangan lengkap pada Bagian 2. |
| 3 | Skema data | Tiga tabel, kunci, FK, dan aturan unik konsisten. | **Terpenuhi** — `users`, `kategoris`, `bukus` (PK, FK `kategori_id`, `UNIQUE` pada `email`, `nama`, `kode`) terverifikasi cocok 100% dengan 6 migrasi aktif (`php artisan migrate:status` semua `Ran`). |
| 4 | Wireframe dan alur | Label, keluaran `BK002`, dan alur MVC sesuai. | **Terpenuhi** — Alur MVC 4 langkah serta wireframe versi Pembaca dan Admin (`wireframe-pembaca-filter.png`, `wireframe-admin-filter.png`) telah tersedia dengan judul *Rancangan Daftar Buku* dan keterangan rancangan Modul 14. |
| 5 | Backlog dan kriteria | Langkah dapat diuji pada Modul 14. | **Terpenuhi** — 5 butir backlog beserta bukti selesai dan 5 kriteria penerimaan format *Given–When–Then* (`AC-01` s.d. `AC-05`) siap menjadi acuan uji Modul 14. |

---

## 7. Catatan Konsultasi dan Revisi Rancangan
*(Akan dilengkapi pada Tahap 4 setelah wireframe selesai, disertai 1 revisi rancangan yang terlacak pada commit Git terpisah.)*
