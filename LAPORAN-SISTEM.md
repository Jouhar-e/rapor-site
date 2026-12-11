# Laporan Sistem Informasi Akademik PKBM Nurul Jadid

**Tanggal laporan:** 11 Desember 2026
**Cakupan:** struktur aplikasi, database aktif, modul pengguna, alur utama, integrasi, dan operasional.

## 1. Ringkasan Eksekutif

`rapor-site` adalah aplikasi administrasi akademik dan pengelolaan rapor untuk PKBM Paket A/B/C. Aplikasi menggunakan Laravel 13 dan Filament 5 sebagai panel admin, dengan Livewire 4 untuk interaksi halaman. Modul mencakup data induk, rombongan belajar, nilai, presensi, catatan wali kelas, kegiatan ekstrakurikuler, kenaikan kelas, laporan, cetak PDF, impor/ekspor, audit, serta pencadangan.

Skema MySQL yang diperiksa pada database `rapor_site` berisi **38 tabel**. Desain memisahkan data induk dan transaksi akademik, menggunakan foreign key dan constraint unik untuk menjaga konsistensi penempatan siswa. Akses panel dibedakan menjadi role `admin` dan `tutor`, dengan permission granular.

## 2. Teknologi dan Arsitektur

| Area | Implementasi |
|---|---|
| Backend | PHP 8.5, Laravel 13.17 |
| Panel admin | Filament 5.6, Livewire 4.3 |
| Database aktif | MySQL |
| Pengujian | Pest 4, PHPUnit 12; SQLite in-memory untuk test |
| Frontend | Vite 8, Tailwind CSS 4 |
| Spreadsheet | PhpSpreadsheet 5 |
| PDF | Browsershot 5, Puppeteer/Chrome |
| Hak akses | Spatie Laravel Permission |

Struktur utama aplikasi:

- `app/Models/`: model dan relasi domain.
- `app/Filament/Resources/`: CRUD dan halaman pengelolaan data.
- `app/Filament/Pages/`: laporan, impor, cetak, wizard dan halaman sistem.
- `app/Filament/Widgets/`: kartu statistik, grafik, progres, aktivitas, dan aksi cepat.
- `app/Services/`: logika nilai, presensi, promosi, impor/ekspor, PDF, backup, audit, notifikasi, dan dashboard.
- `database/migrations/`: 50 migrasi untuk evolusi skema.
- `routes/web.php`: redirect dashboard serta endpoint template, kesalahan impor, dan PDF rapor.

### Inventaris modul aplikasi

Panel memiliki **20 Resource Filament**:

| Kelompok | Resource |
|---|---|
| Pengguna & tata kelola | Pengguna, Tutor, Log Audit, Riwayat Backup |
| Kalender & master data | Program, Fase, Tahun Ajaran, Semester, Kelas, Mata Pelajaran, Kelompok Mata Pelajaran, Ekstrakurikuler |
| Peserta & penempatan | Peserta Didik, Penempatan Kelas, Wali Kelas |
| Transaksi akademik | Nilai, Presensi, Nilai Ekstrakurikuler, Catatan Wali Kelas |
| Konfigurasi penilaian | Predikat Nilai |

Resource Penempatan Kelas dan Wali Kelas disembunyikan dari navigasi utama dan dikelola melalui alur halaman Kelas.

Halaman khusus mencakup Dashboard, Jelajahi Kelas, Kenaikan Kelas, Cetak Rapot, enam halaman laporan, tujuh halaman impor, Ekspor Nilai, Pulihkan Cadangan, Profil Sekolah, Pengaturan Penilaian, serta halaman autentikasi/profil pengguna.

Widget yang terdaftar mencakup Welcome, statistik admin, statistik tutor, progres nilai, progres presensi, status nilai, distribusi nilai, timeline akademik, grafik admin, aktivitas terbaru, aksi cepat, dan preview tabel impor.

Sepuluh service domain utama adalah `DashboardService`, `GradeService`, `AttendanceService`, `PromotionService`, `ImportService`, `ExcelService`, `ReportCardService`, `BackupService`, `AuditService`, dan `NotificationService`.

## 3. Database

### 3.1 Kelompok tabel

**Domain akademik dan data induk (22 tabel):**

`users`, `tutors`, `learners`, `programs`, `phases`, `classes`, `class_learners`, `academic_years`, `semesters`, `homeroom_teachers`, `subjects`, `subject_groups`, `extracurriculars`, `grades`, `attendances`, `learner_extracurriculars`, `homeroom_notes`, `grading_settings`, `grade_predicates`, `promotion_mappings`, `school_profiles`, dan `notifications`.

**Audit, impor, dan backup (3 tabel):**

`audit_logs`, `import_histories`, dan `backup_histories`.

**Role dan permission (5 tabel):**

`roles`, `permissions`, `role_has_permissions`, `model_has_roles`, dan `model_has_permissions`.

**Tabel infrastruktur Laravel (8 tabel):**

`migrations`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, dan `password_reset_tokens`.

### 3.2 Relasi inti dan aturan data

- **Tahun ajaran → semester:** setiap semester terhubung ke satu tahun ajaran.
- **Program → kelas dan peserta didik:** kelas dan peserta didik dikaitkan dengan program; kelas juga dapat memiliki fase.
- **Penempatan kelas:** `class_learners` menghubungkan peserta didik, kelas, dan tahun ajaran. Constraint unik `(academic_year_id, learner_id)` memastikan seorang peserta didik hanya memiliki satu penempatan kelas per tahun ajaran.
- **Wali kelas:** `homeroom_teachers` menghubungkan user tutor, kelas, dan tahun ajaran; kombinasi user/kelas/tahun dibuat unik.
- **Mata pelajaran:** dapat dikaitkan dengan program, kelas, dan kelompok mata pelajaran.
- **Transaksi akademik:** nilai, presensi, nilai ekstrakurikuler, dan catatan wali kelas menyimpan peserta didik serta tahun ajaran/semester sesuai domainnya.
- **Profil sekolah:** menyimpan identitas sekolah, alamat, logo, dan data penandatangan rapor.

Kelas tidak disimpan sebagai kolom langsung pada tabel `grades`, `attendances`, `learner_extracurriculars`, atau `homeroom_notes`. Konteks kelas transaksi siswa ditentukan dari penempatan `class_learners` pada tahun ajaran terkait; mata pelajaran juga memiliki relasi kelas.

### 3.3 Data penting dan integritas

- `grades` menyimpan komponen nilai tugas, PTS, PAS, praktik, nilai akhir, predikat, deskripsi, status, dan kompetensi.
- `grading_settings` mengatur bobot komponen, batas nilai, dan presisi pembulatan; `grade_predicates` memetakan rentang nilai ke predikat.
- `attendances` menyimpan jumlah sakit, izin, dan alfa serta memiliki constraint unik peserta didik/tahun/semester.
- NIS dapat kosong dan tetap memiliki constraint unik nullable. NISN diberi indeks, tetapi tidak dipaksa unik pada database; benturan identitas ditangani di proses impor.
- Foreign key umumnya mencegah penghapusan data induk yang masih direferensikan (`RESTRICT`); relasi opsional tertentu memakai `SET NULL` atau `CASCADE`.

### 3.4 Indeks performa

Indeks komposit yang tersedia mendukung filter akademik dan laporan, antara lain:

- `grades_year_sem_learner_idx`, `grades_year_sem_subject_idx`, dan `grades_year_sem_status_idx`.
- Indeks tahun/semester/peserta didik pada presensi, nilai ekstrakurikuler, dan catatan wali kelas.
- `class_learners_year_class_learner_idx` serta indeks unik penempatan per peserta didik/tahun.
- `homeroom_teachers_year_class_user_idx`.
- Indeks tambahan untuk pencarian peserta didik berdasarkan nama, NISN, status, dan relasi lainnya.

## 4. Fitur Website

### 4.1 Dashboard

Dashboard menampilkan konten sesuai role:

- **Admin:** ringkasan statistik, progres nilai dan presensi, sebaran nilai, status nilai, timeline akademik, grafik, aktivitas terbaru, dan aksi cepat.
- **Tutor:** ringkasan kelas/tugas akademik serta aksi cepat yang relevan.

### 4.2 Data induk dan pengelolaan kelas

Panel menyediakan pengelolaan program, fase, tahun ajaran, semester, tutor, peserta didik, kelas, mata pelajaran, kelompok mata pelajaran, dan kegiatan ekstrakurikuler. Halaman Kelas juga mengelola penempatan peserta didik, wali kelas, dan mata pelajaran per kelas. Halaman Jelajahi Kelas memberi ringkasan struktur kelas dan peserta didik.

### 4.3 Operasional akademik

- **Nilai:** input nilai manual maupun massal, kalkulasi nilai akhir berbobot, predikat, status draft/published/locked, dan ekspor rekap.
- **Presensi:** pencatatan jumlah sakit, izin, dan alfa per peserta didik, tahun ajaran, dan semester.
- **Nilai ekstrakurikuler:** predikat dan deskripsi kegiatan untuk peserta didik.
- **Catatan wali kelas:** catatan perkembangan peserta didik per semester.
- **Kenaikan kelas:** wizard untuk pemetaan kelas sumber/tujuan, pratinjau kandidat, eksekusi promosi, dan riwayat laporan promosi.
- **Profil sekolah dan pengaturan penilaian:** mengatur data yang dicetak pada rapor serta bobot dan predikat nilai.

### 4.4 Cetak rapor dan laporan

Halaman Cetak Rapot menyediakan filter tahun ajaran, semester, kelas, tanggal cetak, dan bagian dokumen. Rapor dapat dipratinjau inline di browser atau diunduh sebagai PDF; cetak massal menghasilkan arsip ZIP. Bagian PDF yang tersedia meliputi sampul, identitas, biodata, dan nilai.

Terdapat laporan untuk tutor, peserta didik, nilai, presensi, ekstrakurikuler, dan promosi. Laporan mendukung filter dan ekspor spreadsheet sesuai halaman masing-masing.

### 4.5 Impor dan ekspor

- Impor tersedia untuk tutor, peserta didik, mata pelajaran, nilai, presensi, ekstrakurikuler, dan catatan wali kelas.
- Format impor adalah XLSX; hasil validasi mencakup ringkasan baris berhasil, diperbarui, dilewati, dan kesalahan.
- Riwayat impor disimpan di `import_histories`; kesalahan dapat diunduh sebagai XLSX dengan pemeriksaan permission.
- Impor peserta didik mendukung mode lewati atau perbarui. Identifikasi menggunakan prioritas NISN, NIS, lalu nama dan tanggal lahir; nama ibu membantu memecah kecocokan ganda.
- Template XLSX tersedia untuk beberapa jenis impor, dapat dibatasi pada kelas tertentu.

### 4.6 Sistem dan administrasi

- Manajemen akun, role, dan permission.
- Audit perubahan model dan aksi penting seperti login, impor/ekspor, publikasi nilai, promosi, dan backup.
- Pencadangan database dan upload, riwayat status backup, serta pemulihan database.
- Notifikasi untuk aktivitas seperti publikasi nilai.

## 5. Role, Permission, dan Endpoint

### Role

- **Admin:** memperoleh seluruh permission yang terdaftar, termasuk pengelolaan master data, laporan, impor, backup, audit, dan promosi.
- **Tutor:** hak terbatas untuk dashboard, input/edit nilai, presensi, ekstrakurikuler, catatan wali kelas, impor terkait tugasnya, ekspor nilai, melihat status promosi, dan laporan peserta didik. Hak penghapusan serta pengelolaan master data tidak diberikan melalui role tutor standar.

Pemeriksaan akses juga dilakukan per kelas untuk tindakan tertentu. Endpoint PDF mengharuskan permission laporan, validasi tahun ajaran/semester/sections/tanggal cetak, kecocokan penempatan siswa pada tahun tersebut, dan—untuk non-admin—hubungan wali kelas terhadap kelas siswa.

### Endpoint web khusus

- `/` mengarah ke `/admin`.
- Template XLSX: `/grade/template/{class?}`, `/attendance/template/{class?}`, `/homeroom-note/template/{class?}`, dan `/extracurricular/template/{class?}`.
- Kesalahan impor: `/import/{importHistory}/errors`.
- PDF rapor: `/rapor/pdf/{classLearner}` dengan mode preview melalui parameter `preview`.

## 6. Operasional dan Keandalan

- PDF dibuat menggunakan Browsershot dan Chrome/Puppeteer. Layanan membatasi rendering hingga empat proses bersamaan dan menunggu slot secara terbatas; path Chrome bergantung pada lingkungan server.
- Restore backup membuat snapshot pengaman terlebih dahulu, menolak file SQL kosong/tidak valid, dan mendukung jalur kompatibilitas SQLite maupun MySQL.
- Data referensi yang jarang berubah menggunakan `ReferenceDataCache`; cache menyimpan nilai array agar aman saat diserialisasi.
- `composer run dev` menjalankan web server, queue listener, dan Vite. Build frontend menggunakan `npm run build`.
- Test menggunakan SQLite in-memory, bukan MySQL. Perbedaan fungsi SQL dan DDL antar-driver perlu diperhatikan pada perubahan query/migrasi.

## 7. Pengujian dan Kualitas

Suite Pest mencakup alur impor, filter kelas, penempatan siswa, promosi, dashboard, laporan/cetak rapor, backup, keamanan residual, dan performa. Verifikasi penuh terakhir yang tercatat pada sesi pengerjaan sebelumnya adalah **102 test lulus dengan 512 assertion**.

## 8. Catatan dan Rekomendasi Operasional

1. Pastikan tahun ajaran aktif, semester aktif, penempatan kelas, dan wali kelas benar sebelum input transaksi atau mencetak rapor.
2. Pada deployment, siapkan MySQL, direktori penyimpanan yang dapat ditulis, Node.js, dan Chrome yang didukung Browsershot. Pastikan cache store mendukung lock yang konsisten bila aplikasi berjalan di beberapa worker/server.
3. Walaupun suite SQLite memberi umpan balik cepat, jalankan pemeriksaan migrasi dan smoke test pada MySQL sebelum rilis yang mengubah SQL atau indeks.
4. Simpan backup di lokasi terpisah dari database utama dan batasi akses pemulihan karena restore mengganti data aplikasi.
5. `README.md` saat ini masih berupa template Laravel; laporan ini menjadi ringkasan awal dokumentasi khusus sistem, tetapi belum menggantikan panduan instalasi dan SOP operator.
