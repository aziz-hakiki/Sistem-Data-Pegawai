# PRODUCT REQUIREMENT DOCUMENT (PRD)
## SIMPEG PPSDMAP — Sistem Informasi Manajemen Data Pegawai
**Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan**
**Kementerian Perhubungan Republik Indonesia**

---

| Dokumen | Deskripsi |
| :--- | :--- |
| **Versi Dokumen** | 1.0.0 |
| **Status** | Draft Ready for Approval |
| **Penulis** | Antigravity AI & Tim Pengembang PPSDMAP |
| **Target Rilis** | Q4 2026 |
| **Tech Stack** | **Backend:** Laravel 12 (PHP 8.2+) <br> **Frontend:** Blade, Tailwind CSS v4, Alpine.js / Vanilla JS, Chart.js <br> **Database:** SQLite / MySQL (Laragon) |

---

## 1. Executive Summary & Latar Belakang

### 1.1 Latar Belakang
Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan (PPSDMAP) di bawah naungan Badan Pengembangan Sumber Daya Manusia Perhubungan (BPSDMP) Kementerian Perhubungan mengelola aparatur sipil negara yang terdiri dari **Pegawai Negeri Sipil (PNS)**, **Pegawai Pemerintah dengan Perjanjian Kerja (PPPK)**, dan **PPPK Paruh Waktu**.

Saat ini data kepegawaian berasal dari rekonsiliasi berkala format BKN/Kemenhub (sebagaimana tercermin pada file `DRH_ALL_Pusat Pengembangan Sumber Daya Manusia Aparatur Perhubungan_20261021.xlsx`). Untuk mendukung pengambilan keputusan pimpinan dan efisiensi bagian kepegawaian, dibutuhkan sistem internal berbasis web yang:
1. Menampilkan **analitik visual & ringkasan eksekutif** (Dashboard).
2. Memfasilitasi **manajemen data pegawai lengkap** (CRUD, Import Excel, Export Excel/PDF).
3. Memberikan sistem peringatan dini **estimasi masa pensiun** (Pensiun ≤ 5 tahun).
4. Menyediakan **antarmuka modern, responsif, dan rapi** sesuai acuan desain mock-up UI yang telah ditetapkan.

---

## 2. Analisis Aset & Desain Eksisting

Berdasarkan telaah mendalam terhadap seluruh aset di folder `assets/`:

### 2.1 Halaman Login (`Login.png`)
* **Layout**: Minimalis terpusat (*centered card*) dengan latar belakang abu-abu sangat muda / slate-50 (`#f8fafc`).
* **Branding**: Logo resmi PPSDMAP (Sayap Emas dan Perisai Perhubungan) di bagian atas card.
* **Judul**: "Masuk Ke Sistem", Subjudul: "Sistem Data Pegawai PPSDMAP".
* **Form Elemen**:
  * Input Email (Placeholder: form standard)
  * Input Password (dengan icon toggle tampilkan/sembunyikan password)
  * Checkbox: "Remember me"
  * Tombol Aksi: Tombol full-width warna Dark Navy (`#111c35` / `#0f172a`).

### 2.2 Halaman Dashboard (`Dashboard.png`)
* **Sidebar Navigasi (Kiri)**:
  * Latar Dark Navy (`#0f172a` / `#0b1329`).
  * Logo badge: "SP" (kuning emas) dengan label "SIMPEG - Sistem Data Pegawai".
  * Navigasi Utama:
    * `Dashboard` (Icon grid/dashboard, status aktif dengan background biru tua `#0f4a75`)
    * `Data Pegawai` (Icon group/users)
    * `Pengguna` (Icon user settings)
* **Baris 1 - Kartu Metrik Utama (4 Kartu KPI)**:
  1. **Total Pegawai**: Menampilkan total pegawai aktif (dinamis dari database, contoh data asli: 146 pegawai) serta jumlah unit kerja.
  2. **PNS / PPPK**: Jumlah dan persentase perbandingan pegawai PNS vs PPPK.
  3. **Rata-rata Usia**: Usia rata-rata pegawai, dilengkapi catatan usia termuda dan usia tertua.
  4. **Pensiun ≤ 5 Tahun**: Jumlah pegawai yang memasuki masa pensiun dalam ≤ 5 tahun, dilengkapi border/aksen peringatan kuning-oranye dan tautan cepat (*"Lihat daftar"*).
* **Baris 2 - Visualisasi & Analitik (4 Kartu Grafik)**:
  1. **Golongan**: Horizontal Bar Chart per jenjang golongan (Gol I, Gol II, Gol III, Gol IV, serta Golongan PPPK).
  2. **Pendidikan Terakhir**: Horizontal Bar Chart sebaran pendidikan (SMA/SLTA, D-III, D-IV/S-1, S-2, S-3).
  3. **Jenis Kelamin**: Donut Chart perbandingan Laki-laki vs Perempuan dengan total keseluruhan di tengah.
  4. **Sebaran Usia**: Vertical Bar Chart kelompok umur (<25, 25–34, 35–44, 45–54, 55+).
* **Baris 3 - Ringkasan Daftar Pegawai**:
  * Tabel cepat (*quick table*) menampilkan cuplikan pegawai dengan kolom: No, Nama, NIP, Jabatan, Golongan, Unit Kerja, Status (badge PNS/PPPK), Usia, Pendidikan, dan Aksi.
  * Navigasi paginasi: "Sebelumnya" & "Berikutnya".

### 2.3 Halaman Data Pegawai (`Data Pegawai.png`)
* **Header & Tombol Tindakan Cepat**:
  * Judul: "Data Pegawai".
  * Tombol `Import` (Dropdown / Modal upload file Excel DRH).
  * Tombol `Ekspor` (Dropdown ekspor ke Excel / PDF).
  * Tombol `+ Tambah Pegawai` (Tombol utama warna biru cerah / navy untuk membuka modal/halaman input data).
* **Filter & Pencarian Lanjutan**:
  * Search bar: *"Cari nama, NIP, atau NIK"*.
  * Filter Dropdown: Unit Kerja (Bagian Umum, Bidang Diklat Manajerial, Bidang Diklat Struktural & Fungsional, Bidang Perencanaan, Pusat PPSDMAP).
  * Filter Dropdown: Golongan.
  * Filter Dropdown: Status (PNS, PPPK, PPPK Paruh Waktu).
  * Teks indikator jumlah hasil pencarian (*contoh: "146 pegawai"*).
* **Tabel Lengkap Data Pegawai**:
  * Kolom: No, Nama Pegawai, NIP, Jabatan, Gol, Unit Kerja, Status Kepegawaian (Badge PNS: Biru muda; Badge PPPK: Amber/Kuning), Usia, Pendidikan Terakhir, Aksi (Detail, Edit, Hapus).
  * Paginasi lengkap dengan tombol navigasi responsif.

### 2.4 Analisis Data Sumber DRH Excel (`DRH_ALL_...xlsx`)
Berdasarkan parsing baris data aktual PPSDMAP:
* **Total Baris Data Aktif**: 146 Pegawai.
* **Komposisi Pegawai**:
  * PNS: 120 orang (82.2%)
  * PPPK: 21 orang (14.4%)
  * PPPK Paruh Waktu: 5 orang (3.4%)
* **Distribusi 5 Unit Kerja PPSDMAP**:
  1. Bagian Umum (62 pegawai)
  2. Bidang Perencanaan Pengembangan Kompetensi SDM Aparatur (24 pegawai)
  3. Pusat PPSDMAP (Pimpinan / Struktural Inti) (22 pegawai)
  4. Bidang Pendidikan dan Pelatihan Manajerial (21 pegawai)
  5. Bidang Pendidikan dan Pelatihan Struktural dan Fungsional (17 pegawai)
* **Sebaran Jenis Kelamin**: Laki-laki: 89 orang (61%), Perempuan: 57 orang (39%).
* **Rentang Usia**: Usia termuda 23 tahun, tertua 64 tahun (Rata-rata 40,5 tahun).
* **Kolom Data Eksisting Lengkap (25 Atribut)**:
  1. `No`
  2. `Nama`
  3. `NIP` (Format: YYYYMMDD YYYYMM X XXX)
  4. `NIK` (16 Digit)
  5. `ID BKN` (UUID 32-char dari BKN)
  6. `Karpeg` (Nomor Kartu Pegawai)
  7. `Jenis Kelamin` (L / P)
  8. `Agama` (Islam, Kristen, dll.)
  9. `Golongan` (I/a s.d. IV/d untuk PNS; V, VII, IX, X untuk PPPK)
  10. `TMT Golongan` (Tanggal Mulai Tugas Golongan)
  11. `Nama Jabatan` (Jabatan Struktural / Fungsional / Pelaksana)
  12. `TMT Jabatan`
  13. `Unit Kerja`
  14. `Unit Kantor`
  15. `Eselon I` (BPSDMP)
  16. `Jenis Pegawai` (PNS / PPPK / PPPK PARUH WAKTU)
  17. `Status Kepegawaian` (AKTIF, TUGAS BELAJAR, dll.)
  18. `Usia`
  19. `Pendidikan Terakhir - Tingkat` (S-3, S-2, S-1, D-IV, D-III, SLTA, dll.)
  20. `Pendidikan Terakhir - Institusi` (Nama Kampus / Sekolah)
  21. `Pendidikan Terakhir - Jurusan`
  22. `Alamat`
  23. `Email`
  24. `No HP / WhatsApp`
  25. `Status` (Aktif)

---

## 3. Profil Pengguna (User Persona & Hak Akses)

| Role | Deskripsi | Hak Akses |
| :--- | :--- | :--- |
| **Super Admin / Admin Kepegawaian** | Staf Bagian Umum / Subbagian Kepegawaian PPSDMAP | Full CRUD data pegawai, import data dari Excel DRH, ekspor data (Excel & PDF), kelola akun pengguna, kelola master data unit & golongan. |
| **Pimpinan / Viewer Eksekutif** | Kepala Pusat / Kepala Bidang / Koordinator | Akses Dashboard analitik, melihat daftar & profil detail pegawai, mengunduh laporan ekspor. (Read-only). |
| **Operator Data** | Petugas input & verifikasi | Tambah, ubah, dan perbarui data pegawai serta dokumen pendukung. |

---

## 4. Fitur Utama & Kebutuhan Fungsional (Functional Requirements)

### 4.1 Modul Otentikasi (Authentication)
* **FR-AUTH-01**: Halaman Login sesuai referensi `Login.png` dengan logo PPSDMAP.
* **FR-AUTH-02**: Validasi kredensial (Email & Password) dengan opsi "Remember Me".
* **FR-AUTH-03**: Fitur tampilkan/sembunyikan password (*toggle show/hide password*).
* **FR-AUTH-04**: Logout yang aman dengan invalidasi session token.
* **FR-AUTH-05**: Proteksi middleware untuk seluruh rute terautentikasi.

### 4.2 Modul Dashboard & Analitik Eksekutif
* **FR-DSH-01**: **Ringkasan Kartu Metrik (KPI Cards)**:
  * Total Pegawai (realtime count).
  * Komposisi PNS vs PPPK dengan persentase otomatis.
  * Rata-rata usia, usia termuda, dan usia tertua yang dihitung otomatis dari tanggal lahir / NIP.
  * Jumlah Pegawai Masuk Masa Pensiun (≤ 5 tahun).
* **FR-DSH-02**: **Visualisasi Grafik Interaktif**:
  * Grafik Sebaran Golongan (Golongan I, II, III, IV, PPPK).
  * Grafik Sebaran Jenjang Pendidikan (S-3, S-2, S-1, D-III, SLTA).
  * Grafik Donut Komposisi Gender (Laki-laki vs Perempuan).
  * Histogram Sebaran Kelompok Usia (<25 th, 25-34 th, 35-44 th, 45-54 th, 55+ th).
* **FR-DSH-03**: **Tabel Cuplikan Cepat**:
  * Menampilkan 6 hingga 10 data pegawai terakhir / teratas dengan filter cepat.
  * Tautan langsung ke halaman Data Pegawai lengkap.

### 4.3 Modul Manajemen Data Pegawai (Master Pegawai)
* **FR-PEG-01 (Daftar & Pencarian)**:
  * Menampilkan data tabel pegawai dengan pagination server-side atau client-side cepat.
  * Pencarian instan berdasarkan **Nama**, **NIP**, atau **NIK**.
  * Filter multi-kriteria berdasarkan:
    * Unit Kerja
    * Golongan / Ruang
    * Status Kepegawaian (PNS / PPPK / PPPK Paruh Waktu)
* **FR-PEG-02 (Tambah & Edit Data Pegawai)**:
  * Form input data mencakup seluruh 25 atribut DRH.
  * Fitur unggah pas foto pegawai (format PNG/JPG/WebP).
  * Validasi NIP (18 karakter) dan NIK (16 karakter).
  * Auto-kalkulasi usia dan estimasi pensiun berdasarkan NIP / Tanggal Lahir.
* **FR-PEG-03 (Detail Profil Pegawai)**:
  * Halaman profil detail (*view card*) menampilkan identitas, riwayat kepangkatan, pendidikan, unit penempatan, dan kontak.
* **FR-PEG-04 (Hapus Data Pegawai)**:
  * Fitur hapus data dengan dialog konfirmasi (*soft-delete* atau *hard-delete* dengan log audit).

### 4.4 Modul Import & Export Data
* **FR-IO-01 (Import Excel DRH Otomatis)**:
  * Kemampuan membaca langsung file resmi format Kemenhub: `DRH_ALL_*.xlsx`.
  * Mekanisme *parsing* cerdas (melewati header baris 1–8 dan membaca mulai baris ke-9).
  * Validasi *upsert*: jika NIP sudah ada maka dilakukan update; jika belum ada maka dibuat baru.
  * Preview & ringkasan hasil import (jumlah sukses, jumlah gagal, log error).
* **FR-IO-02 (Export Data ke Excel)**:
  * Mengunduh seluruh atau data tersaring ke dalam spreadsheet Excel (`.xlsx`).
* **FR-IO-03 (Export Laporan ke PDF)**:
  * Cetak lembar biodata pegawai atau rekap daftar pegawai dalam format PDF siap cetak.

### 4.5 Modul Prediksi & Notifikasi Pensiun
* **FR-PEN-01 (Kalkulasi Batas Usia Pensiun - BUP)**:
  * Default BUP Pejabat Pelaksana / Administrasi = 58 tahun.
  * BUP Pejabat Fungsional Tertentu / Eselon II = 60 tahun.
* **FR-PEN-02 (Filter Pensiun ≤ 5 Tahun)**:
  * Halaman/filter khusus yang menampilkan daftar pegawai yang akan pensiun dalam jangka waktu 1–5 tahun mendatang untuk mempermudah perencanaan formasi dan suksesi kepegawaian di PPSDMAP.

### 4.6 Modul Manajemen Pengguna (User Management)
* **FR-USR-01**: Daftar pengguna sistem (Admin, Operator, Viewer).
* **FR-USR-02**: Tambah, ubah data, ganti password, dan nonaktifkan akun pengguna.

---

## 5. Arsitektur Data & Skema Database

Sistem akan menggunakan tabel database relasional yang dirancang bersih dan dinamis:

```mermaid
erDiagram
    USERS ||--o{ ACTIVITY_LOGS : "mencatat"
    ROLES ||--o{ USERS : "memiliki"
    UNIT_KERJA ||--o{ PEGAWAI : "menaungi"
    GOLONGAN ||--o{ PEGAWAI : "memiliki"
    PEGAWAI ||--o{ RIWAYAT_PENDIDIKAN : "memiliki"

    PEGAWAI {
        bigint id PK
        string nip UK
        string nik UK
        string nama
        string gelar_depan
        string gelar_belakang
        string id_bkn
        string no_karpeg
        enum jenis_kelamin "L, P"
        string agama
        string tempat_lahir
        date tanggal_lahir
        integer usia
        bigint golongan_id FK
        string golongan_nama
        date tmt_golongan
        string nama_jabatan
        date tmt_jabatan
        bigint unit_kerja_id FK
        string unit_kerja_nama
        string unit_kantor
        string eselon_1
        enum jenis_pegawai "PNS, PPPK, PPPK_PARUH_WAKTU"
        string status_kepegawaian "AKTIF, CUTI, DLL"
        string tingkat_pendidikan
        string institusi_pendidikan
        string jurusan
        text alamat
        string email
        string no_hp
        string foto_path
        integer batas_usia_pensiun "Default 58 / 60"
        date tanggal_pensiun
        timestamps created_at
    }

    UNIT_KERJA {
        bigint id PK
        string nama_unit
        string kode_unit
        timestamps created_at
    }

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string role "superadmin, admin, viewer"
        timestamps created_at
    }
```

---

## 6. Desain Antarmuka (UI/UX) & Sistem Desain

### 6.1 Token Warna Desain (Sesuai Mock-up Aset)
* **Background Utama**: `bg-slate-50` (`#f8fafc`) hingga `bg-slate-100` (`#f1f5f9`).
* **Sidebar Background**: `bg-[#0f172a]` (Slate 900) dengan border pemisah `border-slate-800`.
* **Sidebar Menu Item**:
  * Default: `text-slate-400 hover:text-white hover:bg-slate-800/60`
  * Active: `bg-[#0e578c] text-white shadow-sm font-medium`
* **Brand Logo**:
  * Icon SP Box: `bg-amber-500 text-white rounded-lg font-bold`
* **Card & Panel**: `bg-white border border-slate-200/80 shadow-xs rounded-xl`
* **Badges Status**:
  * PNS: `bg-sky-50 text-sky-700 border border-sky-200 text-xs font-semibold px-2.5 py-0.5 rounded-full`
  * PPPK: `bg-amber-50 text-amber-700 border border-amber-200 text-xs font-semibold px-2.5 py-0.5 rounded-full`
  * PPPK Paruh Waktu: `bg-purple-50 text-purple-700 border border-purple-200 text-xs font-semibold px-2.5 py-0.5 rounded-full`
* **Button Primary**: `bg-[#0c6396] hover:bg-[#094d75] text-white font-medium rounded-lg shadow-sm transition`

### 6.2 Tipografi
* **Font Family**: Modern clean sans-serif (`Inter` atau `Instrument Sans`, native Tailwind `font-sans`).
* **Ukuran & Hierarki**:
  * Judul Halaman: `text-2xl font-bold text-slate-800 tracking-tight`
  * Angka Metrik: `text-3xl font-extrabold text-slate-900`
  * Subjudul Metrik: `text-xs text-slate-500 font-normal`
  * Teks Tabel: `text-sm text-slate-700`

---

## 7. Rute & Arsitektur Endpoint Aplikasi

| Metode | URI | Nama Rute | Deskripsi |
| :--- | :--- | :--- | :--- |
| **GET** | `/login` | `login` | Halaman form login (sesuai `Login.png`) |
| **POST** | `/login` | `login.post` | Proses otentikasi login |
| **POST** | `/logout` | `logout` | Logout & akhiri session |
| **GET** | `/` atau `/dashboard` | `dashboard` | Dashboard analitik (sesuai `Dashboard.png`) |
| **GET** | `/pegawai` | `pegawai.index` | Daftar master pegawai (sesuai `Data Pegawai.png`) |
| **GET** | `/pegawai/create` | `pegawai.create` | Form tambah pegawai baru |
| **POST** | `/pegawai` | `pegawai.store` | Simpan data pegawai baru |
| **GET** | `/pegawai/{id}` | `pegawai.show` | Tampilkan detail profil pegawai |
| **GET** | `/pegawai/{id}/edit` | `pegawai.edit` | Form edit data pegawai |
| **PUT** | `/pegawai/{id}` | `pegawai.update` | Perbarui data pegawai |
| **DELETE**| `/pegawai/{id}` | `pegawai.destroy` | Hapus data pegawai |
| **POST** | `/pegawai/import` | `pegawai.import` | Upload & import file Excel DRH |
| **GET** | `/pegawai/export` | `pegawai.export` | Download data pegawai ke format Excel |
| **GET** | `/pegawai/export-pdf` | `pegawai.export.pdf`| Download rekap data pegawai format PDF |
| **GET** | `/pegawai/pensiun` | `pegawai.pensiun` | Daftar pegawai pensiun ≤ 5 tahun |
| **GET** | `/pengguna` | `users.index` | Manajemen akun pengguna sistem |

---

## 8. Rencana Implementasi Bertahap (Roadmap)

### Fase 1: Fondasi & Basis Data (Hari 1)
- [x] Analisis kebutuhan, aset visual, dan struktur dataset DRH Excel.
- [x] Pembuatan dokumen spesifikasi kebutuhan produk (PRD).
- [ ] Pembuatan skema migrasi database (`pegawai`, `unit_kerja`, modifikasi `users`).
- [ ] Pembuatan Seeder otomatis dari file `DRH_ALL_*.xlsx` ke dalam database SQLite/MySQL sehingga 146 data pegawai riil langsung terisi lengkap.
- [ ] Konfigurasi Model Eloquent & Relasi.

### Fase 2: Sistem Desain & Antarmuka Utama (Hari 2)
- [ ] Implementasi Master Layout Blade dengan Sidebar Navy, Navigasi Aktif, dan Header identik dengan `Dashboard.png`.
- [ ] Implementasi Halaman Login persis seperti `Login.png` dengan logo PPSDMAP.
- [ ] Implementasi Halaman Dashboard dengan 4 KPI Card, 4 Chart (Chart.js / Tailwind bars), dan Tabel Cepat.
- [ ] Implementasi Halaman Data Pegawai dengan toolbar Action (Import, Export, Tambah Pegawai), Filter, Pencarian, dan Data Table responsif.

### Fase 3: Fitur Interaktif, CRUD, & Fungsionalitas Lanjutan (Hari 3)
- [ ] Modal/Form Tambah dan Edit Pegawai lengkap dengan validasi.
- [ ] Fitur Upload & Import Excel langsung dari file DRH Kemenhub.
- [ ] Fitur Ekspor ke Excel (.xlsx) dan PDF.
- [ ] Halaman / Filter Khusus Peringatan Pensiun ≤ 5 Tahun.
- [ ] Halaman Manajemen Pengguna.

### Fase 4: Pengujian, Polish Tampilan, & Deployment (Hari 4)
- [ ] Pengujian fungsionalitas pencarian, filter, import-export data.
- [ ] Uji responsivitas di desktop & tablet.
- [ ] Optimalisasi performa database indexing (NIP, Nama, Unit Kerja, Jenis Pegawai).
- [ ] Dokumentasi penggunaan sistem.

---

## 9. Kriteria Keberhasilan (Acceptance Criteria)

1. **Akurasi Tampilan**: Tampilan Login, Dashboard, dan Data Pegawai memiliki tata letak, skema warna, dan nuansa visual yang identik dengan mock-up (`Login.png`, `Dashboard.png`, `Data Pegawai.png`).
2. **Kesesuaian Data**: Seluruh 146 data pegawai dari file DRH dapat di-import dengan benar tanpa ada baris yang hilang atau format kolom yang rusak.
3. **Statistik Akurat**: Dashboard menampilkan metrik akurat yang sinkron dengan data di database (total pegawai, rasio PNS/PPPK, sebaran golongan, pendidikan, gender, dan usia).
4. **Pencarian Cepat**: Pencarian nama/NIP/NIK serta filter unit kerja/golongan/status berjalan responsif tanpa reload halaman atau dengan loading minimal.
5. **Ekspor & Peringatan Pensiun**: Pegawai dengan masa pensiun ≤ 5 tahun dapat difilter dan diekspor dengan mudah oleh pimpinan dan admin kepegawaian.
