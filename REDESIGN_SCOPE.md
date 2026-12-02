# Kanmo Group — Admin Workspace Redesign: Scope

Tanggal: 2 Desember 2026 (Asia/Jakarta). Tahap aktif: **Phase 2 — fondasi admin opt-in**.
Commit sumber: `c1f0a819feed774b68083457d05fe0c795d9463c`.
Branch kerja: `redesign-admin-workspace-v2`, sesuai pilihan pengguna. Nama awal
`redesign/admin-workspace-v2` tidak dapat dibuat karena ref `redesign` sudah ada.
Branch lama dipertahankan. Tidak ada commit yang dibuat pada tahap ini.

## Status dan batas pekerjaan saat ini

- Inventaris sumber, pemetaan komponen/CSS, kontrak DOM, audit statis, dan rencana tersedia.
- **Screenshot baseline belum tersedia. Phase 1 belum memenuhi seluruh exit criteria.**
- Pengguna mengonfirmasi belum ada environment dengan data sintetis; data ada di DB aktif.
- Atas instruksi lanjutan pengguna, Phase 2 mengimplementasikan fondasi admin opt-in.
  Halaman aplikasi belum diaktifkan; backend, database, autentikasi dan form tetap.
- Tidak ada pengujian import, assignment PIC, sinkronisasi akun, reminder Teams, maupun submit form.
- Pengguna meminta "lanjut ke phase 2" meski baseline autentikasi tersanitasi masih
  tertunda. Permintaan itu mengizinkan fondasi saja; tidak menutup gap baseline Phase 1.

## Otoritas dan stack

Brief pengguna menjadi otoritas tertinggi untuk scope, perlindungan form, dan arah enterprise.
Impeccable lokal `.github/skills/impeccable/SKILL.md` versi 4.13.0 menjadi panduan utama;
mode permukaan adalah **Operate**: ketelitian, keterbacaan, kepadatan, dan pola interaksi familier.
Unslop lokal `.agents/skills/unslop/SKILL.md` menjadi pemeriksaan pola visual generik.
Aturan skill yang akan mengubah form, font Inter, rumus, data, atau cakupan tidak diterapkan.

Pertahankan Laravel 10, Blade, Tailwind 4, Flowbite 4, Alpine.js, vanilla JavaScript,
Vite, dan Inter. Tidak membutuhkan React/Vue/Next.js ataupun layanan desain eksternal.
Perintah Impeccable `context --target resources/views/pages/dashboard.blade.php`
berhasil dijalankan; saat discovery PRODUCT.md, DESIGN.md, dan surface brief belum ada.
Pada tahap discovery, brief pengguna dan kode yang ada menjadi konteks; dokumen desain final
dan proses implementasi skill diselesaikan pada tahap desain. PRODUCT.md kini mencatat
konteks produk; DESIGN.md mencatat implementasi fondasi Phase 2 secara khusus.

## Peta halaman dan otorisasi

Route di bawah berasal dari `routes/web.php`; nama route dan parameter wajib tetap.

| Permukaan | URL / nama route | Sumber Blade | Cakupan setelah pilot disetujui |
| --- | --- | --- | --- |
| Dashboard | `/dashboard` / `dashboard` | `pages/dashboard.blade.php` | Pilot pertama: filter, statistik, tabel, modal |
| Laporan sumber | `/progress-report` / `progress-report.index` | `pages/progress-report.blade.php` | Seluruh tampilan laporan, semua nilai dan drilldown tetap |
| Detail sumber | `/progress-report/{source}` / `progress-report.source` | `pages/progress-report-detail.blade.php` | Tabel dimensi dan navigasi |
| Karyawan per grup | `/progress-report/{source}/group/{groupCode}` / `progress-report.group-employees` | `pages/progress-report-employees.blade.php` | Status, pencarian, tabel, modal detail |
| Belum lengkap per sumber | `/progress-report/{source}/not-completed` / `progress-report.source-not-completed` | `pages/progress-report-source-not-completed.blade.php` | Daftar dan presentasi reminder; perilaku reminder tetap |
| Set PIC | `/set-pic` / `set-pic.index` | `pages/set-pic.blade.php`, `components/setPic/set-pic-table.blade.php` | Filter, seleksi massal, assignment, unduh/unggah |
| Upload Excel | `/employee-import` / `employee.import.create` | `pages/employee-import.blade.php` | Upload, progres, hasil, sinkronisasi akun |
| Fill Employee Profile | `/hr-form` / `hr-form.index` | `hr-form/index.blade.php` | Listing dan filter PIC |
| Edit HR | `/hr-form/{employeeId}/edit` / `hr-form.edit` | `hr-form/edit.blade.php` | **Shell luar saja**; isi employment/personal tetap |

Grup Admin/OD memakai `auth`, `can:access-admin-pages`, dan `office.network`.
Gate di `app/Providers/AuthServiceProvider.php` menerima role `admin` dan `od`.
Middleware `RestrictOfficeNetwork` hanya menambahkan localhost pada environment `local`.
Jangan mengubah atau mematikan middleware untuk mengambil screenshot.

Grup employee `/form` memakai `auth` dan `can:access-employee-form`; gate membutuhkan
role `employee` dan employee ID terisi. Root `/` mengarahkan berdasarkan role.
Login/logout tetap sebagaimana `routes/auth.php`.

## Perlindungan mutlak

Tidak mengubah:

- `resources/views/pages/form.blade.php`.
- `resources/views/components/form/form-field.blade.php`.
- `resources/views/components/form/personal-fields.blade.php`.
- `resources/views/auth/login.blade.php`.
- `resources/views/attendance/*`.
- `app/Http/Controllers/*`, `app/Models/*`, `database/*`, `routes/*`.

Perlindungan fungsional juga mencakup konfigurasi field wajib dan completion, support
filter backend, middleware, provider otorisasi, autentikasi, upload dokumen, dan seluruh
logika form dalam `resources/js/app.js` maupun inline script HR edit.
Tidak ada alasan desain untuk mengubah file backend pendukung tersebut.

Form HR edit adalah pulau terlindungi di dalam shell admin: kedua tab, tab state,
progress/count, field, section, validation, sticky save area, personal component,
FilePond, dan seluruh script inline tetap. Jangan menerapkan selector umum seperti
`.admin-workspace input`, `.admin-workspace section`, `.admin-workspace .kanmo-input`,
atau `.admin-workspace .kanmo-form-section` yang menembus pulau itu.

## Peta dependensi frontend

```mermaid
flowchart TD
    A[components/layout.blade.php] --> B[app.css + app.js melalui Vite]
    B --> C[sidebar-shell.css: selector global dan form]
    A --> D[Halaman Admin/OD]
    A --> E[Employee form dan login]
    D --> F[components/app-shell + sidebar]
    D --> G[Dashboard partial / laporan / Set PIC / import / HR list]
    D --> H[HR edit: isi form terlindungi]
    H --> I[components/form/personal-fields]
    E --> J[components/form/form-field]
    J --> I
```

`components/layout.blade.php` memuat font Inter, CSRF meta, `@stack('styles')`,
`@vite(['resources/css/app.css', 'resources/js/app.js'])`, slot, dan script stack.
`app.css` mengimpor Tailwind, Flowbite, dan `sidebar-shell.css` secara global.
Jangan merombak import global atau menghapus stylesheet lama demi membersihkan admin:
hasil yang sedang dilihat employee juga bergantung pada aturan lama itu.

`app.js` memuat bootstrap, Flowbite, Alpine dan semua modul admin sekaligus,
kemudian menjalankan initializer form berdasarkan `[data-employee-form], [data-hr-personal-form]`.
Guard tiap modul, urutan inisialisasi, serta event delegation tetap.
Alternatif layout lama `resources/views/layouts/app.blade.php` ada; jangan mengganti
layout aktif tanpa menelusuri pemakainya.

## Rancangan batas CSS untuk tahap berikutnya

1. Tambahkan entry CSS admin terpisah di Vite; biarkan entry dan perilaku `app.css` lama.
2. Muat CSS admin hanya pada target admin yang diaktifkan. Pada pilot, harus opt-in
   **dashboard saja** agar shared shell tidak mengubah halaman lain sebelum approval.
3. Scope token di `.admin-workspace`, bukan `:root`, `html`, atau `body`.
4. Gunakan `--admin-*` dan kelas `admin-*`; jangan mengubah nilai token global Kanmo.
5. Gunakan kelas admin eksplisit pada shell, panel, kontrol, tabel, dan partial AJAX.
6. Biarkan protected form island memakai kelas dan style lama; token font/warna/line-height
   admin jangan diwariskan ke konten form. Validasi computed styles, bukan sekadar hash.
7. Mobile overlay dan modal tetap berada dalam cakupan style yang benar; jangan sampai
   overflow panel memotong dropdown, ring focus, atau dialog.

Implementasi Phase 2: `resources/css/admin.css` dengan `admin/tokens.css`, `shell.css`,
`components.css`; `resources/js/admin.js`; `resources/views/components/admin/*`.
File dashboard/report khusus ditambahkan ketika dipakai pada fase selanjutnya.
`x-admin.layout` memuat entry melalui stack khusus setelah asset global; layout lama
tidak mendorong stack tersebut. Root scope memakai token `--admin-*` tanpa memberi
reset typography ke slot konten. Semua halaman aplikasi masih memakai layout lama.

## Kontrak yang wajib dipertahankan

Inventaris mentah per file tersedia di `docs/admin-redesign/dom-contracts.json`:
ID, data attribute, form name, route reference, Alpine attribute, dan pemanggilan DOM
JavaScript beserta nomor baris. Ekstraksi berbasis regex adalah indeks penelusuran,
bukan parser Blade/JS atau bukti bahwa semua selector sudah diuji di runtime.
`source-inventory.json` memetakan component/include/import dan hash 41 file frontend.

| Fitur | Kontrak utama |
| --- | --- |
| Shell | `data-app-shell`, `data-sidebar-toggle/close/overlay/nav-link`; state `is-collapsed`, `is-mobile-open`; localStorage `kanmo-sidebar-collapsed`; breakpoint JS 1024px |
| Dashboard | `data-employee-search-form/input/results/loading/status`, `data-dashboard-statistics`, `data-dashboard-filters`, `data-department-filter-options`; ID dropdown dan `data-dropdown-toggle` tetap berpasangan |
| Filter dashboard | Checkbox dan label `data-{company,business-unit,department,pic,source}-filter-*`; `data-filter-clear`; query `company[]`, `business_unit[]`, `department[]`, `pic[]`, `sources[]`, `search`, pagination |
| AJAX dashboard | JSON `html`, `statisticsHtml`, `departmentOptionsHtml`, `selectedDepartments`, `total`; partial harus tetap membawa kelas admin setelah replacement |
| Modal dashboard | `data-employee-details-modal/content/button/close`, `data-employee-details-url`, `employee-details-title`; response `html`, `employee_name` |
| Modal laporan grup | `employee-details-modal`, `employee-details-modal-body/title`; tombol memakai **`data-details-url`**, bukan dataset dashboard; inline loader menerima HTML atau JSON |
| Isi modal | `data-employee-details-panel`, `data-details-search/filter/row/group/empty`, dataset status/search text, pressed state |
| Export | `data-employee-export-link/url`; parameter aktif diteruskan kecuali `page`, `partial`, `ajax` |
| Set PIC | `set-pic-page`, `data-endpoint`, `assign-pic-form`, `selected-employee-inputs`, `pic-employee-search`, seluruh ID filter/count/table; kelas checkbox adalah selector perilaku |
| Seleksi PIC | `.employee-checkbox`, `data-employee-id`, `select-all-employees`, hidden `employee_ids[]`, `pic_nip`, atribut `form=assign-pic-form`; Set JS bertahan lintas page/search |
| Import | `employee-excel-import-form`, `excel_file`, `data-import-submit`, `data-start-url/chunk-url/finish-url`, `employee-import-progress/text`, CSRF meta |
| Sinkronisasi | `synchronize-account-button/status`, start/chunk dataset, konfirmasi yang sudah ada, state disabled dan progress |
| HR list | `data-live-employee-filter`, `data-employee-search`, `data-pic-filter`, `data-employee-results/total/pagination`, `data-reset-employee-filter`, `data-live-search-status`; `pic` memakai ID pilihan listing |
| Reminder | `data-teams-reminder`, dataset email/name/nip/password/missing, `data-reminder-table-body`, `data-employee-row/row-number`; tombol menjadi `Opened`, baris pindah dan dinomori ulang |
| Employee/HR personal | Field names, `data-form-step`, `data-step-button`, progress/navigation/save attributes, `filepond:state-change`, existing-file metadata, copy-address, CSRF, method spoofing |

Tidak menekan tombol reminder selama discovery atau mengirim pesan melalui Teams.
Semua endpoint POST/PUT, nama form, validation, file limits, dan formula tetap.

## Bukti perlindungan dan batas verifikasi

`docs/admin-redesign/protected-files.sha256.json` merekam 56 file terlindungi.
`python docs/admin-redesign/discover.py --verify-protected` membandingkan byte saat ini
dengan snapshot tanpa memulai Laravel atau mengakses DB. Hash yang sama membuktikan
file sumber itu tidak berubah; belum membuktikan kesamaan visual/runtime.

Baseline visual serta perilaku matching viewport/data/state tetap syarat terpisah.
Lihat matriks capture dan gerbang kelanjutan pada `REDESIGN_PLAN.md`.
