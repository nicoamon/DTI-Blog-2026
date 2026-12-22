<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** B7 + BLC3 (23 Des 2026): hospital articles brought up to date with Permenkes 6/2026 and SE RS.01.04/D/8399/2026.
 *  Input: vault DTI/Sprint-2026-12-18, "Daftar-Pembaruan-Artikel-Lama-2026-12-23" (B7) and the reviewed drafts
 *  draf-pembaruan/5219-….md (P1-P6) and 5605-….md (P1-P4), copied from there; after review only 5219 P5
 *  differs ("Sejak" -> "Mulai 1 Januari 2027").
 *  post_content changes by exact string replacement. Title, slug, H1, headings and links are never touched.
 *  EXCEPTION to "meta stays": 5172 also gets a new rank_math_description and post_excerpt, a correction of fact (both said
 *  "wajib diselenggarakan sesuai Permenkes 82/2013", which is repealed). SEO title untouched.
 *  GROUPS, earliest date on prod (a `prod` write before that date is skipped; dry, staging and rollback are not limited):
 *    g1  now         5867, 5803, 5651, 5219 (not in any BLE evaluation in docs/roadmap.md)
 *    g1b now, but ONLY after the DHealth team confirms: 5605. The post calls DHealth "siap SATUSEHAT"; the new checklist lets
 *        readers test that claim against 6 modules and 10 resources (above all Specimen, ImagingStudy, MedicationDispense).
 *        The script cannot check that, so a `prod` write needs an explicit only=.
 *    g2  2027-01-01  5172, 5315 (BLE6, internal DHealth links, is evaluated until 31 Des)
 *  SOURCES (read in full text 23 Des 2026, jdih.kemkes.go.id/storage/documents/pdfs/):
 *    2026permenkes006.pdf: Pasal 74 (1) "Setiap Rumah Sakit wajib melakukan pencatatan dan pelaporan terhadap semua kegiatan
 *      penyelenggaraan Rumah Sakit dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan
 *      Nasional." Pasal 84 h repeals Permenkes 82/2013; Pasal 85 + closing page: in force 12 Juni 2026. It names SIMRS nowhere
 *      else and no number of modules. Pasal 83 a: hospitals adjust within "paling lama 2 (dua) tahun" of promulgation.
 *    2022permenkes024.pdf: Pasal 3 (1) every fasyankes "wajib menyelenggarakan Rekam Medis Elektronik"; no number of modules.
 *    2013permenkes082.pdf (repealed): Pasal 1 (2) definition, Pasal 3 (1) duty to run SIMRS, Pasal 6 (1) three-part architecture.
 *      Its recital a says UU 44/2009 already required a SIMRS, so "pertama kali diatur" and "istilah … sejak Permenkes 82/2013"
 *      in the B7 proposal (5803, 5867) are NOT used.
 *    SE RS.01.04/D/8399/2026 (copy at pormiki.or.id, BSrE signature valid): addressed to hospitals, not clinics; 2.a six modules
 *      and ten resources that must be integrated with SATUSEHAT; 6.c in force 1 Januari 2027. The six modules are the ones whose
 *      data goes to SATUSEHAT, NOT a minimum number of SIMRS modules (correction from amon-dti-marketing).
 *  SCOPE (every text change is in $posts):
 *    5219 P1-P6 and 5605 P1-P4: as in the drafts (P5: see above); 5605 also "harus" -> "sebaiknya terkirim mendekati waktu
 *      nyata" (advice, no rule says it)
 *    5867, 5803, 5651, 5172, 5315: "wajib menyelenggarakan SIMRS (82/2013)" -> Pasal 74 Permenkes 6/2026 + Permenkes 24/2022;
 *      definition and architecture from 82/2013 marked as repealed
 *    5172, 5315: FAQ gets one sentence on the Pasal 83 a adjustment period
 *    5651, 5315: one sentence on SE 8399/2026, no link (the link to article J1 follows once J1 is live)
 *    beyond the sentences quoted in B7, same error in the same post: 5867 snippet box, HIS table cell and last FAQ; 5651 first
 *      FAQ; 5172 "kewajiban ini berlaku untuk semua rumah sakit" and "memenuhi standar minimal"
 *  RULES: every old text must be there exactly once, or its new text must be there already; otherwise the whole post is left
 *  alone (the changes of one post refer to each other). The slug must match: on staging 5867 and 5803 are not these articles.
 *  A FAQ stored as JSON (ld+json or a Rank Math FAQ block) must stay valid and equal to the visible answer; on 23 Des none
 *  of the seven posts has one.
 *  BACKUP: old values in meta _dti_prev_simrs_content, _dti_prev_simrs_description and _dti_prev_simrs_excerpt (5172), taken
 *  before the first write. ROLLBACK restores them and removes the backup meta, but only if the post still holds exactly what this script wrote; if it was edited since, the post is refused (fix
 *  by hand or use the WP revision). wp_update_post bumps post_modified; rollback does not restore the date.
 *  Back up the DB before a `prod` run (not done by this script).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=g1|g1b|g2|<id>[,…]] | rollback [dry] [only=…]
 *    (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$only = array_values(preg_grep('/^only=/', $args ?? []));
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod'], $only);
if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, prod, only=g1|g1b|g2|<id>[,…].');
if ($prod && !$dry && !$rollback && !$only) WP_CLI::error('A `prod` write needs only= (5605 = g1b waits for the DHealth team, see the header) — nothing written.');
if (count($only) > 1) WP_CLI::error('Pass only= once (comma-separated) — nothing written.');
// Staging (dti.amon.id) only unless `prod` is passed. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaKey = '_dti_prev_simrs_content';
$posts = [ // id => [group, slug, [[old, new], …]]
  5867 => ['g1', 'aplikasi-manajemen-rumah-sakit-simrs-his-erp', [
    ['SIMRS wajib dimiliki setiap rumah sakit, sedangkan ERP baru diperlukan',
     'SIMRS dibutuhkan setiap rumah sakit untuk memenuhi kewajiban pencatatan, pelaporan, dan rekam medis elektronik, sedangkan ERP baru diperlukan'],
    ['Di Indonesia, SIMRS adalah istilah regulasi. Permenkes Nomor 82 Tahun 2013 mewajibkan setiap rumah sakit menyelenggarakan Sistem Informasi Manajemen Rumah Sakit.',
     'Di Indonesia, SIMRS adalah istilah regulasi, antara lain dipakai Permenkes Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit. Permenkes itu sudah dicabut Permenkes Nomor 6 Tahun 2026 tentang Rumah Sakit. Pasal 74 aturan baru ini mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional.'],
    ['<td>Wajib berdasarkan Permenkes 82/2013</td>',
     '<td>Pencatatan dan pelaporan: Permenkes 6/2026 Pasal 74. Rekam medis elektronik: Permenkes 24/2022</td>'],
    ['<td>Tunduk pada kewajiban SIMRS bila dipakai di rumah sakit Indonesia</td>',
     '<td>Sama dengan SIMRS bila dipakai di rumah sakit Indonesia</td>'],
    ['Kewajiban yang berlaku adalah menyelenggarakan SIMRS sesuai Permenkes 82/2013 dan rekam medis elektronik sesuai Permenkes 24/2022.',
     'Kewajiban yang berlaku adalah pencatatan dan pelaporan dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional (Permenkes 6/2026 Pasal 74) dan rekam medis elektronik (Permenkes 24/2022).'],
    ['<p>SIMRS, karena sistem ini wajib dan menjadi sumber data pelayanan serta klaim.',
     '<p>SIMRS, karena sistem ini dipakai untuk memenuhi kewajiban rekam medis elektronik dan menjadi sumber data pelayanan serta klaim.'],
  ]],
  5803 => ['g1', 'fungsi-simrs-operasional-rumah-sakit-modern', [
    ['<p>Permenkes 82 Tahun 2013 mendefinisikan Sistem Informasi Manajemen Rumah Sakit sebagai',
     '<p>Permenkes 82 Tahun 2013, yang sudah dicabut Permenkes 6 Tahun 2026, dulu mendefinisikan Sistem Informasi Manajemen Rumah Sakit sebagai'],
    ['<p>Kewajiban menyelenggarakan SIMRS sudah ada sejak Permenkes 82/2013. Saat ini dorongannya makin kuat karena',
     '<p>Secara praktis, ya. Kewajiban menyelenggarakan SIMRS dulu diatur Permenkes 82/2013, yang sudah dicabut Permenkes 6/2026. Pasal 74 Permenkes 6/2026 mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional. Dorongan memakai SIMRS juga datang dari rekam medis, karena'],
  ]],
  5651 => ['g1', 'modul-simrs-terintegrasi-manfaat-cara-memilih', [
    ['<p>Permenkes Nomor 82 Tahun 2013 mewajibkan setiap rumah sakit menyelenggarakan SIMRS. Permenkes Nomor 24 Tahun 2022 kemudian menetapkan rekam medis elektronik sebagai kewajiban. Dua aturan itu tidak menyebut jumlah modul minimal. Yang dinilai',
     '<p>Permenkes Nomor 6 Tahun 2026 tentang Rumah Sakit, yang mencabut Permenkes Nomor 82 Tahun 2013 tentang SIMRS, mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional (Pasal 74). Permenkes Nomor 24 Tahun 2022 menetapkan rekam medis elektronik sebagai kewajiban. Dua aturan itu tidak menyebut jumlah modul minimal. Untuk rumah sakit, Surat Edaran Dirjen Kesehatan Lanjutan Nomor RS.01.04/D/8399/2026 mewajibkan enam modul terintegrasi dengan SATUSEHAT mulai 1 Januari 2027. Yang dinilai'],
    ['Regulasi mewajibkan SIMRS dan rekam medis elektronik, tetapi implementasi bertahap lazim dilakukan.',
     'Regulasi mewajibkan rekam medis elektronik (Permenkes 24/2022) serta pencatatan dan pelaporan kegiatan rumah sakit dalam Sistem Informasi Kesehatan (Permenkes 6/2026 Pasal 74), tetapi implementasi bertahap lazim dilakukan.'],
  ]],
  5219 => ['g1', 'kesiapan-satusehat-rumah-sakit-checklist-fhir-integrasi', [
    ['menjadi "seberapa lengkap dan berkualitas data yang dikirimkan".</p>

<p>Kewajiban ini bertumpuk dengan',
     'menjadi "seberapa lengkap dan berkualitas data yang dikirimkan".</p>

<p>Pergeseran itu kini tertulis dengan tenggat baru. Surat Edaran Direktur Jenderal Kesehatan Lanjutan Nomor RS.01.04/D/8399/2026 berlaku efektif 1 Januari 2027 untuk seluruh rumah sakit, setelah masa peralihan sampai 31 Desember 2026. Surat itu mewajibkan enam modul SIMRS (pendaftaran, rawat jalan, rawat inap, IGD, apotek/obat, dan pelayanan penunjang) serta sepuluh resource FHIR terintegrasi dengan SatuSehat. Keberhasilan pengiriman wajib mencapai 100% dari data yang memenuhi kriteria, dan rumah sakit wajib memastikan data RME yang dipakai untuk klaim JKN di E-Klaim sesuai dengan data yang dikirim ke SatuSehat, juga 100%.</p>

<p>Kewajiban ini bertumpuk dengan'],
    ['<p>SatuSehat menggunakan standar HL7 FHIR R4. Anda tidak perlu menghafal seluruh spesifikasinya; yang penting adalah memahami peran tiap resource dalam merepresentasikan satu episode pelayanan.</p>',
     '<p>SatuSehat menggunakan standar HL7 FHIR R4. Anda tidak perlu menghafal seluruh spesifikasinya; yang penting adalah memahami peran tiap resource dalam merepresentasikan satu episode pelayanan. Sepuluh resource yang diwajibkan SE RS.01.04/D/8399/2026 adalah Encounter, Condition, Observation, Procedure, MedicationRequest, MedicationDispense, ServiceRequest, Specimen, ImagingStudy, dan DiagnosticReport. Semuanya ada di tabel berikut, bersama resource pendukungnya.</p>'],
    ['<td>Menuntut integrasi LIS/RIS, bukan hanya modul inti SIMRS.</td></tr>
<tr><td>Composition</td>',
     '<td>Menuntut integrasi LIS/RIS, bukan hanya modul inti SIMRS.</td></tr>
<tr><td>ImagingStudy</td><td>Pemeriksaan radiologi</td><td>Termasuk sepuluh resource wajib SE RS.01.04/D/8399/2026; datanya biasanya berasal dari RIS/PACS.</td></tr>
<tr><td>Composition</td>'],
    ['Rumah sakit umumnya perlu menjalankan keduanya secara paralel.</p>',
     'Rumah sakit umumnya perlu menjalankan keduanya secara paralel. Mulai 1 Januari 2027 keduanya juga harus cocok: data pelayanan yang dipakai untuk klaim JKN di E-Klaim wajib sudah terdokumentasi di RME dan terkirim ke SatuSehat, dengan tingkat kesesuaian dan validitas 100%.</p>'],
    ['dan beban pelaporan manualnya membengkak. Mulailah dari penilaian kesenjangan',
     'dan beban pelaporan manualnya membengkak. Mulai 1 Januari 2027, SE RS.01.04/D/8399/2026 juga menyebut pembinaan, pengawasan, dan tindak lanjut, termasuk sanksi administratif dan rekomendasi terkait status akreditasi, bagi rumah sakit yang tidak memenuhi ketentuan angka 1 sampai 3: kelengkapan RME, integrasi data ke SatuSehat, dan pemanfaatan data SatuSehat. Mulailah dari penilaian kesenjangan'],
    ['<p>Kewajiban ini bertumpuk dengan Permenkes Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit, yang mengharuskan setiap rumah sakit menyelenggarakan SIMRS.',
     '<p>Kewajiban ini bertumpuk dengan Permenkes Nomor 6 Tahun 2026 tentang Rumah Sakit. Pasal 74 mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional. Permenkes ini juga mencabut Permenkes Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit.'],
  ]],
  5605 => ['g1b', 'simrs-siap-satusehat-fhir-r4-audit-kesiapan', [
    ['Undang-Undang Nomor 17 Tahun 2023 tentang Kesehatan beserta aturan pelaksananya mempertegas kedudukan sistem informasi kesehatan nasional dan pertukaran data antar-fasilitas.',
     'Undang-Undang Nomor 17 Tahun 2023 tentang Kesehatan beserta aturan pelaksananya, antara lain Peraturan Pemerintah Nomor 28 Tahun 2024, mempertegas kedudukan sistem informasi kesehatan nasional dan pertukaran data antar-fasilitas.'],
    ['diperbarui secara berkala.</p>

<h2>SIMRS siap SATUSEHAT: standar teknis FHIR R4 yang harus dipenuhi</h2>',
     'diperbarui secara berkala.</p>
<p>Untuk rumah sakit, kini ada ketentuan yang lebih rinci. Surat Edaran Direktur Jenderal Kesehatan Lanjutan Nomor RS.01.04/D/8399/2026, yang ditetapkan 4 Desember 2026, berlaku efektif 1 Januari 2027 setelah masa peralihan sampai 31 Desember 2026. Surat itu ditujukan kepada dinas kesehatan dan seluruh rumah sakit: RS Kementerian Kesehatan, RS TNI/Polri, RSUD, dan RS swasta/yayasan. Isinya menetapkan enam modul dan sepuluh resource yang wajib terintegrasi dengan SATUSEHAT, mewajibkan keberhasilan pengiriman mencapai 100% dari data yang memenuhi kriteria, dan mewajibkan rumah sakit memastikan data RME yang dipakai untuk klaim JKN di E-Klaim sesuai dengan data yang dikirim ke SATUSEHAT, juga 100%. Terhadap rumah sakit yang tidak memenuhi angka 1 sampai 3 SE, dilakukan pembinaan, pengawasan, dan tindak lanjut sesuai peraturan perundang-undangan, termasuk sanksi administratif dan rekomendasi terkait status akreditasi. Butir modul, pengiriman, ketepatan waktu, dan E-Klaim pada checklist di bawah mengacu pada surat edaran ini.</p>

<h2>SIMRS siap SATUSEHAT: standar teknis FHIR R4 yang harus dipenuhi</h2>'],
    ['<li><strong>Cakupan resource FHIR.</strong> Apakah SIMRS mengirim Encounter, Condition, Observation, Procedure, dan resource obat—bukan hanya pendaftaran pasien?</li>',
     '<li><strong>Cakupan modul dan resource FHIR.</strong> SE RS.01.04/D/8399/2026 mewajibkan enam modul terintegrasi: pendaftaran, rawat jalan, rawat inap, IGD, apotek/obat, dan pelayanan penunjang. Resource yang wajib ada sepuluh: kunjungan (Encounter), diagnosis (Condition), observasi (Observation), tindakan (Procedure), peresepan (MedicationRequest), obat diambil (MedicationDispense), permintaan layanan (ServiceRequest), spesimen laboratorium (Specimen), radiologi (ImagingStudy), dan laporan diagnosis (DiagnosticReport). Periksa apakah SIMRS Anda mengirim kesepuluhnya, tidak berhenti di pendaftaran pasien.</li>'],
    ['<li><strong>Penanganan kegagalan.</strong> Ada antrean kirim-ulang, log per transaksi, dan dasbor untuk melihat data yang gagal terkirim beserta alasannya.</li>
<li><strong>Ketepatan waktu.</strong> Data terkirim mendekati waktu nyata, bukan batch harian yang menumpuk.</li>',
     '<li><strong>Penanganan kegagalan.</strong> Ada antrean kirim-ulang, log per transaksi, dan dasbor untuk melihat data yang gagal terkirim beserta alasannya. SE mewajibkan 100% data yang memenuhi kriteria berhasil terkirim, jadi setiap transaksi yang gagal perlu bisa ditelusuri dan dikirim ulang.</li>
<li><strong>Ketepatan waktu.</strong> SE mewajibkan pelayanan didokumentasikan di RME paling lambat pada hari yang sama. Dokter penanggung jawab pelayanan (DPJP) wajib memastikan RME lengkap paling lambat 1 x 24 jam setelah pelayanan rawat jalan dan IGD selesai, atau 2 x 24 jam setelah pasien rawat inap pulang. Untuk pengirimannya, kami menyarankan data terkirim ke SATUSEHAT mendekati waktu nyata, bukan batch harian yang menumpuk.</li>
<li><strong>Kesesuaian dengan E-Klaim.</strong> Data yang dipakai untuk klaim JKN di aplikasi E-Klaim wajib sudah terdokumentasi di RME dan terkirim ke SATUSEHAT, dengan tingkat kesesuaian dan validitas 100%. Uji dengan mencocokkan sampel klaim bulan lalu terhadap data yang tercatat di SATUSEHAT.</li>'],
    ['harus terkirim mendekati waktu nyata',
     'sebaiknya terkirim mendekati waktu nyata'],
  ]],
  5172 => ['g2', 'simrs-adalah-pengertian-fungsi-operasional-rumah-sakit', [
    ['Berdasarkan Permenkes Nomor 82 Tahun 2013, setiap rumah sakit wajib menyelenggarakan SIMRS untuk mendukung pengambilan keputusan, efisiensi operasional, serta pelaporan kepada Kementerian Kesehatan secara akurat dan tepat waktu.',
     'Permenkes Nomor 6 Tahun 2026 (Pasal 74) mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional, sedangkan Permenkes Nomor 24 Tahun 2022 mewajibkan rekam medis elektronik. SIMRS dipakai untuk memenuhi kedua kewajiban itu, serta mendukung pengambilan keputusan dan efisiensi operasional.'],
    ['Definisi resminya tercantum dalam Peraturan Menteri Kesehatan Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit: sistem',
     'Definisinya dulu dirumuskan dalam Peraturan Menteri Kesehatan Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit, yang sudah dicabut Permenkes Nomor 6 Tahun 2026: sistem'],
    ['kewajiban ini berlaku untuk semua rumah sakit, tanpa memandang kelas maupun status kepemilikan.',
     'kewajiban pencatatan dan pelaporan dalam Pasal 74 Permenkes 6/2026 berlaku untuk semua rumah sakit, tanpa memandang kelas maupun status kepemilikan.'],
    ['<p>Permenkes 82/2013 juga menetapkan arsitektur minimal SIMRS dalam tiga lapisan:',
     '<p>Permenkes 82/2013 dulu juga menetapkan arsitektur minimal SIMRS dalam tiga lapisan:'],
    ['selama sistemnya memenuhi standar minimal dan sanggup menghasilkan keluaran pelaporan yang dipersyaratkan.',
     'selama sistemnya sanggup menghasilkan keluaran pelaporan yang dipersyaratkan.'],
    ['<p>Ya. Permenkes Nomor 82 Tahun 2013 menyatakan setiap rumah sakit wajib menyelenggarakan Sistem Informasi Manajemen Rumah Sakit. Kewajiban ini berlaku bagi rumah sakit pemerintah maupun swasta; yang berbeda hanya kompleksitas modulnya, menyesuaikan kelas dan cakupan layanan masing-masing.</p>',
     '<p>Secara praktis, ya. Permenkes Nomor 82 Tahun 2013, yang dulu mewajibkan SIMRS, sudah dicabut Permenkes Nomor 6 Tahun 2026. Pasal 74 aturan baru ini mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional. Kewajiban ini berlaku bagi rumah sakit pemerintah maupun swasta; yang berbeda hanya kompleksitas modulnya, menyesuaikan kelas dan cakupan layanan masing-masing. Permenkes 6/2026 memberi rumah sakit waktu penyesuaian paling lama 2 tahun sejak diundangkan pada 12 Juni 2026 (Pasal 83 huruf a).</p>'],
  ]],
  5315 => ['g2', 'aplikasi-simrs-fitur-cara-memilih-rumah-sakit', [
    ['<p>Permenkes No. 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit menetapkan bahwa setiap rumah sakit wajib menyelenggarakan SIMRS, dengan arsitektur yang mencakup kegiatan pelayanan utama, administrasi dan manajemen, serta fungsi komunikasi dan kolaborasi. Ketentuan ini kemudian diperkuat oleh Permenkes No. 24 Tahun 2022 tentang Rekam Medis, yang mewajibkan',
     '<p>Permenkes No. 6 Tahun 2026 tentang Rumah Sakit mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional (Pasal 74). Permenkes ini juga mencabut Permenkes No. 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit, yang dulu mewajibkan SIMRS. Kewajiban lain datang dari Permenkes No. 24 Tahun 2022 tentang Rekam Medis, yang mewajibkan'],
    ['persiapan RME sesuai Permenkes 24/2022</a>.</p><p>Dari sisi pelindungan data,',
     'persiapan RME sesuai Permenkes 24/2022</a>. Untuk rumah sakit, Surat Edaran Dirjen Kesehatan Lanjutan Nomor RS.01.04/D/8399/2026 mewajibkan enam modul terintegrasi dengan SATUSEHAT mulai 1 Januari 2027.</p><p>Dari sisi pelindungan data,'],
    ['</strong> Ya. Permenkes No. 82 Tahun 2013 mewajibkan setiap rumah sakit menyelenggarakan SIMRS. Kewajiban ini diperkuat Permenkes No. 24 Tahun 2022 yang mengharuskan',
     '</strong> Secara praktis, ya. Permenkes No. 82 Tahun 2013, yang dulu mewajibkan SIMRS, sudah dicabut Permenkes No. 6 Tahun 2026. Pasal 74 aturan baru ini mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatan penyelenggaraannya dalam Sistem Informasi Kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional. Permenkes ini memberi rumah sakit waktu penyesuaian paling lama 2 tahun sejak diundangkan pada 12 Juni 2026 (Pasal 83 huruf a). Rumah sakit juga terikat Permenkes No. 24 Tahun 2022, yang mengharuskan'],
  ]],
];
// Whole-value replacements outside post_content (exception to "meta stays", see SCOPE): id => [field => [old, new]].
$oldDesc = 'SIMRS adalah sistem informasi manajemen rumah sakit yang wajib diselenggarakan sesuai Permenkes 82/2013. Pahami fungsi, modul, dan regulasinya.';
$newDesc = 'SIMRS adalah sistem informasi manajemen rumah sakit untuk pelayanan, pelaporan, dan RME. Pahami fungsi, modul, dan regulasinya (Permenkes 6/2026).';
$fields = [5172 => ['rank_math_description' => [$oldDesc, $newDesc], 'post_excerpt' => [$oldDesc, $newDesc]]];
$fieldKey = ['rank_math_description' => '_dti_prev_simrs_description', 'post_excerpt' => '_dti_prev_simrs_excerpt']; // backups
$earliest = ['g1' => '2026-12-23', 'g1b' => '2026-12-23', 'g2' => '2027-01-01']; // WIB
if ($only) {
  $want = array_map('trim', explode(',', strtolower(substr($only[0], 5))));
  $known = array_merge(array_keys($earliest), array_map('strval', array_keys($posts)));
  if ($bad = array_diff($want, $known)) WP_CLI::error("only=: unknown value(s) '" . implode("', '", $bad) . "' — nothing written. Allowed: " . implode(', ', $known));
  $posts = array_filter($posts, static fn($p, $id) => in_array($p[0], $want, true) || in_array((string) $id, $want, true), ARRAY_FILTER_USE_BOTH);
}

// Applies every change whose old text is there exactly once. Returns [content, changes made, messages], or null content
// when the post must not be written at all: an old text occurs more than once, or is gone while its new text is not there
// either (edited since). The changes of one post refer to each other, so a post gets all of them or none.
$apply = static function (string $c, array $changes): array {
  $done = []; $msg = [];
  foreach ($changes as $i => [$old, $new]) {
    $n = substr_count($c, $old);
    if ($n > 1) return [null, [], ['change ' . ($i + 1) . ": old text found $n times (need exactly 1)"]];
    if ($n === 0) {
      if (strpos($c, $new) === false) return [null, [], ['change ' . ($i + 1) . ': old text NOT found and new text not there either — edited since? check by hand']];
      $msg[] = 'change ' . ($i + 1) . ': already applied';
      continue;
    }
    $c = str_replace($old, $new, $c);
    $done[] = [$old, $new];
  }
  return [$c, $done, $msg];
};
// '' when every FAQ stored as JSON in $new is still valid, else the reason. $old gives the number of JSON scripts to expect.
$faqError = static function (string $old, string $new): string {
  $re = '~<script[^>]*application/ld\+json[^>]*>(.*?)</script>~si';
  preg_match_all($re, $new, $m);
  if (count($m[1]) !== preg_match_all($re, $old)) return 'number of ld+json scripts changed';
  foreach ($m[1] as $json) if (json_decode($json) === null) return 'ld+json is not valid JSON';
  foreach (parse_blocks($new) as $b) {
    if ($b['blockName'] !== 'rank-math/faq-block') continue;
    foreach ($b['attrs']['questions'] ?? [] as $q) if (strpos($b['innerHTML'], (string) ($q['content'] ?? '')) === false) return 'a Rank Math FAQ answer differs from the visible text';
  }
  return '';
};
$purge = static function (int $id): void {
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    else WP_CLI::log("$id: no WP-Optimize page cache to purge (or the purge failed) — check the public page");
  } else WP_CLI::log("$id: WP-Optimize page cache not active — nothing to purge");
};
$getField = static fn(int $id, string $f): string => $f === 'post_excerpt' ? get_post($id)->post_excerpt : (string) get_post_meta($id, $f, true);
// $new: field => value, always with post_content. Stops the run on failure; posts already logged as done stay written.
$write = static function (int $id, array $new) use ($getField): void {
  $post = ['ID' => $id, 'post_content' => wp_slash($new['post_content'])];
  if (isset($new['post_excerpt'])) $post['post_excerpt'] = wp_slash($new['post_excerpt']);
  $r = wp_update_post($post, true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — run stopped');
  if (isset($new['rank_math_description'])) update_post_meta($id, 'rank_math_description', wp_slash($new['rank_math_description']));
  clean_post_cache($id);
  foreach ($new as $f => $v) if (($f === 'post_content' ? get_post($id)->post_content : $getField($id, $f)) !== $v) WP_CLI::error("$id: stored $f differs from what was sent (a save filter?) — run stopped, check this post; the old value is in the backup meta unless this was a rollback, old content also in the WP revision");
};

$changed = 0;
foreach ($posts as $id => [$group, $slug, $changes]) {
  $p = get_post($id);
  if (!$p || $p->post_type !== 'post' || $p->post_name !== $slug) { WP_CLI::warning("$id missing or slug mismatch (" . ($p ? $p->post_name : 'no post') . ') — skipped'); continue; }
  $c = $p->post_content;

  $keys = array_intersect_key($fieldKey, $fields[$id] ?? []);

  if ($rollback) {
    $have = array_filter(['post_content' => $metaKey] + $keys, static fn($k) => metadata_exists('post', $id, $k));
    if (!$have) { WP_CLI::log("$id: no backup — nothing to roll back"); continue; }
    if (!isset($have['post_content'])) { WP_CLI::warning("$id: backup of post_content is missing — refused; restore by hand"); continue; }
    $prev = array_map(static fn($k) => (string) get_post_meta($id, $k, true), $have);
    $edited = $prev['post_content'] === '' || ($c !== $prev['post_content'] && $apply($prev['post_content'], $changes)[0] !== $c) ? ['post_content'] : [];
    foreach (array_diff_key($prev, ['post_content' => 1]) as $f => $v) if (!in_array($getField($id, $f), [$v, $fields[$id][$f][1]], true)) $edited[] = $f;
    if ($edited) { WP_CLI::warning("$id: " . implode(', ', $edited) . ' edited after this script wrote it (or the backup is empty) — refused; undo by hand or restore the WP revision'); continue; }
    if (!$dry) {
      $write($id, $prev);
      $purge($id);
      foreach ($have as $k) delete_post_meta($id, $k); // backup consumed: a later run takes a fresh one
    }
    $changed++;
    WP_CLI::success(($dry ? '[dry] ' : '') . "$id rolled back to the backup (" . implode(', ', array_keys($prev)) . ')');
    continue;
  }

  if ($p->post_status !== 'publish') { WP_CLI::warning("$id is {$p->post_status}, not published — skipped"); continue; }
  [$out, $done, $msg] = $apply($c, $changes);
  foreach ($msg as $m) strpos($m, 'already applied') !== false ? WP_CLI::log("$id: $m") : WP_CLI::warning("$id: $m");
  if ($out === null) { WP_CLI::warning("$id: a change does not fit the stored text — nothing written for this post"); continue; }
  if ($err = $faqError($c, $out)) { WP_CLI::warning("$id: $err — nothing written for this post"); continue; }
  $new = ['post_content' => $out];
  foreach ($fields[$id] ?? [] as $f => [$old, $val]) {
    $cur = $getField($id, $f);
    if ($cur === $val) { WP_CLI::log("$id: $f already applied"); continue; }
    if ($cur !== $old) { WP_CLI::warning("$id: $f is neither the old nor the new text — edited since? nothing written for this post"); continue 2; }
    $new[$f] = $val;
    $done[] = ["[$f] $old", "[$f] $val"];
  }
  if (!$done) { WP_CLI::log("$id: nothing to change"); continue; }
  if (wp_date('Y-m-d', null, new DateTimeZone('Asia/Jakarta')) < $earliest[$group]) {
    if ($dry) WP_CLI::log("$id: date gate: a `prod` write today would skip this post (group $group, from {$earliest[$group]})");
    elseif ($prod) { WP_CLI::warning("$id: group $group goes live on {$earliest[$group]} at the earliest (evaluation window) — skipped"); continue; }
  }
  if (!$dry) {
    // An existing backup is the older original (a previous interrupted run): keep it.
    foreach (['post_content' => $metaKey] + $keys as $f => $k) {
      $v = $f === 'post_content' ? $c : $getField($id, $f);
      if (!metadata_exists('post', $id, $k) && !add_post_meta($id, $k, wp_slash($v), true)) WP_CLI::error("$id: backup meta $k could not be written — run stopped, this post not changed");
      if (get_post_meta($id, $k, true) === '') WP_CLI::error("$id: backup meta $k is empty — run stopped, this post not changed");
    }
    $write($id, $new);
    $purge($id);
  }
  $changed++;
  foreach ($done as [$old, $new]) WP_CLI::log("$id\n  - $old\n  + $new");
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id ($group): " . count($done) . ' of ' . (count($changes) + count($fields[$id] ?? [])) . ' change(s) applied');
}
WP_CLI::log(($dry ? '[dry] ' : '') . "posts " . ($rollback ? 'rolled back' : 'changed') . ": $changed of " . count($posts));
