# Kanmo Group — Rencana Redesign Admin/OD

Tanggal: 2 Desember 2026. Branch: `redesign-admin-workspace-v2` (pilihan pengguna).
**Phase 2 dilanjutkan atas instruksi pengguna. Phase 3–5 belum diaktifkan.**

## Phase 1 — Discovery dan baseline

Sudah tersedia:

- `REDESIGN_SCOPE.md`: batas halaman, protected files, CSS dependencies, DOM contracts.
- `REDESIGN_AUDIT.md`: temuan berbasis sumber dan batas bukti.
- Inventaris 41 frontend files dan hash 56 protected files di `docs/admin-redesign/`.
- Impeccable context dan panduan audit/Operate serta Unslop/signs sudah dibaca.
- Branch baru dibuat; branch `redesign` dipertahankan.

Masih tertunda: **baseline screenshot pada environment berdata tersanitasi**.
Pengguna menyatakan environment tersebut belum ada. Jangan menandai Phase 1 selesai
atau mulai implementasi hanya karena tiga dokumen sudah ada.

### Cara menutup gap baseline

Siapkan instance aplikasi lokal/test yang terisolasi dengan schema yang sama dan data
sintetis, akun Admin, OD, Employee, serta fixtures dokumen dummy. Jangan menggunakan
`migrate:fresh`, seeder, atau RefreshDatabase terhadap DB aktif. Jangan mengubah route,
auth middleware, office middleware, controller, atau data produksi untuk mengambil capture.
Jika menggunakan snapshot data asli, sanitasi harus dilakukan pada salinan terisolasi
sebelum browser dibuka, termasuk nama, NIP, email, PIC, dokumen dan atribut reminder.

Environment setup adalah pekerjaan lanjutan yang perlu ditetapkan; tidak ada database
atau akun baru yang dibuat dalam discovery ini. Capture fixture-only dapat membantu
menilai CSS, tetapi harus diberi label fixture dan tidak menggantikan bukti interaksi
route sebenarnya. Screenshot login saja juga tidak menggantikan baseline form/admin.

### Matriks screenshot yang harus dilengkapi

Semua baris saat ini **PENDING — belum ada capture**. Ukuran viewport CSS px:
desktop 1920×1080, laptop 1366×768, tablet 768×1024, mobile 390×844.
Gunakan browser/version, zoom 100%, font Inter siap, dataset dan UI state yang sama.
Simpan metadata route/role/fixture/state/viewport/commit bersama setiap screenshot.
Lokasi rencana: `docs/admin-redesign/baseline/` dan kelak `after/`; folder capture
belum berisi screenshot dan tidak dianggap sebagai bukti yang sudah ada.

| Target | State minimum | Pembandingan |
| --- | --- | --- |
| Dashboard | Default, semua filter terpilih, dependent department, search, empty, page 2 | Semua viewport; sidebar expanded/collapsed dan mobile open |
| Dashboard modal | Loaded, detail filter, search empty, loading, error | Desktop/mobile; fokus dan Escape |
| Progress Report | Sources, company section, empty | Semua viewport; nilai/jumlah tetap |
| Source detail | HEAD OFFICE, STORE, WAREHOUSE, fallback yang valid | Dimensi dan drilldown yang benar |
| Group employees | all/completed/not-completed, search, pagination, modal | Status/filter dan semua kolom tetap |
| Source incomplete | Missing data/reminder disabled dan available | Jangan membuka chat real; reminder mock hanya di test |
| Set PIC | Kosong, partial/all selection, page 2, search, source dependent filters | Selected IDs, checkbox indeterminate, upload/download controls |
| Employee import | Default, validation error, progress, finish/failure | Hanya fixtures dan endpoint test |
| HR list | Default, PIC filter, search, empty, pagination | Jumlah dan link edit membawa konteks |
| HR edit | Employment dan personal, error, existing document, dirty/saved | Shell boleh berubah setelah rollout; isi form sama |
| Employee `/form` | Semua step, aktif/lengkap, error, file existing/new, copy address | Pixel/computed style dan perilaku identik |
| Login | Default, validation error | Sama sebelum/sesudah |
| Attendance previews | Kedua URL preview | Sama sebelum/sesudah |

Tangkap UI state, bukan sekadar URL yang sama. Bekukan data, flash messages,
query parameters, posisi scroll, localStorage `kanmo-sidebar-collapsed`, dan file fixture.
Tunggu font/icon/FilePond siap; animasi sementara/loading dikontrol dengan cara yang sama
pada before dan after. Jangan memodifikasi global CSS untuk membuat screenshot stabil.

## Arah desain yang diusulkan

Brief sudah menetapkan enterprise People Operations dengan acuan kualitas Attio,
Linear, Rippling, Stripe Dashboard; tidak menyalin layout atau identitas mereka.
Mode **Operate**, prioritas data dan navigasi. Ini usulan kontrak untuk tahap berikutnya,
bukan persetujuan visual atau DESIGN.md final.

Lima garis arah Unslop:

- **Product:** workspace Admin/OD untuk menemukan profil yang belum lengkap dan menindaklanjuti data employee/HR.
- **Character:** tenang, teliti, ringkas.
- **World:** meja kerja People Operations; direktori, tanggung jawab PIC, sumber organisasi, dan kelengkapan data.
- **Moments:** angka fully complete/incomplete yang mudah dibaca dan completion field dengan pembilang/penyebut nyata.
- **Signature:** pasangan identitas employee dan PIC konsisten pada baris data, dengan aksen Kanmo pada navigasi aktif/tindakan utama.

Token yang ditetapkan brief: brand `#F15A24`, primary action `#B73512`, canvas
`#F7F8FA`, surface `#FFFFFF`, primary text `#182230`, secondary text `#667085`,
border `#E4E7EC`, success `#15803D`, warning `#B45309`, danger `#B91C1C`.
Deklarasikan sebagai `--admin-*` dalam scope admin. Verifikasi contrast untuk pasangan
warna nyata; jangan menyatakan semua kombinasi token otomatis memenuhi AA.

Gunakan Inter 400/500/600, UI/data 12–14px, heading halaman sekitar 20px,
angka KPI sekitar 28px, `font-variant-numeric: tabular-nums`, spacing 4px.
Kontrol desktop sekitar 36–40px; area interaksi mobile memadai dengan ukuran/spacing,
panel radius 8–12px, control radius 6–8px, border 1px. Ukuran ini usulan awal untuk diuji.
Tidak menambah grafik/trend yang tidak disediakan backend, hero, generated image,
gradient, glassmorphism, colored shadow, maupun animasi dekoratif.

## Phase 2 — Fondasi admin terisolasi

Pengguna meminta "lanjut ke phase 2" pada 2 Desember 2026. Fondasi dilanjutkan dengan
preview sintetis; baseline seluruh route autentikasi tersanitasi masih tertunda.
Instruksi terbaru ini menggantikan gerbang penundaan Phase 2 pada rencana awal,
tanpa menganggap baseline Phase 1 selesai atau mengizinkan Phase 3 otomatis.

1. Selesaikan product context Impeccable dari brief yang sudah jelas; tanyakan hanya gap
   yang benar-benar material. Dokumentasikan scope admin, bukan aturan aplikasi global.
2. Tambahkan CSS entry khusus admin ke `vite.config.js` tanpa mengubah bundle global lama.
3. Tambahkan dukungan opt-in pada layout/shell; default lama tetap. Pilot mengaktifkan
   scope admin hanya pada dashboard. Pastikan CSS termuat **setelah** stylesheet lama;
   stack styles saat ini berada sebelum @vite, sehingga urutan cascade perlu dirancang.
4. Pisahkan admin tokens/shell/components/dashboard; semua selector dan custom property
   terisolasi. Hindari override shared class, global type selector, dan blanket reset.
5. Tambahkan admin class ke komponen yang diaktifkan, termasuk partial AJAX/modal body;
   preserve props, slots, data attributes dan IDs.
6. Jangan mewariskan typography/reset ke isi HR form; pada rollout gunakan explicit
   opt-in kelas dan shell-only treatment untuk edit page. Jangan hanya mengandalkan
   `.admin-workspace` sebagai pelindung semua descendant.

Risiko spesifik: selector shell lama punya global `!important`, token tanpa namespace,
dan sticky form positioning. Menghapusnya mengubah baseline. Atasi melalui komponen
admin baru/scoped rules yang terukur, bukan membersihkan CSS global.

`DESIGN.md` kelak harus berjudul dan berscope **Admin/OD workspace only**, menjelaskan
token, typography, density, icon, states, table, modal, breakpoint dan protected island.
Catat sistem yang benar-benar diimplementasikan; jangan mempresentasikan rencana sebagai
hasil. Penyusunan ini berada pada fase desain, sehingga belum dibuat pada Phase 1.

## Phase 3 — Pilot Dashboard

Hanya dashboard dan shared shell yang diaktifkan khusus dashboard pada tahap ini.

1. Koreksi typo title dan hapus pengulangan visual judul; heading semantik tetap jelas.
2. Susun KPI total employee aktif terfilter, fully complete, incomplete, dan field completion.
   Gunakan variabel backend tepat; label search result tetap terpisah dari statistik.
3. Jadikan filter trigger netral dengan count; tetap Flowbite dropdown, keyboard focus,
   reset dan dependent department. Jangan mengganti query parameter atau nilai sentinel.
4. Pertahankan 9 kolom: No., Employee, PIC, Source, Data Employee, Data HR,
   Overall Completion, Details, Employment Status. Rapikan alignment/padding;
   pertahankan semua nilai, status thresholds dan pembilang/penyebut.
5. Pertahankan search, loading/error/empty, pagination, details modal, export, URL state,
   cancellation, serta aria-live/aria-busy. Verifikasi juga hasil setelah AJAX replacement.
6. Capture after pada fixture/state/viewport yang sama. Jalankan scoped Impeccable checks
   dan Unslop refinement; fokuskan perubahan pada fungsi dan keterbacaan data.
7. **Berhenti setelah pilot untuk approval visual pengguna.** Tampilkan before/after,
   diff, hasil build/test yang benar-benar dijalankan, dan keterbatasan yang tersisa.

Exit pilot: isolasi CSS terbukti; angka benar; search/filter/export/modal/pagination
berjalan; halaman nonpilot belum ikut berubah; protected pages identik. Jika baseline
atau test environment belum ada, pilot tidak dianggap siap approval.

## Phase 4 — Rollout setelah approval Dashboard

Urutan incremental yang disarankan:

1. Progress Report → source detail → group employees → source incomplete.
2. Set PIC termasuk selection lintas pagination dan source-dependent filters.
3. Employee import dan synchronize account states.
4. HR employee listing.
5. Shell luar HR edit; employment/personal content tetap terlindungi.

Gunakan ulang token dan komponen pilot. Jangan mengubah rumus laporan, link drilldown,
query parameters, bulk assignment, upload format, reminder message, atau backend.
Jangan menyatukan dua modal detail hanya demi konsistensi visual tanpa pengujian kontrak.
Review diff dan jaga perubahan incremental pada branch kerja; tidak commit ke main.

## Phase 5 — Verifikasi regresi

Sebelum test yang menyentuh DB, pastikan konfigurasi runtime test menunjuk database
disposable terpisah. `phpunit.xml` saat ini belum mengunci koneksi test; jangan hanya
mengandalkan APP_ENV=testing. Pilih engine yang sesuai query backend yang ada,
verifikasi reset/migration aman, kemudian jalankan `php artisan test`.
Jalankan `npm run build` pada implementasi; jangan menulis hasil build ke production.

| Area | Bukti yang diperlukan |
| --- | --- |
| Source safety | Protected hash unchanged; diff tidak mengubah backend/form/global styles |
| Build | `npm run build` exit code 0, entry admin tersedia, tidak termuat pada protected pages |
| PHPUnit | `php artisan test` benar-benar dijalankan dengan DB terpisah; baseline failures dipisahkan dari regresi |
| Roles/network | Admin/OD valid; Employee tidak mendapat admin; middleware kantor tetap aktif; tes di environment terisolasi |
| Dashboard | Search debounce, seluruh filter/reset, department invalidation, URL/back, pagination, export scope, modal loaded/error/empty |
| Metrics | Angka initial dan AJAX cocok backend; search hanya tabel; zero total, 0/40/75/100 thresholds dan precision tetap |
| Reports | Source dimensions, status all/completed/not-completed, group link, search, pagination, modal |
| Set PIC | Select one/all/partial; selection lintas page/search; clear; hidden inputs; assign POST; validasi dan download/upload fixtures |
| Excel | Start/chunk/finish, CSRF, validation, no-progress failure, success/failure counts; synchronization confirmation dan chunk states |
| Employee form | Semua step, required fields, FilePond existing/new/removal, copy address, save-step, final submission; DB fixtures saja |
| HR edit | Kedua tab, linked division/department, required progress, personal/file uploads, flash/error, save states; isi identik |
| A11y | Keyboard-only, focus-visible, menu/overlay semantics, dialog entry/trap/return, labels, errors, contrast, reduced motion |
| Responsive | 1920/1366/768/390px; sidebar collapse/mobile overlay; table scroll lokal; dropdown dan dialog tidak terpotong; text zoom 200% |
| CSS isolation | DOM/computed style dan matching screenshots form/login/attendance; aturan baru tak mengenai protected form island |

Automasi browser disarankan untuk alur bernilai tinggi, bukan test yang hanya meniru
nama kelas baru. Mocks untuk request mutasi/Teams harus jelas berlabel; hasil mock tidak
membuktikan server produksi. Jangan mengirim pesan, import, synchronize atau assignment
pada employee nyata sebagai smoke test.

## Catatan eksekusi Phase 1

- `impeccable context`: berhasil; product/design context belum ada.
- Scanner source discovery: berhasil, tanpa boot Laravel/akses DB.
- Protected hash verification: berhasil, **56 file tidak berubah**.
  Pemeriksaan hash inventaris frontend juga berhasil: **41 file tidak berubah**.
  Snapshot tidak boleh ditimpa saat verifikasi. Gunakan
  `python docs/admin-redesign/discover.py --verify-protected`.
- Screenshot/browser interaction/build/PHPUnit: **belum dijalankan** pada discovery ini.
- File implementasi tetap; artefak baru hanya dokumen dan alat inventaris discovery.

## Hasil Phase 2

- Fondasi admin di `resources/css/admin/`, `components/admin/` dan entry admin terpisah.
- Shell/sidebar/topbar netral, komponen tombol/filter/panel/tabel/alert/progress,
  serta enhancer aksesibilitas navigasi admin; semua halaman aplikasi belum opt-in.
- `npm run build` berhasil. Build meregenerasi manifest dan CSS global dari source
  yang sama; source `app.css`, `sidebar-shell.css`, `app.js`, dan modul lama tidak diubah.
  Tidak ada nilai deklarasi global lama yang berubah pada selector yang tetap ada.
  Beberapa utility lama yang tidak digunakan sebagai kelas pada source aktif hilang;
  utility dari dokumentasi/skill terdeteksi compiler. Detail ada di checks.json.
- Render Blade fixture tanpa DB lulus; stack admin ditolak pada form/login/dua preview
  attendance, dan layout admin lama tidak memuat entry tanpa opt-in.
- Browser Chrome: 1920×1080, 1366×768, 768×1024, 390×844; tidak ada page overflow/error
  JavaScript; sidebar collapse/mobile focus trap/Escape/return dan dropdown Flowbite lulus.
- Form employee sintetis: 436 elemen per viewport dibandingkan dengan CSS hasil build
  versus CSS committed sebelum redesign. Tidak ada perbedaan resolved styles di luar
  toleransi 1/32px untuk geometry; pada run final seluruh viewport juga cocok tanpa
  memerlukan toleransi subpiksel.
  Custom property yang tidak dipakai dikecualikan; ini bukan bukti pixel-identical
  seluruh step, upload, validation atau submit.
- Review visual menemukan tabel mobile tertekan; minimum 640px dan kolom identitas
  160px memperbaikinya melalui scroll lokal. Review ulang menyatakan temuan itu resolved.
- Hash 56 protected files tetap identik. PHPUnit/full live regression belum dijalankan.

Preview dan bukti fixture: `docs/admin-redesign/phase2/`; panduan penggunaan fondasi:
`docs/admin-redesign/PHASE2_FOUNDATION.md`. Preview tidak menggantikan baseline route
autentikasi; persetujuan Dashboard pilot tetap gerbang sebelum rollout halaman lain.
