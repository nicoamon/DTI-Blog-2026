<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 25 Des 2026: EUDR and ISPO corrections in 5168, 5241, 5985, 5947 (brief of amon-dti-marketing: vault
 *  DTI/Sprint-2026-12-18/Koreksi-Blog-EUDR-ISPO-2026-12-25.md, incl. "Pembaruan 25 Des malam"). Should be live before 30 Des 2026.
 *  Only post_content changes, by exact string replacement. Title, slug, SEO meta and headings are never touched.
 *  Every sentence before/after with its source: vault DTI/Sprint-2026-12-18/Paket-Koreksi-EUDR-ISPO-2026-12-25.md.
 *  SOURCES (read in full text 25 Des 2026)
 *    EUDR: Regulation (EU) 2023/1115, consolidated text of 18 Sep 2026 (CELEX 02023R1115-20260918; amended by 2024/3234,
 *      2025/2650 and Delegated Regulation 2026/2102): Art. 2(1), (13), (15), (16), (28); 3; 4(1)-(2); 7; 9(1)(d), (g), (h); 38(2)-(3); Annex I.
 *    ISPO: Perpres 16/2025 (JDIH Setneg P20284; promulgated 19 Maret 2025): Pasal 2, 3, 7, 13, 26 (stages), 28 (repeals Perpres 44/2020).
 *  RULES: each old text must be there exactly once (or its new text exactly once = already applied). Anything else skips the
 *  whole post with a warning. The slug must match and the post must be published. 5985 and 5947 do not exist on staging (there
 *  these IDs are revisions of other posts), so staging skips them; check them with a dry run on prod.
 *  BACKUP: old post_content in meta _dti_prev_eudr_ispo_content, taken before the first write. ROLLBACK restores it and removes
 *  the meta, but only if the post still holds exactly what this script wrote; otherwise the post is refused (fix by hand or use
 *  the WP revision). wp_update_post bumps post_modified; rollback does not restore that date.
 *  Back up the DB before a `prod` run (not done by this script).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=<id,id>] | rollback [dry] [only=<id,id>]
 *  (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$onlyArgs = array_values(preg_grep('~^only=~', $args ?? []));
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod'], $onlyArgs);
if ($unknown || count($onlyArgs) > 1) WP_CLI::error('Unknown or repeated argument(s): ' . implode(', ', $unknown ?: $onlyArgs) . ' — nothing written. Allowed: dry, rollback, prod, only=<id>[,<id>].');
// Staging (dti.amon.id) only unless `prod` is passed. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
$staging = $host === 'dti.amon.id';
if (!$dry && !$staging && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaKey = '_dti_prev_eudr_ispo_content';

$cutoffFaq = 'Lahan yang mengalami deforestasi setelah tanggal itu tidak memenuhi syarat.</p>';
$posts = [ // id => [slug, [label => [old, new], …]]
  5168 => ['eudr-perkebunan-sawit-indonesia', [
    'opening' => ['Ia sudah menjadi syarat akses pasar: tanpa bukti ketelusuran (traceability) sampai ke tingkat lahan, produk berisiko tertahan di pintu Eropa.',
      'Kewajiban utamanya berlaku mulai 30 Desember 2026. Sejak itu, tanpa bukti ketelusuran (traceability) sampai ke tingkat lahan, produk berisiko tertahan di pintu Eropa.'],
    'operator' => ['Perusahaan wajib menyertakan bukti geolokasi asal produk dan menjalankan uji tuntas (due diligence) sebelum barangnya masuk pasar.',
      'Kewajiban uji tuntas (due diligence) ada pada operator, yaitu pihak yang pertama kali menempatkan produk di pasar Uni Eropa. Operator harus mengumpulkan geolokasi plot asal produk dan menyampaikan pernyataan uji tuntas sebelum barangnya masuk pasar. Eksportir Indonesia yang menempatkan sendiri produknya di pasar Uni Eropa juga termasuk operator. Bila yang menempatkannya importir di Eropa, importir itulah yang akan meminta datanya dari pemasok di Indonesia.'],
    'cattle' => ['karet, dan ternak, termasuk', 'karet, dan sapi, termasuk'],
    'derived products' => ['termasuk produk turunannya.', 'termasuk produk turunan yang tercantum di lampirannya.'],
    'geolocation' => ['koordinat kebun asal produk, sampai tingkat blok atau plot;',
      'koordinat setiap plot asal produk: poligon untuk plot di atas 4 hektare, satu titik koordinat cukup untuk plot sampai 4 hektare;'],
    'supporting data' => ['<strong>Uji tuntas dan ketelusuran rantai pasok</strong> — dokumentasi utuh dari kebun ke pabrik hingga titik ekspor.',
      '<strong>Data pendukung uji tuntas</strong>: bukti legalitas lahan dan dokumentasi rantai pasok dari kebun ke pabrik hingga titik ekspor.'],
    'FAQ start date' => [$cutoffFaq,
      $cutoffFaq . "\n" . '<p><strong>Kapan EUDR mulai berlaku?</strong> 30 Desember 2026 untuk kewajiban utamanya. Untuk sawit, operator perseorangan serta usaha mikro dan kecil yang sudah berdiri per 31 Desember 2024 mendapat waktu sampai 30 Juni 2027. Produk sawit yang baru ditambahkan ke Lampiran I, misalnya sabun dan minyak sawit terhidrogenasi, tercakup mulai 30 Desember 2027.</p>'],
    'FAQ smallholders' => ['Kewajiban ketelusuran mengalir sepanjang rantai pasok. Pekebun dan pengumpul akan merasakan dampaknya lewat persyaratan yang diteruskan pembeli.',
      'Umumnya tidak secara langsung, karena kewajiban hukumnya ada pada pihak yang memasukkan produk ke pasar Uni Eropa. Pekebun dan pengumpul tetap merasakan dampaknya: pembeli akan meminta lokasi plot dan bukti legalitas lahannya.'],
  ]],
  5241 => ['pemetaan-lahan-perkebunan-ai', [
    'EUDR dates' => ['Anda sebaiknya memverifikasi status dan tenggat terkini pada sumber resmi sebelum mengunci rencana kepatuhan.',
      'Menurut jadwal terakhir, kewajiban utamanya berlaku mulai 30 Desember 2026, dan 30 Juni 2027 untuk sebagian operator mikro dan kecil. Periksa sumber resmi sebelum mengunci rencana kepatuhan.'],
    'ISPO regulation' => ['diatur melalui Peraturan Presiden Nomor 44 Tahun 2020 tentang Sistem Sertifikasi Perkebunan Kelapa Sawit Berkelanjutan Indonesia, dengan pengaturan teknis pada peraturan menteri turunannya.',
      'diatur melalui Peraturan Presiden Nomor 16 Tahun 2025 (pengganti Peraturan Presiden Nomor 44 Tahun 2020), sedangkan pengaturan teknisnya ada pada peraturan menteri.'],
    'ISPO stages' => ['Skema ini bersifat wajib bagi pelaku usaha perkebunan kelapa sawit dengan pengaturan transisi tersendiri bagi pekebun.',
      'Menurut Pasal 26 Perpres ini, kewajiban sertifikasi berlaku bagi perusahaan perkebunan sejak Perpres diundangkan pada 19 Maret 2025, bagi industri hilir dan usaha bioenergi sawit mulai 19 Maret 2027, dan bagi pekebun mulai 19 Maret 2029.'],
  ]],
  5985 => ['geoai-sawit-indonesia-sensus-batas-kebun-eudr', [
    'ISPO regulation' => ['berdasarkan Perpres 44/2020', 'berdasarkan Perpres 16/2025'],
  ]],
  5947 => ['sensus-pohon-sawit-ai-drone', [
    'ISPO regulation' => ['Untuk sertifikasi ISPO yang diatur Perpres No. 44 Tahun 2020, tidak ada ketentuan yang mewajibkan sensus memakai drone. Meski begitu, data pokok yang bergeoreferensi memudahkan Anda',
      'Untuk sertifikasi ISPO, yang kini diatur Perpres No. 16 Tahun 2025, data pokok yang bergeoreferensi memudahkan Anda'],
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
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($content)], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — run stopped');
  clean_post_cache($id);
  if (get_post($id)->post_content !== $content) WP_CLI::error("$id: stored content differs from what was sent (a save filter?) — run stopped, check this post; old content is in the WP revision and, unless rolled back, the backup meta");
};

$changed = 0; $skipped = [];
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

  if ($p->post_status !== 'publish') { $skip($id, "status is {$p->post_status}, expected publish"); continue; }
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
  $changed++;
  foreach ($done as $label => [$old, $new]) WP_CLI::log("$id [$label]\n  - $old\n  + $new");
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id: " . count($done) . ' of ' . count($changes) . ' change(s) applied');
}
WP_CLI::log(($dry ? '[dry] ' : '') . 'posts ' . ($rollback ? 'rolled back' : 'changed') . ": $changed of " . count($posts) . ($skipped ? '; skipped: ' . implode(', ', $skipped) : ''));
