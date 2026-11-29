# Laporan Ringkasan Fitur Sistem Informasi Akademik PKBM (Rapor Site)

**Nama proyek:** PKBM Academic Information System (`rapor-site`)
**Lokasi:** `C:\laragon\www\rapor-site`
**Tanggal laporan:** 29 November 2026
**Sumber data:** kode aktual aplikasi, empat dokumen PRD (`PKBM_Master_PRD_Final.md`, `PKBM_Master_PRD_Update_Rapor_v1.md`, `PKBM_Master_PRD_Update_Rapor_Dashboard_v1.md`, `PKBM_Master_PRD_Update_Rapor_PDF_v1.md`), `AGENTS.md`, dan riwayat Git (`git log`).
**Status branch:** `main`; commit dark mode (`3d679ad`) dan empat commit perbaikan (Fase 1–4) dikirim ke `origin/main` pada akhir Fase 4.

---

## 1. Ringkasan Eksekutif

`rapor-site` adalah sistem informasi akademik berbasis web untuk program **Paket A, Paket B, dan Paket C** di lingkungan PKBM. Sistem dikelola melalui panel admin Filament di `/admin` dan melayani dua peran utama: **Admin** (akses penuh) serta **Tutor/Wali Kelas** (akses terbatas pada kelas yang diampu).

Fitur inti sistem mencakup: pengelolaan master data akademik, penempatan warga belajar, penilaian dengan alur *draft → published → locked*, presensi, ekstrakurikuler, catatan wali kelas, impor/ekspor Excel (XLSX), enam halaman laporan, kenaikan kelas melalui wizard, cetak rapor PDF (satuan dan massal), dashboard analitik per peran, audit log, serta backup/restore database.

### Angka kunci hasil inventarisasi kode aktual

| Area | Jumlah |
|---|---:|
| Filament Resource | 20 |
| Halaman Filament standalone | 21 + 2 halaman Auth = 23 |
| Widget | 12 |
| Service (+ 1 DTO) | 10 + 1 |
| Model Eloquent (+ 1 trait) | 25 + 1 |
| Migration | 46 |
| Factory | 23 |
| Seeder | 5 |
| Policy terdaftar | 19 |
| View Blade | 45 |
| Route web (`routes/web.php`) | 5 (1 redirect + 4 template XLSX) |
| Test case | 8 (Pest 4, SQLite `:memory:`) |

> `AGENTS.md` sudah diselaraskan: **20 Resource** dan **23 Page**. Tidak ada `PromotionMappingResource`; entitas promosi dikelola lewat `PromotionWizard` dan `ReportPromotions`.

---

## 2. Tujuan dan Ruang Lingkup

Berdasarkan PRD, sistem dibangun untuk:

- Mengelola data akademik PKBM (program, tahun ajaran, semester, tutor, warga belajar, kelas, fase, mata pelajaran, kelompok mata pelajaran, ekstrakurikuler).
- Mengelola administrasi pembelajaran (wali kelas, penempatan kelas, presensi, catatan wali kelas, kenaikan kelas).
- Mengelola penilaian (tugas, PTS, PAS, praktik), bobot penilaian, predikat, dan deskripsi capaian kompetensi pada rapor.
- Menghasilkan laporan dan rapor dalam format PDF sesuai contoh rapor PKBM.
- Menyediakan audit trail, notifikasi, backup, dan restore untuk kebutuhan administrasi sistem.

Modul rapor awalnya ditunda dalam PRD final, lalu diimplementasikan pada 16 Juli 2026 melalui `CetakRapot` + Browsershot. Beberapa item PRD tidak dipertahankan: tabel `competency_templates` dihapus (18 Juli 2026) dan `learner_reports` tidak dibuat. Nomor rapor kini diambil langsung dari kolom `learners.report_number` (diisi manual atau lewat import), bukan dihitung dari urutan rombel saat cetak.

---

## 3. Kronologi Pengembangan — Dari Fitur Awal hingga Terakhir

| Tanggal | Commit / fase | Penjelasan |
|---|---|---|
| 30 Jun 2026 | `0c21685`, `35bd3fa` — *first commit* | Fondasi aplikasi: Laravel + Filament, migrations, models, factories, seeders, policies, 20 Resource, 7 halaman import, 6 halaman laporan, dashboard beserta widget awal, 10 service, template Blade, dan halaman autentikasi/profile. Sudah termasuk wizard kenaikan kelas, pengaturan penilaian, profil sekolah, ekspor nilai, serta modul audit/backup/notifikasi. |
| 16 Jul 2026 | `83fb2cf` | **Modul cetak rapor** ditambahkan: `CetakRapot`, `ReportCardService` (Browsershot), dan 5 template Blade (`master`, `cover`, `identitas`, `biodata`, `nilai`). Filter seluruh halaman laporan dan import diperbaiki. |
| 18 Jul 2026 | `c26f3ec`, `fb1f5f1`, `ed739f3`, `6493208`, `65ad784`, `fbff63e`, `100e469`, `4de8b25`, `e75e435` | Import mata pelajaran ditambahkan; `CompetencyTemplate` beserta service/policy/factory dihapus; 17 file mati dibersihkan; tema biru, logo kustom, dan halaman login dengan pesan error detail diperkenalkan; mapping kenaikan kelas dipindah ke wizard; perbaikan filter semester, import peserta didik, dan preview import. |
| 18–19 Jul 2026 | `e235a4a`, `a61eba7`, `6fd26b3`, `c397e9e`, `cf9eba8` | Eksperimen `SubjectImporter` native Filament 5 dicoba lalu **di-revert**; pendekatan akhir tetap memakai halaman `ImportSubject` + `ImportService` + `IOFactory`. |
| 19 Jul 2026 | `c5ddaa0`, `4b6dabe`, `f815689`, `459ea0a`, `84b27cb`, `6f10752`, `81f9cf7`, `1a52de2`, `2794b41` | Rangkaian penyempurnaan v1: perbaikan filter `semester_id` & duplikasi data peserta didik; **Fase 1** rombakan UI/UX (breadcrumb, filter, warna tombol); **Fase 2.1** dashboard nilai terpadu (input + pivot); **Fase 2.2** Class Explorer tree view; **Fase 2.3** wizard pembuatan kelas multi-langkah; **Fase 3** timeline akademik, status nilai per kelas, empty-state guidance; halaman `LearnerProfile`; perbaikan filter mata pelajaran pada rekap nilai. |
| 20 Jul 2026 | `d6479ab`, `7e6b87d`, `b7119a6`, `f8de15c`, `f6cd8e1`, `1c13a1a` | `ManageClassLearners` diperluas (pencarian, filter, aksi massal, kapasitas, kunci peserta dengan nilai, daftar tersedia ter-halaman); perbaikan tanda tangan upload Livewire di balik proxy nginx; widget preview import dipulihkan (memperbaiki 500 pada 7 halaman import); kolom `program_id` ditambahkan ke import peserta didik dengan fallback program aktif pertama; kapasitas default kelas diubah 40 → 50. |
| 24 Jul 2026 | `a78e9f0`, `57e4489`, `9c6920a`, `943eeb3`, `b5238b4`, `ea5df91`, `2d884df`, `232caa5` | Halaman **Restore Backup** ditambahkan; alur backup/restore dan filter laporan diperbaiki; wizard kelas disederhanakan; edit mata pelajaran lewat modal; collapsible Alpine di Class Explorer; namespace `Section`/`Grid` diperbaiki; alias query fallback presensi; `PromotionWizard` dan `ExploreClasses` disembunyikan dari tutor; ikon Blade `x-filament::icon` menggantikan `x-heroicon-o-*`. |
| 25 Jul 2026 | `45b8bba` | Kartu statistik admin memakai data tren dinamis (hitung record baru bulan berjalan). |
| 9 Agu 2026 | `3d679ad` | **Dukungan dark mode penuh** + migrasi inline style pada 9 widget dashboard. |
| 29 Nov 2026 | `f679e3c`, `9530e95`, `e7d25d7`, `5e3367a`, Fase 4 | Laporan fitur dibuat; **Fase 1** mengunci satu penempatan kelas per tahun ajaran dan menghapus `semester_id` dari `class_learners`; **Fase 2** menyatukan wali kelas/siswa/mapel di menu Kelas; **Fase 3** mengamankan cetak rapor, restore backup, audit, dan permission; **Fase 4** menyinkronkan dokumentasi, menambah feature test, dan push ke `origin/main`. |
| 29 Nov 2026 | Perubahan lanjutan | Import Peserta Didik mendapat mode **`skip` sebagai default** (opsi `update` untuk menimpa); nomor rapor diambil dari `learners.report_number`, bukan urutan rombel. Identitas siswa dipetakan dengan prioritas **NISN → NIS → nama + tanggal lahir + nama ibu**, NIS boleh kosong, error import dapat diunduh XLSX. |

---

## 4. Arsitektur dan Konfigurasi Panel

**Provider:** `app/Providers/Filament/AdminPanelProvider.php`

| Aspek | Konfigurasi |
|---|---|
| Panel | ID `admin`, path `/admin`, panel default |
| Login / Profil | `App\Filament\Pages\Auth\Login`, `App\Filament\Pages\Auth\EditProfile` |
| Logo | `resources/views/filament/logo.blade.php`, tinggi `2.5rem` |
| Sidebar | Collapsible penuh di desktop, lebar `16rem` |
| Warna | `Blue` (primary), `Emerald` (success), `Sky` (info), `Amber` (warning), `Rose` (danger) |
| Font | Instrument Sans (Bunny Fonts, weight 400/500/600) |
| Grid dashboard | `sm: 1`, `md: 2`, `xl: 12` kolom |
| Discover | Resource dan Page di-discover otomatis; widget **tidak** di-discover — komposisi ditentukan eksplisit oleh `Dashboard::getWidgets()` |
| Middleware | Middleware standar Filament + `Authenticate`; `AuditLogMiddleware` sudah dihapus (audit CRUD via observer) |
| Production | `URL::forceScheme('https')` |

**Stack utama:** PHP 8.3+ (lingkungan pengembangan 8.5), Laravel 13, Filament 5, Livewire 4, Tailwind CSS 4, Vite 8, Pest 4, Pint 1, Spatie Laravel Permission 8, PhpSpreadsheet 5.8, Spatie Browsershot + Puppeteer/Chromium untuk PDF, MySQL (dev) dan SQLite `:memory:` (test).

**Bootstrap & routing:**

- `/` → redirect ke `/admin`.
- 4 route template XLSX dengan middleware `web`, `auth`: `grade.template`, `attendance.template`, `homeroom-note.template`, `extracurricular.template`.
- Template tutor, mapel, dan peserta didik diunduh melalui action Filament, bukan route terpisah.
- `routes/console.php`: `inspire` dan `backup:run` (memanggil `App\Console\Commands\BackupRun`).
- `AppServiceProvider` menimpa `config('app.name')` dari `SchoolProfile`, mendaftarkan `AuditLogObserver` ke 20 model, dan memaksa HTTPS pada production. `AuditLogObserver` juga menangani transisi `publish`/`lock` dari perubahan `Grade::$status`; `AuditService` tersisa untuk aksi non-CRUD.
- `AuthServiceProvider` mendaftarkan 19 policy secara eksplisit (auto-discovery tidak diandalkan).

---

## 5. Navigasi Aplikasi (Urutan Aktual)

| Grup | Item (sort) |
|---|---|
| **Akademik** | Nilai (3), Presensi (4), Nilai Ekstrakurikuler (5), Catatan Wali Kelas (6), Kenaikan Kelas (8), Cetak Rapot (99). Wali Kelas & Penempatan Kelas tersembunyi, dikelola dari menu Kelas. |
| **Master Data** | Program (1), Tahun Ajaran (2), Semester (3), Tutor (4), Peserta Didik (5), Kelas (6), Mata Pelajaran (7), Kelompok Mata Pelajaran (8), Ekstrakurikuler (8), Fase (9), Jelajahi Kelas (99) |
| **Laporan** | Laporan Tutor (1), Laporan Peserta Didik (2), Laporan Nilai (3), Laporan Presensi (4), Laporan Ekstrakurikuler (5), Laporan Kenaikan Kelas (6) |
| **Sistem** | Pengguna (0), Log Audit (1), Riwayat Backup (2), Predikat Nilai (3), Profil Sekolah (4), Pengaturan Penilaian (5) |

Yang **disembunyikan dari sidebar** (`$shouldRegisterNavigation = false`): `ClassLearnerResource`, `HomeroomTeacherResource`, 7 halaman `Import*`, `ExportGrade`, dan `RestoreBackup`. Aksesnya melalui tombol/action pada resource, halaman Kelas, atau URL langsung. Tidak ada menu `PromotionMappings`; pemetaan ada di `PromotionWizard`.

---

## 6. Inventaris Fitur per Modul

### 6.1 Autentikasi dan Profil

- Halaman login kustom: pembatasan **5 percobaan**, pesan spesifik untuk akun tidak ditemukan, password salah, dan akun tanpa akses panel; notifikasi rate limit; mendukung *remember me* dan MFA bawaan Filament.
- Halaman edit profil: `Informasi Akun` untuk semua user; section `Data Tutor` (NIP, nama, jenis kelamin, kontak, dll.) muncul jika user memiliki record `Tutor`.
- Password default seeding: `pkbm12345` untuk akun `admin@pkbm.test` dan `tutor@pkbm.test`.
- `User::canAccessPanel()` selalu `true`; pembatasan dilakukan di level permission, policy, dan `canAccess()` tiap halaman/resource.

### 6.2 Master Data (9 Resource + pengaturan)

| Fitur | Ringkasan |
|---|---|
| Program | Kode unik, nama, deskripsi, status aktif (Paket A/B/C). |
| Tahun Ajaran | Nama, tanggal mulai/selesai, `is_active`, `is_archived`; hanya satu tahun aktif; tahun arsip dibatasi. |
| Semester | Terkait tahun ajaran, nama, `is_active` (ganjil/genap dapat aktif bersamaan). |
| Tutor | Form membuat/mengupdate `User` sekaligus record `Tutor`, sinkron email & password, peringatan saat hapus (wali kelas & akun ikut terhapus), aksi import. |
| Peserta Didik | Biodata lengkap: NIS/NISN opsional, identitas, agama, anak ke, telepon, tanggal diterima, kelas awal, status masuk, nama/pekerjaan ayah-ibu-wali, nomor rapor; NIS/NISN kosong mewajibkan tanggal lahir + nama ibu; kolom turunan kelas & tahun ajaran; filter kelas; aksi import; halaman `LearnerProfile` (nilai, catatan, ekstrakurikuler per semester). |
| Kelas | Wizard multi-langkah **Program → Identitas → Mata Pelajaran**; satu pintu **Kelola** (action group pada baris) untuk wali kelas (`ManageClassHomeroomTeachers`), peserta (`ManageClassLearners`: pencarian, filter program/gender, aksi massal, kapasitas 50, kunci peserta yang sudah punya nilai), dan mapel (`ManageClassSubjects` via modal). |
| Mata Pelajaran | Terkait kelas & kelompok mapel, kode, nama, deskripsi, status; aksi import. |
| Kelompok Mata Pelajaran | Nama, urutan, deskripsi, status (Umum, Pemberdayaan & Keterampilan, Muatan Lokal). |
| Ekstrakurikuler | Kode, nama, deskripsi, status aktif. |
| Fase | Kode A–F, nama, deskripsi, status aktif (fase jenjang kelas 1–12). |
| Profil Sekolah | Nama, NPSN, alamat & wilayah, kontak, website, logo, nama/NIP kepala, tanda tangan, stempel, deskripsi. |
| Pengaturan Penilaian | Bobot tugas/PTS/PAS/praktik (default 30/30/40/0), nilai minimum/maksimum, pembulatan; validasi total bobot 100%. |
| Predikat Nilai | Rentang A (90–100), B (75–89), C (60–74), D (0–59), dapat diedit admin. |

### 6.3 Akademik

| Fitur | Ringkasan |
|---|---|
| Wali Kelas | Relasi user–kelas–tahun ajaran, unik komposit; tutor dapat menjadi wali lebih dari satu kelas. Dikelola dari halaman Kelas. |
| Penempatan Kelas | Relasi peserta didik–kelas–tahun ajaran, **tanpa `semester_id`**. Unique `(academic_year_id, learner_id)` menjamin 1 siswa = 1 kelas aktif per tahun ajaran; berlaku untuk Ganjil dan Genap. Dikelola dari halaman Kelas. |
| Nilai | Input tugas, PTS, PAS, praktik; `final_score` dan predikat dihitung otomatis (`GradeService`), deskripsi kompetensi dapat diedit, status `draft/published/locked`. Tampilan terpadu `ManageGrades` (tab **Input** dan **Pivot**) dengan statistik total siswa/nilai/published/locked, filter kelas/mapel/tahun/semester, dan aksi bulk publish. `ManageGradePivot` menampilkan kolom dinamis per mapel (hijau jika `>= 75`). |
| Presensi | Rekap sakit, izin, alpa per peserta, tahun ajaran, dan semester; `ManageAttendancePivot` dengan kolom dinamis & ekspor XLSX; `AttendanceService` merangkum dan mengecek kelengkapan. |
| Nilai Ekstrakurikuler | Predikat A/B/C/D + deskripsi per peserta, tahun ajaran, semester, kegiatan; tampilan pivot & ekspor. |
| Catatan Wali Kelas | Catatan per peserta, tahun ajaran, semester; pivot per kelas & ekspor. |
| Profil Peserta Didik | Ringkasan lintas nilai, catatan wali kelas, dan ekstrakurikuler dengan filter semester. |

### 6.4 Kenaikan Kelas

- `PromotionWizard` (admin-only): wizard dengan `Repeater` mapping **kelas sumber → kelas tujuan**, filter tahun ajaran, opsi tahun ajaran baru, hapus mapping belum diproses yang tidak dikirim, eksekusi transaksional via `PromotionService`.
- `PromotionService`: kandidat peserta aktif di kelas sumber, `generatePromotions()`, `executePromotions()` dalam `DB::transaction()`, penandaan `promoted_at`, pengarsipan tahun lama, dan aktivasi tahun baru.
- `ReportPromotions` menampilkan mapping yang sudah diproses beserta catatan.

### 6.5 Impor, Ekspor, dan Template

- **7 halaman import** (Tutor, Peserta Didik, Nilai, Presensi, Catatan Wali Kelas, Ekstrakurikuler, Mata Pelajaran), seluruhnya XLSX-only dan tersembunyi dari navigasi.
- Alur umum: pilih tahun ajaran/semester/konteks → upload `.xlsx` (`IOFactory::load`) → validasi header & preview 10 baris (`ImportPreviewTableWidget`) → eksekusi `ImportService` → simpan statistik & error ke `ImportHistory` → notifikasi admin → satu entri audit `import` dari `AuditService` (CRUD model saat import dimatikan agar tidak dobel).
- Strategi umum: data sama → lewati, berubah → perbarui, baru → insert; laporan hasil mencakup `imported`, `updated`, `skipped`, `errors` (DTO `ImportResult`).
- **Identitas siswa** dicocokkan dengan prioritas **NISN → NIS → nama + tanggal lahir + nama ibu**, dipakai untuk create dan update. Siswa baru tanpa NIS/NISN tetap ditambahkan dengan kedua kolom NULL; bentrok/ambiguitas menghasilkan error tanpa menimpa data. `nis` dinyatakan nullable via migrasi baru; `nisn` tidak diberi unique index karena data lama bisa duplikat.
- **Import Peserta Didik** memiliki mode: `skip` (default — siswa yang sudah ada **tidak ditimpa**, dihitung `skipped`) atau `update` (timpa semua field yang dipetakan). Mode dicatat di `import_histories.mode` dan audit log. `only_new` tidak dipakai karena efeknya identik dengan `skip` untuk entitas siswa.
- **Import transaksi** (nilai, presensi, catatan wali kelas, ekstrakurikuler) menerima `nisn` atau kombinasi identitas sebagai pengganti `nis`; `learner_id` eksplisit tetap didukung. Template XLSX untuk keempat modul kini memuat kolom identitas lengkap.
- **Error import** dapat diunduh sebagai XLSX langsung dari hasil import maupun dari tabel riwayat. File memuat baris, prioritas identitas, NISN, NIS, nama, tanggal lahir, nama ibu, field, dan pesan error. Route `import.errors` dibatasi permission sesuai jenis import.
- `ExcelService` menyediakan 7 template unduhan dan ekspor: nilai satuan, pivot nilai, pivot presensi, pivot catatan, pivot ekstrakurikuler, serta helper generik `exportReport()` untuk keenam halaman laporan dan unduhan error.
- `ExportGrade` (akses `export.grade`) mengekspor nilai berdasarkan tahun ajaran, semester, kelas, dan mapel.

### 6.6 Laporan

Keenam halaman laporan memakai filter `statePath('filters')` dengan fallback `updated($propertyName)` yang memanggil `resetTable()`.

| Laporan | Filter utama | Keluaran |
|---|---|---|
| Tutor | Status, program (via wali kelas) | `tutors.xlsx` |
| Peserta Didik | Program, status, tahun ajaran, kelas | `learners.xlsx` |
| Nilai | Kelas, tahun ajaran, semester; kolom mapel dinamis | `ExcelService::exportPivotGrades()` |
| Presensi | Kelas, tahun ajaran, semester | `attendances.xlsx` |
| Ekstrakurikuler | Kelas, tahun ajaran, semester; kolom kegiatan dinamis | `ExcelService::exportExtracurricularPivot()` |
| Kenaikan Kelas | Tahun ajaran | `promotions.xlsx` |

### 6.7 Cetak Rapor PDF

- Halaman `CetakRapot`: filter tahun ajaran, semester, kelas, bagian yang dicetak (`cover`, `identitas`, `biodata`, `nilai`), dan tanggal cetak; akses `report.view` (default: admin). Tutor yang diberi `report.view` tetap dibatasi pada kelas wali kelasnya.
- `ReportCardService`: merangkai data sekolah, tahun ajaran, semester, peserta didik, kelas, fase, program, wali kelas, nilai per kelompok mapel, presensi, ekstrakurikuler, catatan wali kelas, nomor rapor dari `learners.report_number`, dan tanggal cetak.
- Rendering memakai **Spatie Browsershot**: kertas A4 portrait, margin 15/15/15/20 mm, background tampil, `waitUntilNetworkIdle()`, `--no-sandbox`, `--disable-gpu`. Path Node dibaca dari `NODE_BINARY_PATH` (default `C:\Program Files\nodejs\node.exe`, bisa di-override di `.env`). Chrome dideteksi otomatis dari `~/.cache/puppeteer/chrome/`. Jika `SchoolProfile` kosong, pengguna mendapat notifikasi warning, bukan data dummy dari factory.
- Template Blade: `master` (layout + CSS print), `cover`, `identitas`, `biodata`, `nilai` (~703 baris: tabel nilai per kelompok, capaian kompetensi, presensi, ekstrakurikuler, catatan, tanda tangan orang tua/kepala PKBM/wali kelas).
- `generatePdf()` untuk satu peserta dan `generateZip()` (`Rapor_Batch.zip`) untuk cetak massal.

### 6.8 Dashboard dan Widget

**Admin (10 widget):** `WelcomeWidget`, `AdminStatsCardsWidget`, `AcademicTimelineWidget`, `GradeStatusWidget`, `ProgressNilaiWidget`, `ProgressAbsensiWidget`, `AdminCharts`, `GradeDistributionChart`, `RecentActivityWidget`, `QuickActionsWidget`.

**Tutor (3 widget):** `WelcomeWidget`, `TutorStatsOverview`, `QuickActionsWidget`.

`ImportPreviewTableWidget` dipakai pada halaman import, bukan pada dashboard. Data statistik berasal dari `DashboardService` (statistik admin/tutor, chart distribusi program & predikat, progress nilai/presensi, notifikasi). Statistik tutor di-cache 300 detik. Tampilan widget mendukung dark mode penuh (commit terakhir).

### 6.9 Sistem

- **Pengguna:** CRUD user + role (admin/tutor); `syncRoles()` saat edit; penghapusan admin terakhir dicegah.
- **Log Audit:** read-only (tanpa `CreateAction`); mencatat login/logout, import, export, publish massal, promosi, dan backup melalui `AuditService`, serta create/update/delete/publish/lock satuan melalui `AuditLogObserver`. `AuditLogMiddleware` sudah dihapus, sehingga satu aksi hanya dicatat sekali.
- **Riwayat Backup & Restore:** daftar backup dengan status, unduh file, `backupNow` (`BackupService::backupDatabase()`), dan halaman restore 3 langkah (upload `.sql` maks. 50 MB → pratinjau → konfirmasi). `restore()` menolak file kosong/korup, membuat snapshot pengaman otomatis lebih dulu, dan mendukung SQLite maupun MySQL. `BackupRun` tersedia sebagai perintah Artisan `backup:run`.
- **Notifikasi:** `NotificationService` mengelola notifikasi admin/tutor (maks. 20 terbaru), penandaan sudah dibaca, dan notifikasi otomatis setelah import/publish nilai.

---

## 7. Alur Kerja End-to-End

1. Admin menyiapkan **profil sekolah**, **tahun ajaran aktif**, **semester**, **program**, **fase**, dan **kelompok mapel**.
2. Admin membuat **kelas** melalui wizard (program → identitas → mapel) atau menjelajahnya lewat `ExploreClasses`.
3. Admin menetapkan **wali kelas** dan melakukan **penempatan peserta didik** (dengan batas kapasitas 50).
4. Tutor menginput **nilai** (tugas/PTS/PAS/praktik) → `GradeService` menghitung nilai akhir & predikat → status `draft`; admin/tutor dengan permission publish merilis ke `published`, lalu `locked`.
5. Tutor mengisi **presensi**, **nilai ekstrakurikuler**, dan **catatan wali kelas**; rekap tersedia dalam tampilan pivot dan ekspor XLSX.
6. Admin atau tutor (terbatas pada kelasnya) mencetak **rapor PDF** per peserta atau massal melalui `CetakRapot`.
7. Pada akhir tahun, admin menjalankan **wizard kenaikan kelas**: buat tahun ajaran baru, mapping kelas, generate, review, konfirmasi, arsipkan tahun lama, aktifkan tahun baru.
8. Admin melakukan **backup database** secara berkala; pemulihan dilakukan lewat halaman `RestoreBackup`.

---

## 8. Database, Seeder, dan Hak Akses

### 8.1 Grup tabel

| Kategori | Tabel |
|---|---|
| Framework | `users`, `password_reset_tokens`, `sessions`, `cache*`, `jobs*`, `failed_jobs`, `roles`, `permissions`, `model_has_*`, `role_has_permissions` |
| Master data | `programs`, `academic_years`, `semesters`, `school_profiles`, `phases`, `subject_groups`, `tutors`, `learners`, `classes`, `subjects`, `extracurriculars` |
| Akademik | `homeroom_teachers`, `class_learners`, `grades`, `grade_predicates`, `grading_settings`, `attendance`, `learner_extracurriculars`, `homeroom_notes`, `promotion_mappings` |
| Sistem | `import_histories`, `audit_logs`, `notifications`, `backup_histories` |

`HasAcademicYearScope` (global scope `not-archived-academic-year`) diterapkan pada 8 model agar data tahun ajaran terarsip tidak muncul: `Semester`, `ClassLearner`, `Grade`, `Attendance`, `LearnerExtracurricular`, `HomeroomTeacher`, `HomeroomNote`, `PromotionMapping`.

Migration awal bertipe `fix`/`add` memiliki timestamp lebih awal daripada migration `create` sehingga dibungkus `Schema::hasTable()`; pola ini tidak disarankan untuk migration baru. Migration `2026_11_29_080445_enforce_single_class_learner_per_academic_year.php` menghapus `semester_id` dan menambah unique `(academic_year_id, learner_id)`, dengan jalur rebuild khusus SQLite agar test `:memory:` tetap bisa dijalankan. Tabel `competency_templates` sudah dihapus (`2026_07_18_075150_drop_competency_templates_table.php`); `learner_reports` tidak pernah dibuat — keduanya hanya tersisa sebagai catatan historis di PRD.

### 8.2 Seeder

`DatabaseSeeder` membuat role `admin` dan `tutor`, akun `admin@pkbm.test` (semua permission) dan `tutor@pkbm.test`, memanggil `PermissionSeeder`, `GradePredicateSeeder` (idempotent via `updateOrCreate`), `PhaseSeeder`, `SubjectGroupSeeder`, serta membuat `SchoolProfile` default (`PKBM Miftahul Ulum`, Rembang, Jawa Tengah). Tahun ajaran, semester, program, kelas, dan mapel **tidak** di-seed dan harus dibuat manual. Nama permission usang (`setting.*`, `learner-report.*`) sudah dihapus dari seeder.

### 8.3 Matriks hak akses

| Kemampuan | Admin | Tutor |
|---|---|---|
| Dashboard | Statistik penuh, chart, timeline, progress, aktivitas, quick action | Welcome, statistik sendiri, quick action |
| Master data | Penuh | Tidak ada |
| Nilai, presensi, ekstrakurikuler, catatan | Penuh (termasuk publish/lock/delete) | View/create/edit, tanpa delete/publish/lock |
|Import seluruhnya | Ya | Ya |
| Export nilai | Ya | Ya |
| Laporan (`report.view`) | Ya | Tidak |
| Cetak rapor | Ya (`report.view`) | Tidak oleh default seeder; jika diberi `report.view`, terbatas kelas wali kelas |
| Kenaikan kelas & Jelajahi Kelas | Ya (`hasRole('admin')`) | Tidak |
| Pengguna, audit, backup, pengaturan | Ya | Tidak |

Pembatasan baris data tutor memakai pola `HomeroomTeacher::where('user_id', Auth::id())->pluck('class_id')` pada `GradeResource`, `ManageGrades`, seluruh halaman pivot, dan `CetakRapot`. Tutor tanpa kelas mendapat query `whereRaw('0 = 1')` atau `abort(403)` pada ekspor.

---

## 9. Status Perbaikan dan Utang Teknis Tersisa

| Temuan awal | Status setelah Fase 1–4 |
|---|---|
| Filter `classLearners.semester_id` | Selesai: kolom dihapus, semua filter siswa memakai `academic_year_id`. |
| Siswa bisa masuk 2 kelas dalam satu tahun ajaran | Selesai: unique `(academic_year_id, learner_id)` + test. |
| Dua pintu penempatan kelas | Selesai: `ClassLearnerResource` & `HomeroomTeacherResource` tersembunyi; satu pintu di menu Kelas. |
| `ReportCardService::$chromePath` belum diinisialisasi | Selesai: `?string = null`. |
| Path Node hard-coded Windows | Selesai: `NODE_BINARY_PATH` di `.env` (default Windows). |
| Factory `SchoolProfile` di produksi | Selesai: diganti pengecekan aman + notifikasi warning. |
| `backupDatabase()` MySQL-only, `restore()` destruktif | Selesai: backup mendukung SQLite; restore memvalidasi SQL dan membuat snapshot pengaman otomatis. |
| Audit dobel (observer + middleware + manual) | Selesai: `AuditLogMiddleware` dihapus; observer untuk CRUD, `AuditService` untuk aksi non-CRUD; import memory observer dimatikan. |
| `CreateAction` pada log audit | Selesai: dihapus. |
| Permission policy vs seeder tidak cocok | Selesai: `placement.*`, `phase.*`, `subject-group.*`, `school-profile.*`, `grading-setting.*`; permission usang dibersihkan. |
| `GradePredicateSeeder` tidak idempotent | Selesai: `updateOrCreate()`. |
| Dokumentasi usang & tanpa test | Selesai: `AGENTS.md` sinkron, `laporan.md` diperbarui, feature test hijau. |
| Import siswa selalu menimpa data lama | Selesai: mode `skip` sebagai default; mode `update` tersedia bila ingin menimpa. |
| Nomor rapor dihitung dari urutan rombel | Selesai: diambil dari `learners.report_number`. |
| Identitas siswa hanya berbasis NIS | Selesai: prioritas NISN → NIS → nama + tanggal lahir + nama ibu; NIS boleh kosong. |
| Error import hanya tampil di layar | Selesai: dapat diunduh sebagai XLSX dari hasil import dan riwayat. |
| Commit belum ter-push | Selesai: seluruh commit dikirim ke `origin/main`. |

Utang teknis yang masih terbuka:

1. `config/backup.php` belum ada; `BackupService` masih memakai fallback disk `local`.
2. Restore belum memiliki mode *dry-run*; konfirmasi eksplisit sudah ada pada action Filament.
3. Cakupan test mencakup alur rombel/promosi, nilai/backup, mode import siswa, prioritas identitas, error bentrok, import transaksi via NISN/learner_id, dan unduhan error; export, PDF, dan policy belum punya test khusus.
4. Cetak PDF tetap memerlukan Chromium yang terpasang via Puppeteer di lingkungan produksi.
5. Dokumen PRD historis masih menyebut `competency_templates` dan `learner_reports` sebagai catatan evolusi; tidak ada tabel/kode aktif yang memakainya.

---

## 10. Kesimpulan dan Rekomendasi

Sistem PKBM `rapor-site` telah berevolusi dari fondasi CRUD akademik menjadi aplikasi yang mencakup siklus penuh: master data → penempatan → penilaian & presensi → laporan → cetak rapor → kenaikan kelas → backup/restore. Penyempurnaan UI/UX, workbook XLSX, dan dark mode menunjukkan fokus pada kebergunaan admin dan tutor.

Rekomendasi lanjutan (setelah sepuluh item utama selesai pada Fase 1–4):

1. Menambah konfigurasi backup terpusat (`config/backup.php`) agar path disk dan retensi tidak bergantung pada fallback hard-code.
2. Menambah mode *dry-run* restore untuk mempratinjau dampak SQL sebelum eksekusi.
3. Memperluas test ke alur import/export, publish/lock, dan generate PDF agar regressions lebih cepat terdeteksi.
4. Menjaga `AGENTS.md` tetap sinkron setiap kali navigasi, permission, atau pola filter berubah.

---

## Lampiran: File Kunci

| Area | Path |
|---|---|
| Panel & navigasi | `app/Providers/Filament/AdminPanelProvider.php` |
| Dashboard & widget | `app/Filament/Pages/Dashboard.php`, `app/Filament/Widgets/*.php` |
| Resource | `app/Filament/Resources/*/*Resource.php` |
| Halaman laporan/import/PDF | `app/Filament/Pages/*.php` |
| Service | `app/Services/*.php` |
| Model & trait | `app/Models/*.php`, `app/Models/Concerns/HasAcademicYearScope.php` |
| Database | `database/migrations/`, `database/seeders/`, `database/factories/` |
| Template rapor | `resources/views/pdf/rapot/*.blade.php` |
| Route & command | `routes/web.php`, `routes/console.php`, `app/Console/Commands/BackupRun.php` |
| Dokumen perencanaan | `PKBM_Master_PRD_Final.md`, `PKBM_Master_PRD_Update_Rapor_v1.md`, `PKBM_Master_PRD_Update_Rapor_Dashboard_v1.md`, `PKBM_Master_PRD_Update_Rapor_PDF_v1.md` |

*Laporan ini disusun dan diperbarui berdasarkan keadaan kode pada 29 November 2026 setelah Fase 4. Angka dan perilaku dapat berubah setelah commit baru.*
