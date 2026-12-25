<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** C4 (23 Des 2026): corrections 1 and 2 of the vault note "Usulan-Koreksi-Pasal-Artikel-Tayang" (DTI/Sprint-2026-12-18).
 *  Only post_content changes, by exact string replacement. Title, slug, headings, links and SEO meta are never touched.
 *  SOURCES (read in full text 23 Des 2026):
 *    Permenkes 24/2022, keslan.kemkes.go.id/unduhan/fileunduhan_1662611251_882318.pdf
 *      Pasal 39 (1): RME data kept "di Fasilitas Pelayanan Kesehatan … paling singkat 25 tahun sejak tanggal kunjungan
 *        terakhir Pasien" (no hospital / non-hospital split). Pasal 39 (2): after that, data "dapat dikecualikan untuk
 *        dimusnahkan apabila data tersebut masih akan dipergunakan atau dimanfaatkan" (no list of document types).
 *      Pasal 42 (3): sanctions are "teguran tertulis; dan/atau rekomendasi pencabutan atau pencabutan status akreditasi"
 *        (no "penurunan", no "untuk pelanggaran yang berlanjut"). Pasal 25 (1): "Dokumen Rekam Medis milik Fasilitas
 *        Pelayanan Kesehatan". Pasal 26 (1): "Isi Rekam Medis milik Pasien". Pasal 38 = release of confidentiality, Pasal 46 = repeals Permenkes 269/2008.
 *    PMK 78/2024 (jdih.kemenkeu.go.id): Pasal 81 b repeals PMK 134/PMK.03/2021, Pasal 82: in force 1 Nov 2024.
 *      No change here: no published post on prod cites PMK 134 (checked 23 Des 2026: post_content and post meta).
 *  SCOPE (every text change):
 *    article numbers: 5487 "(Pasal 38)" -> "(Pasal 39 ayat (1))" in the table, "Pasal 38" -> "Pasal 39 ayat (1)" in the
 *      FAQ, "(Pasal 46)" -> "(Pasal 42)" in the sanction row
 *    ownership, 5487 (2x): "Pasal 26" -> "Pasal 25 ayat (1)" for the document, "Pasal 26 ayat (1)" kept for the contents
 *    sanction wording: "rekomendasi penurunan atau pencabutan" -> "rekomendasi pencabutan atau pencabutan": 5487 (3x, and
 *      the FAQ's "dan, untuk pelanggaran yang berlanjut," -> "dan/atau"), 5793 (1x); 5521 (1x): "berjenjang, dari … sampai" -> "berupa … dan/atau" (Pasal 42 (3) sets no ladder)
 *    date, 5221 (1x): Permenkes 24/2022 "diundangkan" September 2022 -> 31 Agustus 2022 (closing page of the PDF)
 *    rewritten sentences (humanizer-amon@1.0.0): the exception for "ringkasan pulang dan persetujuan tindakan" (2008 rule)
 *      becomes the Pasal 39 (2) exception: 5221 (2x), 5521 (2x), 5235 (1x, "pengecualian pada dokumen tertentu")
 *    hospital / non-hospital split removed: 5978 (2x), 5519 (1x, and "rekam medis" -> "rekam medis elektronik", the scope of Pasal 39), 5958 (1x)
 *  RULES per change: the old text must be there exactly once. 0 times = already applied or edited since, skipped with a
 *  message; more than once = the whole post is left alone. The slug must match: on staging 5958, 5978 and 5793 are not these articles.
 *  BACKUP: old post_content in meta _dti_prev_c4_content, taken before the first write. ROLLBACK restores it and removes the
 *  meta, but only if the post still holds exactly what this script wrote; if it was edited since, the post is refused (fix
 *  by hand or use the WP revision). wp_update_post bumps post_modified; rollback does not restore the date.
 *  Back up the DB before a `prod` run (not done by this script).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] | rollback [dry]   (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod']);
if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, prod.');
// Staging (dti.amon.id) only unless `prod` is passed. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaKey = '_dti_prev_c4_content';
$posts = [ // id => [slug, [[old, new], …]]
  5487 => ['kewajiban-rekam-medis-elektronik-permenkes-24-2022', [
    ['Paling singkat 25 tahun sejak kunjungan terakhir (Pasal 38)',
     'Paling singkat 25 tahun sejak kunjungan terakhir (Pasal 39 ayat (1))'],
    ['Teguran tertulis hingga rekomendasi penurunan atau pencabutan status akreditasi (Pasal 46)',
     'Teguran tertulis hingga rekomendasi pencabutan atau pencabutan status akreditasi (Pasal 42)'],
    ['dari teguran tertulis sampai rekomendasi penurunan atau pencabutan status akreditasi.',
     'dari teguran tertulis sampai rekomendasi pencabutan atau pencabutan status akreditasi.'],
    ['berupa teguran tertulis dan, untuk pelanggaran yang berlanjut, rekomendasi penurunan atau pencabutan status akreditasi.',
     'berupa teguran tertulis dan/atau rekomendasi pencabutan atau pencabutan status akreditasi.'],
    ['<p>Pasal 26 Permenkes 24/2022 menegaskan pemisahan',
     '<p>Pasal 25 ayat (1) dan Pasal 26 ayat (1) Permenkes 24/2022 menegaskan pemisahan'],
    ['Menurut Pasal 26 Permenkes 24/2022, dokumen rekam medis milik fasilitas pelayanan kesehatan, sedangkan isi rekam medis milik pasien.',
     'Menurut Pasal 25 ayat (1) Permenkes 24/2022, dokumen rekam medis milik fasilitas pelayanan kesehatan, sedangkan menurut Pasal 26 ayat (1) isi rekam medis milik pasien.'],
    ['<p>Pasal 38 Permenkes 24/2022 menetapkan penyimpanan data RME',
     '<p>Pasal 39 ayat (1) Permenkes 24/2022 menetapkan penyimpanan data RME'],
  ]],
  5221 => ['rme-permenkes-24-2022-persiapan-tenggat-rumah-sakit', [
    ['<td>Permenkes 24/2022 diundangkan</td><td>September 2022</td>',
     '<td>Permenkes 24/2022 diundangkan</td><td>31 Agustus 2022</td>'],
    ['Lewat dari batas itu, rekam medis boleh dimusnahkan, dengan pengecualian dokumen tertentu seperti ringkasan pulang dan persetujuan tindakan kedokteran.',
     'Lewat dari batas itu, rekam medis boleh dimusnahkan, sedangkan data yang masih akan dipergunakan atau dimanfaatkan dapat dikecualikan dari pemusnahan.'],
    ['Setelah periode itu, rekam medis dapat dimusnahkan, kecuali dokumen tertentu seperti ringkasan pulang dan persetujuan tindakan kedokteran yang tetap harus disimpan.',
     'Setelah periode itu, rekam medis dapat dimusnahkan. Data yang masih akan dipergunakan atau dimanfaatkan dapat dikecualikan dari pemusnahan.'],
  ]],
  5521 => ['rekam-medis-elektronik-klinik-permenkes-24-2022', [
    ['dapat dikenai sanksi administratif berjenjang, dari teguran tertulis sampai rekomendasi pencabutan atau pencabutan status akreditasi.',
     'dapat dikenai sanksi administratif berupa teguran tertulis dan/atau rekomendasi pencabutan atau pencabutan status akreditasi.'],
    ['Setelah masa itu lewat, data dapat dimusnahkan, kecuali ringkasan pulang dan persetujuan tindakan medis yang tetap dipertahankan.',
     'Setelah masa itu lewat, data dapat dimusnahkan, sedangkan data yang masih akan dipergunakan atau dimanfaatkan dapat dikecualikan dari pemusnahan.'],
    ['Setelah masa itu, data dapat dimusnahkan, kecuali ringkasan pulang dan persetujuan tindakan medis.',
     'Setelah masa itu, data dapat dimusnahkan. Data yang masih akan dipergunakan atau dimanfaatkan dapat dikecualikan dari pemusnahan.'],
  ]],
  5235 => ['pemusnahan-data-tersertifikasi', [
    ['dan mengatur pemusnahan setelah batas waktu tersebut dengan pengecualian pada dokumen tertentu.',
     'dan mengatur bahwa setelah batas waktu tersebut, data yang masih akan dipergunakan atau dimanfaatkan dapat dikecualikan dari pemusnahan.'],
  ]],
  5978 => ['rekam-medis-klinik-kecantikan-privasi-foto-pasien', [
    ['Di fasilitas selain rumah sakit, rekam medis elektronik wajib disimpan paling singkat 25 tahun',
     'Rekam medis elektronik itu wajib disimpan paling singkat 25 tahun'],
    ['disimpan paling singkat 25 tahun sejak kunjungan terakhir pasien di fasilitas pelayanan kesehatan selain rumah sakit.',
     'disimpan paling singkat 25 tahun sejak kunjungan terakhir pasien.'],
  ]],
  5519 => ['aplikasi-klinik-fitur-wajib-patuh-regulasi', [
    ['rekam medis di fasyankes nonrumah sakit disimpan paling sedikit 25 tahun',
     'rekam medis elektronik di fasyankes disimpan paling sedikit 25 tahun'],
  ]],
  5958 => ['biaya-simrs-lisensi-langganan-sewa-hitung-tco', [
    ['paling singkat 25 tahun sejak kunjungan terakhir pasien untuk rumah sakit. Artinya,',
     'paling singkat 25 tahun sejak kunjungan terakhir pasien. Artinya,'],
  ]],
  5793 => ['rme-klinik-permenkes-24-2022-cara-memenuhi', [
    ['berupa teguran tertulis hingga rekomendasi penurunan atau pencabutan status akreditasi.',
     'berupa teguran tertulis hingga rekomendasi pencabutan atau pencabutan status akreditasi.'],
  ]],
];

// Applies every change whose old text is there exactly once. Returns [content, changes made, messages], or null content
// when an old text occurs more than once (ambiguous: the post must not be written at all).
$apply = static function (string $c, array $changes): array {
  $done = []; $msg = [];
  foreach ($changes as $i => [$old, $new]) {
    $n = substr_count($c, $old);
    if ($n > 1) return [null, [], ['change ' . ($i + 1) . ": old text found $n times (need exactly 1)"]];
    if ($n === 0) {
      $msg[] = 'change ' . ($i + 1) . (strpos($c, $new) !== false ? ': already applied' : ': old text NOT found and new text not there either — edited since? check by hand');
      continue;
    }
    $c = str_replace($old, $new, $c);
    $done[] = [$old, $new];
  }
  return [$c, $done, $msg];
};
$purge = static function (int $id): void {
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    else WP_CLI::log("$id: no WP-Optimize page cache to purge (or the purge failed) — check the public page");
  } else WP_CLI::log("$id: WP-Optimize page cache not active — nothing to purge");
};
$write = static function (int $id, string $content): void { // stops the run on failure; posts already logged as done stay written
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($content)], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — run stopped');
  clean_post_cache($id);
  if (get_post($id)->post_content !== $content) WP_CLI::error("$id: stored content differs from what was sent (a save filter?) — run stopped, check this post; old content is in the WP revision and, unless rolled back, the backup meta");
};

$changed = 0;
foreach ($posts as $id => [$slug, $changes]) {
  $p = get_post($id);
  if (!$p || $p->post_type !== 'post' || $p->post_name !== $slug) { WP_CLI::warning("$id missing or slug mismatch (" . ($p ? $p->post_name : 'no post') . ') — skipped'); continue; }
  $c = $p->post_content;

  if ($rollback) {
    if (!metadata_exists('post', $id, $metaKey)) { WP_CLI::log("$id: no backup — nothing to roll back"); continue; }
    $prev = (string) get_post_meta($id, $metaKey, true);
    if ($c !== $prev) {
      if ($prev === '' || $apply($prev, $changes)[0] !== $c) { WP_CLI::warning("$id: content was edited after this script wrote it (or the backup is empty) — refused; undo by hand or restore the WP revision"); continue; }
      if (!$dry) { $write($id, $prev); $purge($id); }
    }
    if (!$dry) delete_post_meta($id, $metaKey); // backup consumed: a later run takes a fresh one
    $changed++;
    WP_CLI::success(($dry ? '[dry] ' : '') . "$id rolled back to the backup");
    continue;
  }

  if ($p->post_status !== 'publish') { WP_CLI::warning("$id is {$p->post_status}, not published — skipped"); continue; }
  [$out, $done, $msg] = $apply($c, $changes);
  foreach ($msg as $m) strpos($m, 'already applied') !== false ? WP_CLI::log("$id: $m") : WP_CLI::warning("$id: $m");
  if ($out === null) { WP_CLI::warning("$id: ambiguous — nothing written for this post"); continue; }
  if (!$done) { WP_CLI::log("$id: nothing to change"); continue; }
  if (!$dry) {
    // An existing backup is the older original (a previous partial run): keep it.
    if (!metadata_exists('post', $id, $metaKey) && !add_post_meta($id, $metaKey, wp_slash($c), true)) WP_CLI::error("$id: backup meta could not be written — run stopped, this post not changed");
    if (!metadata_exists('post', $id, $metaKey) || get_post_meta($id, $metaKey, true) === '') WP_CLI::error("$id: backup meta is empty — run stopped, this post not changed");
    $write($id, $out);
    $purge($id);
  }
  $changed++;
  foreach ($done as [$old, $new]) WP_CLI::log("$id\n  - $old\n  + $new");
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id: " . count($done) . ' of ' . count($changes) . ' change(s) applied');
}
WP_CLI::log(($dry ? '[dry] ' : '') . "posts " . ($rollback ? 'rolled back' : 'changed') . ": $changed of " . count($posts));
