# Rencana Perbaikan & Pembersihan Sistem Informasi Akademik PKBM (`rapor-site`)

**Tanggal Dokumen:** 29 November 2026  
**Acuan:** `PKBM_Master_PRD_Final.md`, `PKBM_Master_PRD_Update_Rapor_v1.md`, `PKBM_Master_PRD_Update_Rapor_PDF_v1.md`, `AGENTS.md`, dan audit kode aktual (`laporan.md`).  
**Target Stack:** PHP 8.3+ (8.5 env), Laravel 13, Filament 5, Livewire 4, Tailwind CSS 4, Pest 4, Pint 1, Spatie Browsershot.

---

## 1. Keputusan Arsitektur Utama (Single Source of Truth)

Untuk menghilangkan kebingungan pada pengelolaan siswa dan kelas serta menghindari praktik berisiko hapus-restore database setiap tahun, seluruh sistem dikunci pada aturan berikut:

1. **Siklus Tahunan Berbasis Arsip (Bukan Reset Database):**
   - Data historis tidak pernah dihapus saat pergantian tahun ajaran.
   - Pergantian tahun dilakukan melalui `PromotionWizard` yang memindahkan siswa ke tahun ajaran baru lalu menandai tahun lama sebagai `is_archived = true`.
   - Trait `HasAcademicYearScope` otomatis menyembunyikan data tahun terarsip dari operasional harian, sementara data lama tetap aman untuk cetak ulang rapor/legalisir dan tahan terhadap pembaruan skema database.
2. **Pemisahan Tanggung Jawab Data Siswa & Kelas:**
   - **`learners` (Biodata Permanen):** Hanya menyimpan identitas induk siswa. Kolom `admission_class` (*Kelas Awal*) murni dipakai untuk mencetak halaman Biodata Rapor, **bukan** penentu kelas aktif saat ini.
   - **`class_learners` (Rombel Tahunan):** Mengikat `(academic_year_id, class_id, learner_id)` secara unik per tahun ajaran (`1 siswa = 1 kelas aktif per tahun ajaran`). Komposisi rombel berlaku untuk Semester Ganjil maupun Genap.
   - **Tabel Transaksi Semester (`grades`, `attendances`, `learner_extracurriculars`, `homeroom_notes`):** Menyimpan `semester_id` sebagai pembeda penilaian Ganjil dan Genap.

---

## 2. Daftar Pembersihan & Penghapusan (Apa yang Tidak Diperlukan)

Bagian ini merinci elemen kode, skema, dan alur kerja yang redundan, usang, atau berisiko sehingga harus dihapus, disembunyikan, atau dihentikan penggunaannya:

| Target Pembersihan | Lokasi / Area | Tindakan | Alasan |
|---|---|---|---|
| **Ketergantungan `semester_id` pada `class_learners`** | Tabel `class_learners`, query di `app/Filament/` & `app/Services/` | Hapus kewajiban/filter `semester_id` pada penempatan kelas; buat kolom nullable/diabaikan | Menimbulkan ambiguitas dan membuat siswa tidak muncul saat `PromotionService` tidak mengisi `semester_id`. |
| **Duplikasi Menu `Penempatan Kelas`** | `ClassLearnerResource` (Sidebar Akademik) | Set `$shouldRegisterNavigation = false` (sembunyikan dari sidebar) | Operator bingung karena ada dua pintu penempatan siswa (`ManageClassLearners` vs `Penempatan Kelas`). Pusat kerja dipindah ke `Kelas`. |
| **Pemanggilan Factory di Produksi** | `ReportCardService::loadData()` | Hapus pemanggilan `SchoolProfile::factory()` | Anti-pattern produksi yang berisiko membuat data dummy otomatis di database asli jika profil sekolah kosong. |
| **Hard-code Path Node.js Windows** | `ReportCardService` | Hapus path statis `C:\Program Files\nodejs\node.exe` | Merusak portabilitas lintas OS/server; ganti dengan konfigurasi `.env` (`NODE_BINARY_PATH`). |
| **Pencatatan Audit Log Berlapis** | `AuditLogObserver`, `AuditLogMiddleware`, `AuditService` | Hapus pencatatan ganda pada aksi yang sama; tetapkan 1 sumber pencatatan per aksi | Satu aksi saat ini dapat tercatat 2–3 kali di `audit_logs` dan membebani tabel log. |
| **Tombol `CreateAction` pada Log Audit** | `ManageAuditLogs` | Hapus `CreateAction` dari header halaman | `AuditLogResource` bersifat *read-only* dan secara eksplisit menolak pembuatan manual. |
| **Sisa Referensi Tabel yang Dibatalkan** | Kode & dokumentasi | Pastikan tidak ada kode/dokumentasi yang merujuk ke `competency_templates` maupun `learner_reports` | Sesuai keputusan evolusi sistem: deskripsi kompetensi disimpan di `grades.competency_description` dan nomor rapor di-generate otomatis. |
| **Instruksi Usang di `AGENTS.md`** | `AGENTS.md` | Hapus catatan 21 Resource / 14 Page, hapus `PromotionMappings` dari navigasi, dan hapus aturan filter `classLearners.semester_id` | Mencegah AI coding agent mengulang bug lama pada sesi pengembangan berikutnya. |

---

## 3. Rencana Perbaikan Teknis (Bertahap)

### Fase 1: Kunci Skema Siswa–Kelas & Query Filter
1. **Migrasi Penyesuaian `class_learners`:**
   - Buat file migrasi baru dengan timestamp normal (jangan ubah migrasi lama).
   - Bersihkan baris duplikat `(academic_year_id, learner_id)` jika sudah terlanjur ada di database lokal (pertahankan ID terbaru).
   - Pastikan kolom `semester_id` nullable (atau di-drop jika tidak ada relasi yang bergantung padanya).
   - Tambahkan *unique index* komposit pada `['academic_year_id', 'learner_id']`.
2. **Standarisasi Model & Service:**
   - Di `Learner.php`: pastikan relasi/accessor kelas aktif (`currentClass` / `activeClassLearner`) selalu mengambil data dari `classLearners` pada `AcademicYear` dengan `is_active = true`.
   - Di `PromotionService::promoteLearner()` dan `ClassLearnerFactory`: pastikan penempatan baru selalu mengisi `academic_year_id`, `class_id`, dan `learner_id` secara konsisten.
   - Audit seluruh folder `app/Filament/` dan `app/Services/` (termasuk `ManageGrades`, halaman pivot, halaman laporan, dan `ReportCardService`): ubah filter siswa dari `whereHas('classLearners', fn ($q) => $q->where('semester_id', ...))` menjadi `where('academic_year_id', ...)`.

### Fase 2: Penyatuan Alur Kerja Kelas (UX Operator)
1. **Pusatkan Pengelolaan di `ClassResource`:**
   - Pada halaman Edit/View `Kelas`, satukan manajemen komponen rombel dalam tab atau *Relation Manager* yang rapi:
     - **Wali Kelas** (`HomeroomTeacher`)
     - **Peserta Didik** (`ManageClassLearners` — tetap pertahankan fitur pencarian, filter, kapasitas 50, dan kunci siswa yang sudah punya nilai)
     - **Mata Pelajaran** (`ManageClassSubjects`)
2. **Evaluasi Halaman `Jelajahi Kelas` (`ExploreClasses`):**
   - Pertahankan sebagai tampilan ringkasan *tree view* khusus Admin untuk memantau struktur seluruh kelas, pastikan tombol aksinya mengarah ke halaman kelola `Kelas` yang sudah terpadu.

### Fase 3: Perbaikan Blocker Produksi & Keamanan Data
1. **`ReportCardService.php` (Cetak Rapor PDF):**
   - Inisialisasi properti `protected ?string $chromePath = null;` untuk mencegah *typed property error* saat Chrome belum terdeteksi.
   - Gunakan `env('NODE_BINARY_PATH', 'C:\Program Files\nodejs\node.exe')` dan daftarkan `NODE_BINARY_PATH` di `.env.example`.
   - Ganti pemanggilan `SchoolProfile::factory()` di `loadData()` dengan `SchoolProfile::first()` disertai pengecekan aman atau notifikasi ramah jika profil sekolah belum dilengkapi.
2. **`BackupService.php` (Keamanan Restore):**
   - Pada metode `restore()`, wajib jalankan `backupDatabase()` otomatis terlebih dahulu sebagai *safety snapshot* sebelum menimpa database.
   - Tambahkan validasi isi file (memastikan file berisi perintah SQL valid, bukan file kosong atau korup) sebelum mengeksekusi query.
3. **Penyelarasan Permission & Seeder:**
   - Samakan nama permission antara Policy dan `PermissionSeeder`:
     - `ClassLearnerPolicy` → `placement.*`
     - `PhasePolicy` → `phase.*`
     - `SubjectGroupPolicy` → `subject-group.*`
     - Halaman Pengaturan → `school-profile.*` dan `grading-setting.*`
   - Ubah `GradePredicateSeeder` dari `create()` menjadi `updateOrCreate()` agar aman dijalankan berulang kali (*idempotent*).

### Fase 4: Sinkronisasi Dokumentasi, Testing & Git
1. **Perbarui `AGENTS.md`:**
   - Koreksi inventaris menjadi **20 Resource** dan **23 Page**.
   - Perbarui daftar navigasi (hapus `PromotionMappings`, masukkan halaman pivot/explorer yang aktif).
   - Perbarui bagian *Gotcha Kritis* agar mencerminkan aturan filter `classLearners.academic_year_id` dan pola filter `statePath('filters')`.
2. **Tulis Automated Feature Test (Pest 4 + SQLite `:memory:`):**
   - Buat `tests/Feature/ClassLearnerAndPromotionTest.php` untuk menguji:
     1. Validasi unik: siswa tidak dapat ditempatkan pada 2 kelas di `academic_year_id` yang sama.
     2. Konsistensi lintas semester: siswa yang ditempatkan di tahun ajaran aktif muncul pada input nilai & presensi baik di Semester Ganjil maupun Semester Genap.
     3. Alur kenaikan kelas (`PromotionService`): siswa berpindah ke kelas tujuan di tahun baru, dan tahun ajaran lama terarsip (`is_archived = true`) sehingga tersembunyi dari query aktif.
   - Buat `tests/Feature/GradeAndBackupSafetyTest.php` untuk menguji perhitungan nilai akhir/predikat (`GradeService`) dan pembuatan *safety snapshot* otomatis saat `BackupService::restore()` dipanggil.
3. **Formatting & Push:**
   - Jalankan `php artisan test --compact` dan pastikan seluruh test lulus.
   - Jalankan `vendor/bin/pint --dirty --format agent`.
   - Push commit tertunda (`3d679ad` — dark mode widget) beserta seluruh commit perbaikan ke `origin/main`.

---

## 4. Prompt Eksekusi Siap Pakai (Untuk OpenCode)

Salin instruksi berikut ke OpenCode untuk mengeksekusi seluruh rencana di atas:

```text
Baca file `REFACTOR_DAN_CLEANUP_PLAN.md` dan `AGENTS.md`. Gunakan tool MCP `laravel-boost` (`database-schema`, `database-query`, `search-docs`) sebelum mengubah skema atau query.

Laksanakan seluruh poin pada `REFACTOR_DAN_CLEANUP_PLAN.md` secara berurutan:
1. Fase 1: Periksa skema `class_learners` dan `learners`, buat migrasi pembersihan duplikat + unique index `(academic_year_id, learner_id)`, lepas ketergantungan `semester_id` di `class_learners`, dan perbarui seluruh query filter siswa di `app/Filament/` serta `app/Services/`.
2. Fase 2: Satukan pengelolaan Wali Kelas, Peserta Didik, dan Mata Pelajaran ke dalam `ClassResource`, serta sembunyikan `ClassLearnerResource` dari navigasi sidebar.
3. Fase 3: Perbaiki `ReportCardService` (inisialisasi `$chromePath`, `NODE_BINARY_PATH`, hapus `SchoolProfile::factory()`), amankan `BackupService::restore()` dengan auto-backup sebelumnya, selaraskan permission Policy dengan `PermissionSeeder`, hapus `CreateAction` di `ManageAuditLogs`, dan rapikan duplikasi audit log.
4. Fase 4: Perbarui `AGENTS.md`, buat feature test Pest sesuai spesifikasi, jalankan `php artisan test --compact`, format dengan `vendor/bin/pint --dirty --format agent`, dan buat commit terpisah per fase.
```

---

## 5. Kriteria Penerimaan (Definition of Done)

- [ ] Tidak ada lagi filter `semester_id` yang menempel pada relasi `classLearners`.
- [ ] Satu siswa mustahil terdaftar ganda di dua kelas pada tahun ajaran yang sama (dijamin oleh *unique index* database).
- [ ] Operator cukup membuka menu **Kelas** untuk mengatur wali kelas, siswa, dan mata pelajaran dalam satu tempat.
- [ ] Cetak rapor PDF tidak memanggil factory di produksi dan path Node dapat dikonfigurasi via `.env`.
- [ ] Fitur Restore otomatis membuat backup pengaman sebelum menimpa database.
- [ ] Seluruh test Pest hijau (`php artisan test --compact`), kode lolos Pint, `AGENTS.md` sinkron, dan seluruh commit sudah di-push ke `origin/main`.