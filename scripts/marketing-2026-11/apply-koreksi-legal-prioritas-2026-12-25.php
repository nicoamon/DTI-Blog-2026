<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 25 Des 2026: priority legal corrections in 3 live posts, post content only: 4584 (7 replacements: 6 items from legal, 1a = heading
 *  + text), 4536 (7) and 5303 (8).
 *  Source: vault 2-AMON-Group/DTI/Sprint-2026-12-18/Teks-Koreksi-Legal-Blog-TTE-dan-SIMRS-2026-12-25.md §1-§3, §3A and §9A item 4
 *  (amon-na-legal, v1.2).
 *    4584, 4536  a TTE that is not certified is not automatically invalid (Pasal 11 UU ITE, Pasal 59-60 PP 71/2019)
 *    5303        private hospitals must also keep health data in Indonesia (UU 17/2023 Pasal 346, PP 28/2024 Pasal 966 and 972)
 *  The new texts are legal's wording, verbatim: do not reword them here. Title, slug and meta stay. One heading changes (4584, 1a); it
 *  gets the slug of the old heading as an explicit id, as in apply-blc7-nist-rev2.php. The link to aptika.kominfo.go.id in 4584
 *  goes away with the sentence it was in. §3A for 5233, 5519 and 5803, and the rest of §4-§9A, are not in
 *  this script (BLC8).
 *  RULES, BACKUP and ROLLBACK as in apply-blc7-nist-rev2.php (exact match once; own meta _dti_prev_legalprio_content).
 *  Back up the DB before a `prod` run.
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=<id,id>] | rollback [dry] [only=<id,id>]   (+ `prod` with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$force = false;
$onlyArgs = array_values(preg_grep('~^only=~', $args ?? []));
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod'], $onlyArgs);
if ($unknown || count($onlyArgs) > 1) WP_CLI::error('Unknown or repeated argument(s): ' . implode(', ', $unknown ?: $onlyArgs) . ' — nothing written. Allowed: dry, rollback, prod, only=<id>[,<id>].');
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
$staging = $host === 'dti.amon.id';
if (!$dry && !$staging && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaKey = '_dti_prev_legalprio_content';
$notBefore = [];
$drafts = [];
$posts = [
  4584 => ['bahaya-tanda-tangan-digital-yang-tidak-tersertifikasi', [
    '1f pembuka' => [
      'karena menyangkut dengan keabsahannya di mata hukum',
      'karena berpengaruh pada pembuktiannya bila dokumen dipersoalkan',
    ],
    '1d pembuka cara membuat' => [
      'Agar dapat membuat tanda tangan digital yang memiliki kekuatan hukumnya di Indonesia, kamu bisa mengikuti cara berikut ini;',
      'Untuk membuat tanda tangan digital tersertifikasi, ikuti cara berikut:',
    ],
    '1a subjudul' => [
      '<h4><b>Tidak sah di mata hukum.</b></h4>',
      '<h4 id="tidak-sah-di-mata-hukum"><b>Pembuktiannya bisa lebih sulit.</b></h4>',
    ],
    '1a isi' => [
      'Mengacu pada <a href="https://aptika.kominfo.go.id/2021/06/tanda-tangan-elektronik-jadi-solusi-legalitas-di-era-digital/">UU ITE pasal 60</a>, maka jika dokumen penting ditandatangani dengan tanda tangan digital yang tidak tersertifikasi tidak memiliki keabsahan di mata hukum.',
      'Tanda tangan digital yang tidak tersertifikasi tidak otomatis tidak sah. Pasal 60 ayat (2) PP 71/2019 mengakui tanda tangan elektronik tersertifikasi dan tidak tersertifikasi, dan keduanya harus memenuhi syarat Pasal 59 ayat (3). Penjelasan Pasal 60 menyebut jenisnya berpengaruh terhadap kekuatan nilai pembuktian. Bila tanda tangan tidak tersertifikasi dipersoalkan, Anda perlu menyiapkan sendiri bukti identitas penanda tangan dan keutuhan dokumennya.',
    ],
    '1b kredibilitas' => [
      'Berdasarkan poin nomor 2 di atas, maka apabila individu ataupun lembaga dan perusahaan memberikan tanda tangan digital yang tidak tersertifikasi bisa memberikan pengaruh pada kredibilitasnya.',
      'Bila keabsahan dokumen dipersoalkan dan buktinya kurang, kepercayaan mitra terhadap individu, lembaga, atau perusahaan yang menandatanganinya bisa ikut terpengaruh.',
    ],
    '1c Legal' => [
      'Mengacu pada Pasal 11 ayat (1) Undang-Undang Nomor 11 Tahun 2008 Tentang Informasi dan Transaksi Elektronik (UU ITE), maka keabsahan dan kekuatan hukum yang ada pada tanda tangan digital tersertifikasi adalah sah adanya.',
      'Pasal 11 ayat (1) UU ITE memberi kekuatan hukum dan akibat hukum yang sah kepada tanda tangan elektronik yang memenuhi syaratnya. Tanda tangan elektronik tersertifikasi juga harus memenuhi syarat itu.',
    ],
    '1e kesimpulan' => [
      'Tanda tangan digital yang digunakan untuk menandatangani dokumen atau perjanjian yang bisa diakui di mata hukum sebaiknya menggunakan tanda tangan digital yang tersertifikasi sehingga keabsahannya tidak perlu diragukan lagi. Jangan lupa untuk gunakan tanda tangan digital yang sudah tersertifikasi dan terdaftar di PSrE Kominfo.',
      'Untuk dokumen penting, kami menyarankan tanda tangan digital tersertifikasi yang dibuat melalui PSrE Indonesia, karena identitas calon pemilik sertifikat diperiksa dan perubahan pada dokumen dapat dideteksi. Tanda tangan yang tidak tersertifikasi tetap dapat sah bila memenuhi syarat.',
    ],
  ]],
  4536 => ['apa-tanda-tangan-digital-tersertifikasi-dan-hukumnya', [
    '2a tidak tersertifikasi' => [
      'Sedangkan sebaliknya, jika suatu dokumen tidak ada tanda tangan digital yang tidak tersertifikasi maka kekuatan hukum dari dokumen tersebut tidak ada sehingga apapun isi dalam dokumen tersebut, tidak bisa dipertanggungjawabkan secara hukum. Selain itu juga keabsahan dokumennya juga tidak ada karena tidak adanya sertifikasi pada tanda tangan digital yang diberikan.',
      'Dokumen dengan tanda tangan digital yang tidak tersertifikasi tidak otomatis kehilangan kekuatan hukum. Tanda tangannya tetap dapat sah bila memenuhi syarat Pasal 11 UU ITE. Bedanya, pihak yang mengandalkannya perlu menyiapkan sendiri bukti identitas penanda tangan dan keutuhan dokumen.',
    ],
    '2c nirsangkal' => [
      'Pembuktian kebenaran sehingga penanda tangan tidak bisa menyangkal telah melakukan transaksi elektronik.',
      'Bukti teknis yang membantu bila penanda tangan menyangkal telah melakukan transaksi elektronik.',
    ],
    '2b Pasal 60 ayat (2)' => [
      'Berdasarkan pasal 60 UU ITE, jenis tanda tangan digital ini terbagi menjadi dua (2) yaitu tanda tangan digital tersertifikasi dan tidak tersertifikasi.',
      'Berdasarkan Pasal 60 ayat (2) PP 71/2019, tanda tangan elektronik terbagi menjadi dua, yaitu tersertifikasi dan tidak tersertifikasi.',
    ],
    '2d kesimpulan' => [
      'Berdasarkan ketentuan hukum yang berlaku di atas, maka kekuatan hukum tanda tangan digital ini tidak perlu diragukan lagi.',
      'Berdasarkan ketentuan di atas, tanda tangan digital memiliki kekuatan hukum bila memenuhi syaratnya.',
    ],
    '3A-e paragraf kedua' => [
      'Tanda tangan digital yang diberikan pada suatu dokumen sebenarnya perlu memperhatikan beberapa faktor supaya bisa diakui kekuatan hukumnya seperti apakah tanda tangan digital tersebut sudah tersertifikasi atau tidak tersertifikasi.',
      'Agar diakui kekuatan hukumnya, tanda tangan digital perlu memenuhi syarat dalam UU ITE. Jenisnya, tersertifikasi atau tidak, berpengaruh pada pembuktian bila dokumennya dipersoalkan.',
    ],
    '3A-f definisi' => [
      'Ketika dokumen elektronik ini terdapat tanda tangan digital yang tersertifikasi, maka dokumen tersebut memiliki kekuatan hukum dan integritas yang dapat dipertanggungjawabkan di mata hukum.',
      'Tanda tangan ini dibuat dengan sertifikat elektronik dari PSrE Indonesia, sehingga identitas calon pemilik sertifikat diperiksa dan perubahan pada dokumen dapat dideteksi.',
    ],
    '3A-g kesimpulan, kalimat kedua' => [
      'Apabila anda masih meragukan kekuatan hukum tanda tangan digital, maka anda bisa meminta bantuan ke pihak ketiga yang memiliki perizinan jelas terhadap tanda tangan digital agar keabsahan dari tanda tangan digital memiliki kekuatan hukum yang sudah jelas dan pasti.',
      'Untuk dokumen penting, kami menyarankan tanda tangan digital tersertifikasi melalui PSrE Indonesia, supaya bukti identitas penanda tangan dan keutuhan dokumennya lebih mudah disiapkan.',
    ],
  ]],
  5303 => ['simrs-cloud-vs-on-premise', [
    '3c jawaban singkat' => [
      'status penyelenggara sistem elektronik menurut PP 71/2019',
      'lokasi pusat data penyedia',
    ],
    '3a lokasi data' => [
      'Praktisnya, rumah sakit milik pemerintah pusat maupun daerah harus memastikan penyedia cloud-nya berlokasi di Indonesia, sementara rumah sakit swasta memiliki ruang lebih luas tetapi tetap terikat ketentuan transfer data pribadi ke luar wilayah Indonesia dalam UU PDP, yang mensyaratkan tingkat pelindungan yang setara, perjanjian yang memadai, atau persetujuan subjek data.',
      'Untuk data kesehatan, ada aturan yang lebih khusus dan berlaku juga bagi rumah sakit swasta. UU 17/2023 Pasal 346 ayat (6) mewajibkan penyelenggara Sistem Informasi Kesehatan, termasuk fasilitas pelayanan kesehatan, memproses data kesehatan di wilayah Indonesia. PP 28/2024 Pasal 966 mensyaratkan pusat datanya berada di Indonesia, termasuk bila memakai jasa pihak lain. Transfer ke luar negeri dibatasi untuk tujuan tertentu dan memerlukan izin Menteri Kesehatan (Pasal 972). Praktisnya, rumah sakit pemerintah maupun swasta perlu memastikan pusat data dan cadangan penyedia cloud-nya berada di Indonesia.',
    ],
    '3b FAQ kedaulatan data' => [
      'Tidak secara otomatis. PP 71/2019 mewajibkan penyelenggara sistem elektronik lingkup publik menempatkan sistem dan data pada pusat data serta pusat pemulihan bencana di wilayah Indonesia. Rumah sakit milik pemerintah karena itu perlu memastikan penyedia cloud-nya berlokasi di Indonesia, sedangkan rumah sakit swasta memiliki keleluasaan lebih besar dengan tetap tunduk pada ketentuan transfer data pribadi dalam UU PDP.',
      'Tidak, sepanjang datanya disimpan dan diproses sesuai aturan. PP 28/2024 Pasal 966 membolehkan komputasi awan dan jasa pihak lain, dengan pusat data di wilayah Indonesia. Ketentuan ini berlaku untuk rumah sakit pemerintah maupun swasta. Transfer data kesehatan ke luar negeri dibatasi untuk tujuan tertentu dan memerlukan izin Menteri Kesehatan (Pasal 972).',
    ],
    '3A-d FAQ Permenkes' => [
      'Kepatuhan ditentukan oleh kapabilitas sistem dan tata kelolanya, bukan oleh lokasi fisik servernya.',
      'Kepatuhan ditentukan oleh kapabilitas sistem dan tata kelolanya, serta lokasi datanya: PP 28/2024 Pasal 966 mensyaratkan pusat data kesehatan berada di wilayah Indonesia, baik untuk cloud maupun on-premise.',
    ],
    '3A-e lingkup privat' => [
      'Penyelenggara lingkup privat memiliki keleluasaan lebih besar, namun tetap wajib menjamin akses bagi kepentingan pengawasan dan penegakan hukum.',
      'Penyelenggara lingkup privat pada umumnya boleh memproses data di luar wilayah Indonesia, dengan tetap menjamin akses untuk pengawasan dan penegakan hukum.',
    ],
    '3A-f pilih on-premise' => [
      '<strong>Pilih on-premise</strong> bila rumah sakit berstatus penyelenggara lingkup publik dengan kebijakan penempatan data yang ketat, memiliki data center dan tim operasional yang mapan, atau berlokasi di wilayah dengan konektivitas yang belum stabil.',
      '<strong>Pilih on-premise</strong> bila kebijakan rumah sakit mengharuskan data berada di fasilitas sendiri, rumah sakit memiliki data center dan tim operasional yang mapan, atau berlokasi di wilayah dengan konektivitas yang belum stabil.',
    ],
    '3A-g bagan' => [
      '<div class="r">Penyelenggara lingkup publik dengan kebijakan penempatan data ketat</div>',
      '<div class="r">Kebijakan rumah sakit mengharuskan data di fasilitas sendiri</div>',
    ],
    '9A-4 Permenkes Pasal 22' => [
      'model penempatan infrastruktur. Yang diatur adalah substansinya:',
      'model penempatan infrastruktur. Namun bila penyimpanan dikerjasamakan dengan penyelenggara sistem elektronik, Pasal 22 mensyaratkan fasilitas penyimpanan data di dalam negeri. Selain itu, yang diatur adalah substansinya:',
    ],
  ]],
];

if ($onlyArgs) {
  $only = explode(',', substr($onlyArgs[0], 5));
  if ($bad = array_diff($only, array_map('strval', array_keys($posts)))) WP_CLI::error('Unknown post(s) in only=: ' . implode(', ', $bad) . ' — nothing written. Posts: ' . implode(', ', array_keys($posts)) . '.');
  $posts = array_intersect_key($posts, array_flip($only));
}

// Applies every change. Returns [content, changes made, already applied labels, null], or [null, [], [], reason] when any
// change does not match exactly once: then the post must not be written at all.
$apply = static function (string $c, array $changes): array {
  $done = []; $was = [];
  foreach ($changes as $label => [$old, $new]) {
    $nNew = substr_count($c, $new);
    $nOld = substr_count($c, $old) - $nNew * substr_count($new, $old); // some new texts contain the old one
    if ($nOld === 0 && $nNew === 1) { $was[] = $label; continue; }
    if ($nOld !== 1 || $nNew !== 0) return [null, [], [], "'$label': old text found $nOld times, new text $nNew times (need 1 and 0)"];
    $c = str_replace($old, $new, $c);
    $done[$label] = [$old, $new];
  }
  return [$c, $done, $was, null];
};
$purge = static function (int $id): void {
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    // WP-Optimize returns false both when no cache file existed and when the delete failed: warn so a failure is not missed.
    else WP_CLI::warning("$id: WP-Optimize page cache purge returned false (no cached page, or the purge failed) — check the public page");
  } else WP_CLI::warning("$id: WP-Optimize page cache API not found — purge by hand and check the public page");
};
$write = static function (int $id, string $content): void { // stops the run on failure; posts already logged as done stay written
  // edit_date: without it wp_update_post resets the date of a draft that has no GMT date (5164, 5166)
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($content), 'edit_date' => true], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — run stopped');
  clean_post_cache($id);
  if (get_post($id)->post_content !== $content) WP_CLI::error("$id: stored content differs from what was sent (a save filter?) — run stopped, check this post; old content is in the WP revision and, unless rolled back, the backup meta");
};

$today = (new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
$changed = 0; $skipped = []; $gated = [];
$skip = static function (int $id, string $why) use (&$skipped): void { $skipped[] = $id; WP_CLI::warning("$id: $why — skipped, nothing written for this post"); };
foreach ($posts as $id => [$slug, $changes]) {
  $p = get_post($id);
  if (!$p || $p->post_type !== 'post' || $p->post_name !== $slug) { $skip($id, 'missing or slug mismatch (' . ($p ? "$p->post_type $p->post_name" : 'no post') . ')'); continue; }
  $c = $p->post_content;

  if ($rollback) {
    if (!metadata_exists('post', $id, $metaKey)) { WP_CLI::log("$id: no backup — nothing to roll back"); continue; }
    $prev = (string) get_post_meta($id, $metaKey, true);
    if ($c !== $prev) {
      if ($prev === '' || $apply($prev, $changes)[0] !== $c) { $skip($id, 'content was edited after this script wrote it (or the backup is empty); undo by hand or restore the WP revision'); continue; }
      if (!$dry) { $write($id, $prev); $purge($id); }
    }
    if (!$dry) delete_post_meta($id, $metaKey); // backup consumed: a later run takes a fresh one
    $changed++;
    WP_CLI::success(($dry ? '[dry] ' : '') . "$id rolled back to the backup");
    continue;
  }

  $want = in_array($id, $drafts, true) ? 'draft' : 'publish';
  if ($p->post_status !== $want) {
    if (!$staging) { $skip($id, "status is {$p->post_status}, expected $want"); continue; }
    WP_CLI::log("$id: status is {$p->post_status} on staging (expected $want on prod)");
  }
  if (isset($notBefore[$id]) && $today < $notBefore[$id] && !$force) {
    if (!$dry) { $skip($id, "date gate, not before {$notBefore[$id]} (today $today, Asia/Jakarta)"); continue; }
    $gated[] = $id;
    WP_CLI::warning("$id: date gate, a write before {$notBefore[$id]} would be skipped (today $today, Asia/Jakarta)");
  }
  [$out, $done, $was, $why] = $apply($c, $changes);
  if ($out === null) { $skip($id, $why); continue; }
  if ($was) WP_CLI::log("$id: already applied: " . implode(', ', $was));
  // A re-run after a write whose purge failed must still clear the cached page.
  if (!$done) { WP_CLI::log("$id: nothing to change"); if (!$dry) $purge($id); continue; }
  // An existing backup is only still valid if applying every change to it gives the content this run would write;
  // otherwise the post was edited since, and a rollback would refuse.
  if (metadata_exists('post', $id, $metaKey)) {
    $prev = (string) get_post_meta($id, $metaKey, true);
    if ($prev === '' || $apply($prev, $changes)[0] !== $out) { $skip($id, 'post was edited after the backup was taken; roll back or fix by hand first'); continue; }
  }
  if (!$dry) {
    if (!metadata_exists('post', $id, $metaKey) && !add_post_meta($id, $metaKey, wp_slash($c), true)) WP_CLI::error("$id: backup meta could not be written — run stopped, this post not changed");
    if ((string) get_post_meta($id, $metaKey, true) === '') WP_CLI::error("$id: backup meta is empty — run stopped, this post not changed");
    $write($id, $out);
    $purge($id);
  }
  if (!in_array($id, $gated, true)) $changed++; // dry run: a post behind its date gate would not be written
  foreach ($done as $label => [$old, $new]) WP_CLI::log("$id [$label]\n  - $old\n  + $new");
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id: " . count($done) . ' of ' . count($changes) . ' change(s) applied');
}
WP_CLI::log(($dry ? '[dry] ' : '') . 'posts ' . ($rollback ? 'rolled back' : 'changed') . ": $changed of " . count($posts) . ($skipped ? '; skipped: ' . implode(', ', $skipped) : '') . ($gated ? '; held by the date gate: ' . implode(', ', $gated) : ''));
