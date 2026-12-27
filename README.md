# Dashboard Evaluasi Akademik Siswa
SD Negeri Bulakrejo 01 - PHP native + MySQL (PDO) + Chart.js (sudah disertakan, tanpa internet).

## Cara pasang di Laragon
1. **Salin folder** `dashboard-akademik` ke `C:\laragon\www\`
2. **Start All** di Laragon (Apache + MySQL).
3. **Import database**: klik kanan Laragon > *MySQL* > *Database* (HeidiSQL), lalu *File > Run SQL file...* dan pilih
   `database/dashboard_akademik.sql`. Database `dashboard_akademik` akan dibuat otomatis.
   (Atau lewat phpMyAdmin: tab *Import*.)
4. Buka **http://localhost/dashboard-akademik/**
   (atau **http://dashboard-akademik.test** jika *Auto Virtual Hosts* aktif).

Jika user/password MySQL Anda berbeda dari default Laragon (root, tanpa password), ubah di `config/database.php`.

## Akun contoh
| Peran | Username | Password |
|---|---|---|
| Kepala Sekolah | `kepsek` | `kepsek123` |
| Wali Kelas 1-5 | `wali1` ... `wali5` | `wali123` |

Segera ganti password setelah dipakai sungguhan (menu *Akun Wali Kelas*; password Kepala Sekolah lewat database).

## Fitur per peran
- **Wali Kelas**: dashboard kelas, kelola siswa kelasnya, input nilai, lihat mata pelajaran dan periode, evaluasi akademik.
- **Kepala Sekolah**: dashboard sekolah, lihat siswa dan nilai semua kelas, kelola kelas, mata pelajaran, periode, akun wali kelas, penugasan kelas, evaluasi akademik.

## Struktur
```
config/database.php     koneksi database
includes/               fungsi, analitik chart, layout
assets/                 css, js (Chart.js)
database/*.sql          struktur tabel + data contoh (40 siswa, 6 mapel, 4 periode)
*.php                   halaman (login, dashboard, siswa, kelas, mapel, periode, nilai, evaluasi, akun, penugasan)
```
Tabel: `users, kelas, siswa, mata_pelajaran, periode_penilaian, nilai` (sesuai ERD pada laporan TA).

## Catatan
- Data pada file SQL hanyalah **data contoh**; hapus atau ganti dengan data sekolah sebenarnya.
- Kategori nilai pada chart: Tinggi >= 85, Sedang 70-84, Rendah < 70 (ubah di `includes/analytics.php` fungsi `kategori`).
- Perlu PHP 7.4+ dengan ekstensi `pdo_mysql` (sudah aktif di Laragon).
