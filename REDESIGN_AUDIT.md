# Kanmo Group — Audit Discovery Admin/OD

Tanggal: 2 Desember 2026. Jenis bukti: **pemeriksaan statis sumber**.
Belum ada screenshot, browser session, detector report, hasil pengukuran performa,
atau hasil pengujian interaksi. Temuan visual di bawah adalah indikasi kode,
bukan klaim observasi hasil render. Scope dan source commit ada di `REDESIGN_SCOPE.md`.

## Kesimpulan audit

Implementasi aktif mempunyai fondasi yang dapat dipertahankan: shell terpusat,
filter AJAX, partial Blade, status progress semantik, dan data KPI dari backend.
Namun CSS admin dan form bercampur, dashboard menyembunyikan sebagian informasi
penting yang sudah tersedia, dan gaya kontrol/tabel/modal belum konsisten.
**Prioritas pertama adalah isolasi dan ketepatan informasi, kemudian kepadatan UI.**

Belum diberikan skor /20: empat dimensi memerlukan pemeriksaan browser agar angka
tidak memberi kesan kelulusan aksesibilitas/responsivitas yang belum dibuktikan.

| Dimensi Impeccable | Status bukti | Hasil statis |
| --- | --- | --- |
| Accessibility | Belum dinilai penuh | Label/live region/progressbar tersedia; focus management dialog dan sidebar perlu pemeriksaan |
| Performance | Belum diukur | Semua modul dimuat lewat app.js; animasi width/margin dan backdrop blur ditemukan |
| Theming | Temuan statis terkonfirmasi | Token shell global, override `!important`, kelas bersama, warna hardcoded |
| Responsive | Belum dirender | Breakpoint shell tersedia; tabel lebar dan dropdown min-width perlu diuji |
| Implementation integrity | Temuan statis terkonfirmasi | Scope CSS bercampur, heading berulang, dua kontrak modal berbeda |

Tidak ada P0 task blocker yang dibuktikan lewat runtime. Berikut 3 temuan P1,
5 temuan P2, dan 1 temuan P3; penomoran adalah prioritas untuk redesign,
bukan hasil sertifikasi WCAG.

## Temuan prioritas

### A01 — P1: Global CSS menjadi jalur kebocoran perubahan admin ke form

Lokasi: `resources/css/sidebar-shell.css:1`, `:20`, `:272` dan seterusnya;
`resources/css/app.css:3`; `components/layout.blade.php`.

`sidebar-shell.css` menetapkan `:root`, `body`, `.kanmo-card`,
`.kanmo-card-interactive:hover`, `.kanmo-form-section`, `.kanmo-form-section-header`,
`.kanmo-section-icon` dan `[data-employee-form] > aside` secara global.
Sebagian override memakai `!important`. File ini dimuat pada layout yang juga dipakai
form dan login. Mengubah atau menghapusnya dapat mengubah form meski Blade form tetap.

Tindakan: pertahankan seluruh baseline lama; layer admin baru harus opt-in,
scoped, dan memakai kelas sendiri. Jangan memperbaiki aturan global tersebut sebagai
bagian redesign. Verifikasi computed styles protected pages sebelum/sesudah.
Panduan tahap berikutnya: Impeccable `extract`/`harden` dalam batas admin.

### A02 — P1: KPI aktif tidak menampilkan completed/incomplete employee secara lengkap

Lokasi: `components/dashboard/statistics.blade.php`, `progress.blade.php`;
`DashboardController.php:345-529` dan `:581-619` (baca saja).

Komponen statistics aktif memakai `x-dashboard.progress`; lima card lama dikomentari.
Progress aktif hanya menampilkan total employee dan field completion percentage.
Backend sudah menyediakan `fullyCompleteEmployees`, `fullyIncompleteEmployees`,
`fullCompletionPercentage`, serta pembilang/penyebut field; tidak perlu endpoint baru.

Tindakan: tampilkan empat nilai inti dari backend, bedakan jumlah orang yang seluruh
data wajibnya lengkap dari persentase slot field yang terisi. Jangan mengaktifkan card
lama begitu saja: `completedEmployees` di card lama adalah kelengkapan **employee data**,
bukan kelengkapan gabungan HR + employee. Panduan: Impeccable `clarify`/`layout`.

### A03 — P1: Fokus dialog belum dikelola lengkap pada sumber JS

Lokasi: `resources/js/employee-details-modal.js`, inline script
`pages/progress-report-employees.blade.php:574` dan seterusnya.

Modal dashboard mengingat dan mengembalikan fokus, serta menutup dengan Escape,
tetapi source tidak menunjukkan pemindahan fokus masuk atau focus trap/inert background.
Implementasi laporan grup terpisah dan tidak menunjukkan pengembalian fokus tersebut.
Keyboard bisa kehilangan konteks bila fokus tetap pada halaman belakang; perlu dibuktikan
di browser. Referensi pemeriksaan: WCAG 2.4.3 dan 2.4.7, tanpa menyatakan audit AA lulus/gagal.

Tindakan: saat pilot, pertahankan selector dan request behavior; periksa focus entry,
Tab/Shift+Tab, Escape, close button, backdrop, dan focus return. Jika perlu perbaikan,
batasi pada modal admin. Jangan menggabungkan dua implementasi tanpa contract regression.
Panduan: Impeccable `harden`.

### A04 — P2: Dashboard typo dan judul berulang

Lokasi: `pages/dashboard.blade.php:2`, `components/app-shell.blade.php:18-49`.

Title saat ini `Employee Completion Dashboarsddsd`; shell mengulang title di topbar dan
page head. Ini menambah noise sebelum informasi operasional.
Tindakan pilot: satu judul utama `Employee Completion Dashboard`, subtitle ringkas,
tanpa menghapus semantik heading atau mengubah halaman nonpilot.
Panduan: Impeccable `distill`/`clarify`.

### A05 — P2: Filter netral memakai perlakuan primary action

Lokasi: `components/dashboard/company-filter.blade.php`.

Kelima trigger Source/Company/Division/Department/PIC memakai `kanmo-btn-primary`.
Style global tombol tersebut memuat orange surface, shadow berwarna, dan minimum tinggi 44px.
Semuanya bersaing dengan tindakan utama. Container juga memakai `ml-7 gap-4 p-4`.

Tindakan: trigger admin netral dengan count terpilih, padding konsisten, dan focus jelas;
pertahankan seluruh dropdown ID/data attributes, reset, dependent department replacement,
dan filter array URL. Jangan mengganti `kanmo-btn-primary` global.
Panduan: Impeccable `quieter`/`layout`.

### A06 — P2: Tabel dashboard memaksa lebar dan dekorasi sel yang besar

Lokasi: `components/dashboard/table-results.blade.php:62` dan seterusnya.

Tabel mempunyai `min-w-[1900px]` dengan 9 kolom; banyak minimum kolom 230–275px,
avatar PIC, badge nomor/NIP, serta panel gradient dan badge di dalam overall completion.
Scroll horizontal sudah disediakan, jadi lebar tersebut bukan bukti page overflow.
Namun kombinasi minimum width dan dekorasi membatasi data yang dapat dipindai sekaligus.

Tindakan: pertahankan 9 kolom, precision, label status, pembilang/penyebut, dan detail;
kurangi padding/elemen dekoratif, gunakan tabular numerals, dan scroll container lokal.
Jangan menyembunyikan kolom di mobile. Ukur clipping dropdown dan focus ring.
Panduan: Impeccable `layout`/`typeset`/`adapt`.

### A07 — P2: Shell dan laporan memakai vocabulary visual campuran

Lokasi: `sidebar-shell.css:34-130`, `:197-214`, `components/sidebar.blade.php`;
`pages/progress-report*.blade.php`; `hr-form/index.blade.php:5-15`.

Sidebar memakai warm orange canvas, gradient active state dan colored shadow;
topbar memakai blur. Sidebar section label memakai uppercase tracking dan weight 800.
Ikon laporan adalah filled SVG hitam dengan viewBox berbeda, sedangkan ikon lain outline.
Laporan mengulang status-colored pills, font-bold/extrabold, dan rounded panels.

Tindakan: permukaan netral, active state tipis, satu outline icon vocabulary 20px,
Inter 400/500/600, satu skala spacing 4px. Warna status tetap memiliki arti dan label teks.
Jangan mengganti brand logo atau menambah gambar dekoratif.
Panduan: Impeccable `quieter`/`typeset`; Unslop spacing → color → icons → type.

### A08 — P2: Responsive control dan motion perlu verifikasi khusus

Lokasi: `company-filter.blade.php` (`min-w-72`/`min-w-80`),
`dashboard/progress.blade.php` (outer flex tanpa wrapping dan `transition-all`),
`pages/employee-import.blade.php:35` (header flex dengan tombol panjang),
`sidebar-shell.css` (animasi width/margin-left), `sidebar-navigation.js`.

Potensi masalah pada mobile/tablet: dropdown 320px ditambah gutter, panel progress tidak
menumpuk, tombol sinkronisasi panjang, dan layout shift saat collapse. Shell mempunyai
breakpoint 1024px dan Escape/overlay closing; source toggle belum menyinkronkan
`aria-expanded`/`aria-controls`. Jangan menyatakan ukuran gagal sebelum render.

Tindakan: uji 390, 768, 1366, 1920px; scrolling tabel tetap lokal; state collapsed/mobile
tetap selaras dengan JS. Batasi perubahan motion ke admin, jangan mengganti reduced-motion
global lama. Panduan: Impeccable `adapt`/`harden`/`animate`.

### A09 — P3: Detail copy dan badges menambah beban pindai

Lokasi: `dashboard/table.blade.php`, `dashboard/table-results.blade.php`,
`hr-form/index.blade.php`, `pages/progress-report-source-not-completed.blade.php`.

Ada eyebrow uppercase pada modal, badge/count ornamental, dan campuran copy Indonesia/Inggris.
Reminder juga memuat copy musiman di script. Tindakan: rapikan label admin yang jelas tanpa
mengubah fakta, validation, isi form, atau teks pesan eksternal secara diam-diam.
Copy reminder adalah kontrak perilaku yang tetap sampai ada permintaan terpisah.
Panduan: Impeccable `clarify`, lalu `polish`.

## Kebenaran data yang harus dijaga

| Nilai | Makna berdasarkan backend saat ini |
| --- | --- |
| `totalEmployees` | Jumlah employee aktif pada filter statistik; jangan diberi label seluruh record tanpa konteks |
| `fullyCompleteEmployees` | Memenuhi scope `hrComplete()` dan `employeeDataComplete()` |
| `fullyIncompleteEmployees` | Total dikurangi fully complete, minimum 0 |
| `fullCompletionPercentage` | Fully complete / total employee × 100, 2 desimal, 0 bila total 0 |
| `fieldCompletionPercentage` | Filled required fields / total required field slots × 100, 2 desimal |
| `filledProfileFields`, `totalProfileFields` | Pembilang/penyebut gabungan unique required fields HR + employee |
| `incompleteProfileFields` | Slot yang belum terisi; berbeda dari jumlah employee incomplete |
| `completedEmployees`, `completionPercentage` | Kelengkapan employee data saja; bukan fully complete gabungan |

Search nama/NIP hanya memengaruhi tabel; statistik dihitung sebelum search.
Tabel memakai `EmployeeDashboardFilters::apply`, sedangkan statistik membangun query
sendiri dan memakai `active = 1`. Jangan menyamakan result count dan KPI melalui frontend.
Perbedaan query/sentinel/filter alias yang sudah ada perlu dicatat pada baseline,
bukan diperbaiki dengan modifikasi controller dalam redesign.

Status row dashboard mempertahankan thresholds 100, 75, 40, dan default; laporan
mempunyai mapping lokalnya sendiri. Pertahankan masing-masing, precision dan angka asli.
Clamp progress hanya memengaruhi presentasi yang memang sudah melakukan clamp.

## Pemeriksaan Unslop

- Spacing: terdapat gap/padding campuran dan nested total-employee card dalam progress section.
- Color: gradient/shadow orange pada shell dan overall completion; terlalu banyak primary filter.
- Icons: outline dan filled icon bercampur; jangan mengganti ikon dengan emoji.
- Copy: typo judul dan pengulangan heading terkonfirmasi.
- Type: weight 700–800, uppercase tracking, variasi tampilan angka.
- Layout: min-width tabel tinggi; reflow perlu screenshot, bukan dugaan kegagalan.
- Details: nomor/NIP/avatar/badge ornamental bersaing dengan nilai completion.
- Visuals: dashboard tidak memerlukan generated image atau hero pemasaran.
- Motion: `transition-all` dan animasi properti layout; kurangi hanya dalam admin.

Tidak ada bukti untuk menuduh fake metrics, testimoni palsu, robot/AI imagery,
purple hero, atau animasi loop dekoratif pada dashboard aktif. Spinner loading mempunyai
fungsi; bukan pola yang dihapus hanya demi memenuhi checklist anti-slop.

## Yang sudah baik dan perlu dipertahankan

- Blade partial yang sama dipakai untuk first render dan AJAX.
- AbortController dan debounce pada pencarian; status `aria-busy` dan live region.
- Progressbar sudah mempunyai label, minimum, maksimum, dan current value.
- Filter department mengikuti division; pagination membawa query string.
- Seleksi PIC dipertahankan lewat Set JS dan hidden inputs; header checkbox punya indeterminate state.
- Modal mendukung Escape, request cancellation, dan filtering detail.
- Import chunk mempunyai pengecekan progress yang tidak bergerak dan state tombol disabled.
- Form employee/HR personal berbagi component dan mempunyai existing-file metadata.

## Kesiapan pengujian dan baseline

Belum ditemukan committed screenshot/golden atau konfigurasi Playwright milik aplikasi
pada pencarian di luar vendor/node_modules. Skill membawa tooling screenshot, tetapi
belum digunakan pada data aktif. `public/hot` menunjuk Vite localhost; itu bukan bukti
server aplikasi aktif, akun uji tersedia, atau DB aman untuk pengujian.

`phpunit.xml` mengatur APP_ENV testing tetapi koneksi SQLite in-memory masih dikomentari.
Beberapa feature test memakai RefreshDatabase; APP_ENV testing sendiri tidak mengisolasi DB.
Karena itu `php artisan test` tidak dijalankan terhadap konfigurasi DB yang belum diverifikasi.
Build, PHPUnit, browser automation, kontrast pixel, viewport, dan regresi form belum dijalankan.

Data pada reminder mencakup atribut identitas dan password; jangan memasukkan HTML mentah,
HAR, trace, atau screenshot tak tersanitasi ke artefak bersama maupun layanan desain.
Tidak ada nilai data karyawan yang disalin ke dokumen audit ini.

## Urutan rekomendasi

1. Lengkapi baseline aman dan konfigurasi test DB terpisah.
2. Impeccable `extract`/`harden`: isolasi dan kontrak UI admin.
3. Impeccable `clarify`/`layout`: KPI akurat, heading tunggal, tabel padat.
4. Impeccable `quieter`/`typeset`: kontrol netral dan hierarki konsisten.
5. Impeccable `adapt`/`harden`: viewport, keyboard, AJAX dan protected form island.
6. Unslop review dalam batas brief; Impeccable `polish` sebagai pass terakhir pilot.

Pilot harus berhenti untuk persetujuan visual pengguna sebelum rollout halaman lain.
