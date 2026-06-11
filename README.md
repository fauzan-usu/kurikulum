# 🎓 OBE Kurikulum IK-S1

<div align="center">

![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-10.4+-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![XAMPP](https://img.shields.io/badge/XAMPP-8.2-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

**Sistem Manajemen Kurikulum Berbasis Outcome-Based Education (OBE)**  
untuk Program Studi Ilmu Komputer S1

[Demo](#-demo) · [Fitur](#-fitur-utama) · [Instalasi](#-instalasi) · [Dokumentasi](#-dokumentasi) · [Screenshot](#-screenshot)

</div>

---

## 📋 Deskripsi

**OBE Kurikulum IK-S1** adalah aplikasi web full-stack yang dibangun dengan PHP native dan MySQL (XAMPP) untuk mendukung pengelolaan dan dokumentasi kurikulum Program Studi Ilmu Komputer S1 menggunakan pendekatan **Outcome-Based Education (OBE)** sesuai kerangka **KKNI** dan **SN-Dikti**.

Sistem ini memungkinkan dosen menyusun kurikulum secara sistematis — mulai dari penetapan CLO, pemetaan CLO-PLO, penyusunan RPS, hingga komponen penilaian — dalam satu platform terintegrasi yang dapat dipantau dan disetujui administrator.

> **Dikembangkan untuk:** FASILKOMTI — Universitas Sumatera Utara

---

## ✨ Fitur Utama

### 👑 Role Administrator
| Fitur | Deskripsi |
|-------|-----------|
| **Manajemen User** | CRUD akun dosen: tambah, edit, aktifkan/nonaktifkan, hapus |
| **Manajemen Mata Kuliah** | Kelola 24 MK lintas 8 semester dengan filter dan pencarian |
| **Pengelolaan PLO/CPL** | Tambah dan edit Program Learning Outcomes per kategori KKNI |
| **Penugasan Pengampu** | Tugaskan dosen ke mata kuliah per tahun akademik |
| **Review Kurikulum** | Setujui atau kembalikan kurikulum dengan catatan revisi |
| **Matriks PLO-CLO Global** | Visualisasi pemetaan agregat seluruh kurikulum yang disetujui |
| **Laporan & Statistik** | Cakupan kurikulum per semester, produktivitas dosen, Chart.js |

### 🧑‍🏫 Role Dosen
| Fitur | Deskripsi |
|-------|-----------|
| **Buat Kurikulum OBE** | Wizard 6 langkah: Info Dasar → CLO → PLO → RPS → Penilaian → Submit |
| **Course Learning Outcomes** | Buat CLO dengan Taksonomi Bloom C1–C6 dan validasi bobot otomatis |
| **Pemetaan CLO-PLO** | Matriks interaktif dengan level kontribusi (1/2/3) dan kode warna |
| **RPS 16 Pertemuan** | Tabel inline langsung di halaman, UTS/UAS otomatis terisi |
| **Komponen Penilaian** | Template default + kustomisasi bebas, validasi total bobot 100% |
| **Status Kurikulum** | Pantau status Draft/Diajukan/Disetujui/Revisi dengan kartu visual |
| **Notifikasi Real-time** | AJAX-based notification untuk persetujuan dan catatan revisi |

---

## 🖼 Screenshot

<table>
  <tr>
    <td align="center"><b>Halaman Login</b></td>
    <td align="center"><b>Dashboard Admin</b></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/login.png" alt="Login" width="380"/></td>
    <td><img src="docs/screenshots/dashboard_admin.png" alt="Dashboard Admin" width="380"/></td>
  </tr>
  <tr>
    <td align="center"><b>Dashboard Dosen</b></td>
    <td align="center"><b>Form Pembuatan CLO</b></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/dashboard_dosen.png" alt="Dashboard Dosen" width="380"/></td>
    <td><img src="docs/screenshots/form_clo.png" alt="Form CLO" width="380"/></td>
  </tr>
  <tr>
    <td align="center"><b>Matriks CLO-PLO</b></td>
    <td align="center"><b>Kartu Kurikulum Dosen</b></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/matriks_plo.png" alt="Matriks PLO" width="380"/></td>
    <td><img src="docs/screenshots/kartu_kurikulum.png" alt="Kartu Kurikulum" width="380"/></td>
  </tr>
</table>

> 💡 Letakkan screenshot aplikasi di folder `docs/screenshots/` untuk menampilkan preview di atas.

---

## 🛠 Tech Stack

| Layer | Teknologi |
|-------|-----------|
| **Backend** | PHP 8.2+ (native, tanpa framework) |
| **Database** | MySQL / MariaDB via PDO + MySQLi |
| **Frontend** | Bootstrap 5.3, Bootstrap Icons 1.11 |
| **Charts** | Chart.js 4.4 (dashboard statistik) |
| **Server** | Apache (XAMPP 8.2+) |
| **Fonts** | Google Fonts — Inter |
| **AJAX** | Vanilla Fetch API (notifikasi real-time) |

---

## 📦 Instalasi

### Prasyarat

- **XAMPP** versi 8.2 atau lebih baru ([unduh di sini](https://www.apachefriends.org/))
- PHP 8.2+ dengan ekstensi: `mysqli`, `pdo`, `pdo_mysql`, `mbstring`
- Browser modern (Chrome 100+, Firefox 100+, atau Edge 100+)

### Langkah-langkah

**1. Clone repository**
```bash
git clone https://github.com/username/obe-kurikulum.git
cd obe-kurikulum
```

**2. Salin ke folder XAMPP**
```bash
# Windows
xcopy /E /I . C:\xampp\htdocs\obe_kurikulum

# Linux / macOS
cp -r . /opt/lampp/htdocs/obe_kurikulum
```

**3. Buat dan import database**

Buka browser → `http://localhost/phpmyadmin`

```sql
-- Buat database baru dengan nama:
obe_kurikulum

-- Kemudian import file:
database.sql
```

Atau via command line:
```bash
mysql -u root -p -e "CREATE DATABASE obe_kurikulum CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p obe_kurikulum < database.sql
```

**4. Konfigurasi koneksi** *(opsional jika password MySQL berbeda)*

Edit file `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // Ganti jika ada password MySQL
define('DB_NAME', 'obe_kurikulum');
define('APP_URL', 'http://localhost/obe_kurikulum');
```

**5. Jalankan XAMPP dan akses sistem**

Pastikan Apache dan MySQL sudah **Start** di XAMPP Control Panel, kemudian buka:
```
http://localhost/obe_kurikulum
```

---

## 🔐 Akun Default

| Username | Password | Role | Keterangan |
|----------|----------|------|------------|
| `admin` | `password` | Administrator | Akses penuh sistem |
| `fauzan` | `password` | Dosen | Dr. Fauzan Nur Ahmadi |
| `syahril` | `password` | Dosen | Dr. Syahril Efendi |
| `iqbal` | `password` | Dosen | M. Iqbal, M.Kom. |

> ⚠️ **Penting:** Segera ganti password semua akun setelah instalasi di lingkungan produksi melalui menu **Profil → Ganti Password**.

---

## 🗄 Struktur Database

Sistem menggunakan **10 tabel** yang saling berelasi:

```
obe_kurikulum/
├── users                 — Akun admin dan dosen
├── plo                   — Program Learning Outcomes (CPL)
├── mata_kuliah           — Master data mata kuliah
├── dosen_mk              — Relasi dosen-MK (pengampu)
├── kurikulum             — Dokumen kurikulum per MK
├── clo                   — Course Learning Outcomes per kurikulum
├── pemetaan_clo_plo      — Matriks hubungan CLO ↔ PLO
├── rps                   — Rencana Pembelajaran Semester (16 pertemuan)
├── komponen_penilaian    — Komponen dan bobot penilaian
└── notifikasi            — Sistem notifikasi antar role
```

**Entity Relationship Diagram:**
```
users ──< dosen_mk >── mata_kuliah ──< kurikulum >── clo ──< pemetaan_clo_plo >── plo
                                            │
                                            ├──< rps
                                            └──< komponen_penilaian
```

---

## 📁 Struktur Direktori

```
obe_kurikulum/
├── 📄 index.php                    # Entry point, auto-redirect
├── 📄 login.php                    # Halaman login
├── 📄 logout.php                   # Handler logout
├── 📄 database.sql                 # Skema dan data awal database
├── 📄 .htaccess                    # Konfigurasi Apache & keamanan
│
├── 📁 config/
│   └── database.php                # Koneksi DB, session, helper functions
│
├── 📁 includes/
│   ├── header.php                  # Navbar + sidebar (shared semua halaman)
│   └── footer.php                  # JS bundle + footer
│
├── 📁 assets/
│   ├── css/style.css               # Custom CSS (desain sistem)
│   └── js/app.js                   # JavaScript utama
│
├── 📁 ajax/
│   └── notif.php                   # AJAX endpoint notifikasi real-time
│
├── 📁 admin/
│   ├── index.php                   # Dashboard Administrator
│   └── pages/
│       ├── users.php               # CRUD user/dosen
│       ├── mata_kuliah.php         # CRUD mata kuliah
│       ├── plo.php                 # CRUD PLO / CPL program
│       ├── pengampu.php            # Penugasan pengampu MK
│       ├── kurikulum.php           # Daftar & review semua kurikulum
│       ├── kurikulum_detail.php    # Detail lengkap kurikulum + matriks
│       ├── pemetaan.php            # Matriks PLO-CLO global
│       ├── laporan.php             # Laporan & statistik + Chart.js
│       └── profil.php              # Profil & ganti password
│
└── 📁 user/
    ├── index.php                   # Dashboard Dosen
    └── pages/
        ├── buat_kurikulum.php      # Step 1 — wizard buat kurikulum baru
        ├── edit_kurikulum.php      # Step 2–6 — edit multi-step kurikulum
        ├── kurikulum.php           # Daftar kurikulum (tampilan kartu)
        ├── mk_saya.php             # Mata kuliah yang diampu
        ├── semua_mk.php            # Katalog semua mata kuliah
        ├── plo.php                 # Referensi PLO + panduan Bloom
        └── profil.php              # Profil & ganti password
```

---

## 🔄 Alur Kerja OBE

```
Administrator                           Dosen
     │                                    │
     ├─ Tambah MK & PLO                  │
     ├─ Daftarkan Dosen                  │
     ├─ Tugaskan Pengampu ──────────────►│
     │                                    ├─ Buat Kurikulum [Draft]
     │                                    ├─ Isi CLO (Taksonomi Bloom)
     │                                    ├─ Petakan CLO ↔ PLO
     │                                    ├─ Susun RPS (16 pertemuan)
     │                                    ├─ Atur Komponen Penilaian
     │                                    └─ Ajukan [Diajukan] ─────►│
     │◄──────────────────────────────────────── Notifikasi           │
     ├─ Review Detail Kurikulum                                       │
     ├─ Setujui [Disetujui] ────────────────────────────────────────►│
     │    atau                                                         │
     └─ Minta Revisi [Revisi] + Catatan ────────────────────────────►│
                                             ◄─ Dosen perbaiki & ajukan ulang
```

---

## 📊 Data Awal (Seed)

Setelah import `database.sql`, sistem sudah berisi:

- ✅ **24 Mata Kuliah** Ilmu Komputer S1 (semester 1–8, lengkap Wajib & Pilihan)
- ✅ **10 PLO** berbasis KKNI/SN-Dikti (4 kategori: Sikap, Pengetahuan, Keterampilan Umum & Khusus)
- ✅ **4 Akun** siap pakai (1 Admin, 3 Dosen)
- ✅ **1 Kurikulum lengkap** untuk MK Kecerdasan Buatan sebagai contoh (status: Disetujui), berisi:
  - 5 CLO dengan Taksonomi Bloom C2–C5
  - Pemetaan CLO-PLO lengkap
  - RPS 16 pertemuan
  - 5 komponen penilaian

---

## 📖 Dokumentasi

Panduan pengguna tersedia dalam format Word (.docx):

| Dokumen | Isi | Ukuran |
|---------|-----|--------|
| [Panduan_OBE_Kurikulum.docx](docs/Panduan_OBE_Kurikulum.docx) | Panduan lengkap (Admin + Dosen) | ~1 MB |
| [Panduan_Administrator.docx](docs/Panduan_Administrator.docx) | Khusus role Administrator | ~338 KB |
| [Panduan_Dosen.docx](docs/Panduan_Dosen.docx) | Khusus role Dosen | ~669 KB |

Setiap dokumen dilengkapi **12 ilustrasi** antarmuka sistem dan tabel langkah-langkah operasional.

---

## 🔒 Fitur Keamanan

- **Password hashing** menggunakan `password_hash()` dengan algoritma bcrypt
- **Prepared statements** (MySQLi + PDO) — aman dari SQL Injection
- **Session management** dengan nama session kustom `OBE_SESSION`
- **Input sanitasi** dengan `htmlspecialchars()` + `real_escape_string()`
- **Role-based access control** — redirect otomatis jika akses tidak sesuai role
- **`.htaccess`** — menonaktifkan directory listing dan memblokir akses file sensitif

---

## 🎨 Kustomisasi Tampilan

Warna dan variabel desain dapat diubah di `assets/css/style.css`:

```css
:root {
    --primary:        #1e3a5f;   /* Warna utama (navy) */
    --primary-light:  #2d5282;
    --accent:         #f6a623;   /* Warna aksen (gold) */
    --sidebar-width:  255px;
    --navbar-height:  60px;
    /* ... */
}
```

---

## 🐛 Troubleshooting

**❌ Halaman blank atau error koneksi database**
```
Solusi: Pastikan XAMPP berjalan, database sudah diimport, 
dan APP_URL di config/database.php sesuai.
```

**❌ Login gagal meski password benar**
```
Solusi: Cek apakah database sudah diimport dengan benar.
Password default di-hash dengan bcrypt, bukan plaintext.
```

**❌ Gambar atau CSS tidak tampil**
```
Solusi: Pastikan APP_URL di config/database.php sesuai 
dengan nama folder (case-sensitive di Linux).
```

**❌ Session tidak bertahan (logout sendiri)**
```
Solusi: Pastikan PHP session.save_path dapat ditulisi,
atau tambahkan session_save_path('/tmp') di config/database.php.
```

---

## 🤝 Kontribusi

Kontribusi sangat disambut baik! Silakan:

1. **Fork** repository ini
2. Buat **branch** fitur: `git checkout -b fitur/nama-fitur`
3. **Commit** perubahan: `git commit -m 'Tambah fitur: ...'`
4. **Push** ke branch: `git push origin fitur/nama-fitur`
5. Buka **Pull Request**

### Konvensi Commit

```
feat:     Fitur baru
fix:      Perbaikan bug
docs:     Perubahan dokumentasi
style:    Perubahan format/style (bukan logika)
refactor: Refaktorisasi kode
```

---

## 📋 Roadmap

- [ ] Export kurikulum ke PDF
- [ ] Import mata kuliah dari Excel (.xlsx)
- [ ] API REST untuk integrasi sistem akademik
- [ ] Notifikasi email via PHPMailer
- [ ] Dark mode
- [ ] Log aktivitas pengguna
- [ ] Backup database otomatis dari UI

---

## 📄 Lisensi

Proyek ini dilisensikan di bawah [MIT License](LICENSE).

```
MIT License

Copyright (c) 2025 FASILKOMTI — Universitas Sumatera Utara

Permission is hereby granted, free of charge, to any person obtaining a copy
of this software and associated documentation files (the "Software"), to deal
in the Software without restriction, including without limitation the rights
to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
copies of the Software, and to permit persons to whom the Software is
furnished to do so, subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.
```

---

## 👤 Pengembang

**Dr. Fauzan Nur Ahmadi, S.Kom., M.Cs.**  
Dosen & Peneliti — Program Studi Ilmu Komputer  
FASILKOMTI, Universitas Sumatera Utara

[![Email](https://img.shields.io/badge/Email-fauzan.nurahmadi@usu.ac.id-D14836?style=flat-square&logo=gmail&logoColor=white)](mailto:fauzan.nurahmadi@usu.ac.id)
[![NIDN](https://img.shields.io/badge/NIDN-0012078901-1E3A5F?style=flat-square)](https://pddikti.kemdikbud.go.id)

---

## 🏛 Institusi

<div align="center">

**Program Studi Ilmu Komputer**  
**Fakultas Ilmu Komputer dan Teknologi Informasi (FASILKOMTI)**  
**Universitas Sumatera Utara**  
Medan, Sumatera Utara, Indonesia

---

*Dibangun dengan ❤️ untuk kemajuan pendidikan berbasis capaian di Indonesia*

</div>
