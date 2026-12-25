<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 23 Des 2026: removes or rewrites editor notes that went live inside six published articles (request amon-dti-marketing).
 *  Only post_content changes, by exact string replacement. Title, slug, headings and SEO meta are never touched.
 *  SCOPE (every text and link change):
 *    5685: "Halaman [solusi Tilaka untuk tanda tangan digital] adalah rujukan editorial untuk produk; alamat akhirnya perlu
 *      diperiksa sebelum artikel tayang." -> "Detail produknya ada di halaman [tanda tangan digital Tilaka]." (same href)
 *    5675: "Tujuan tautan pilar ini perlu diperiksa kembali sebelum publikasi." removed; the link "solusi hardware MFA
 *      YubiKey" in the sentence before it moves from the MFA blog article to /id/produk/yubikey-security-key
 *    5509: "Verifikasi daftar PSrE tetap sebaiknya dilakukan di [direktori PSrE Komdigi] saat artikel dipublikasikan."
 *      -> "Periksa status PSrE terbaru di [direktori Komdigi] sebelum memilih penyedia." (same href)
 *    5675: "Brief W30 tidak menyediakan harga terverifikasi; karena itu artikel ini tidak menyebut tarif per unit." ->
 *      "Artikel ini tidak menyebut tarif per unit karena harga perlu mengikuti penawaran aktual."
 *    5675 footer: "Target publikasi: 2026-11-16" -> "Dipublikasikan: 2026-12-04" (post_date on prod; same label and date format as
 *      the other articles)
 *    5478 (2x, the FAQ block JSON and the FAQ HTML): "Tidak ada klaim dalam draft ini bahwa BSSN mewajibkan merek tertentu."
 *      -> "Artikel ini tidak menyatakan bahwa BSSN mewajibkan YubiKey atau merek tertentu."
 *    5478: "Bagian ini memberi contoh cara menerapkan desain tanpa memakai klaim klien yang belum boleh dipublikasikan."
 *      -> "Contoh berikut adalah skenario ilustratif, bukan studi kasus klien."
 *    5132: "Brief awal menyebut potensi penghematan dari kertas, storage, courier, dan logistik. Itu arah yang benar, tetapi
 *      artikel publik sebaiknya tidak menulis angka penghematan tanpa data internal yang sudah disetujui." -> "Akad digital
 *      berpotensi menghemat biaya kertas, storage, courier, dan logistik. Besarnya perlu dihitung dari data internal perusahaan Anda."
 *    5118 (2x, the FAQ block JSON and the FAQ HTML): "dibanding rujukan lama di brief." -> "dibanding rujukan lama."
 *  FAQ CHECK: Rank Math builds the FAQ JSON-LD from the block JSON, so before a write (and in a dry run) every
 *  rank-math/faq-block in the new content must pass json_decode; if not, nothing is written for that post.
 *  RULES per change: the old text must be there exactly once. 0 times = already applied or edited since, skipped with a
 *  message; more than once = the whole post is left alone. The slug must match and the post must be published (on staging
 *  5685 and 5675 are drafts, so they are skipped there).
 *  BACKUP: old post_content in meta _dti_prev_catatan_content (not shared with other scripts), taken before the first
 *  write. ROLLBACK restores it and removes the meta, but only if the post still holds exactly what this script wrote; if
 *  it was edited since (also by another script, e.g. apply-koreksi-regulasi-c4.php), the post is refused: roll that
 *  script back first, fix by hand or use the WP revision. wp_update_post bumps post_modified; rollback does not restore the date.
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

$metaKey = '_dti_prev_catatan_content';
$posts = [ // id => [slug, [[old, new], …]]
  5685 => ['biaya-tanda-tangan-digital-indonesia-2026', [
    ['Halaman <a href="https://dtisolution.id/id/produk/tilaka-digital-signature">solusi Tilaka untuk tanda tangan digital</a> adalah rujukan editorial untuk produk; alamat akhirnya perlu diperiksa sebelum artikel tayang.',
     'Detail produknya ada di halaman <a href="https://dtisolution.id/id/produk/tilaka-digital-signature">tanda tangan digital Tilaka</a>.'],
  ]],
  5675 => ['roi-yubikey-kerugian-phishing', [
    ['<a href="https://dtisolution.id/blog/mfa-tahan-phishing-panduan-lengkap-enterprise-perbankan/">solusi hardware MFA YubiKey</a>. Tujuan tautan pilar ini perlu diperiksa kembali sebelum publikasi.',
     '<a href="https://dtisolution.id/id/produk/yubikey-security-key">solusi hardware MFA YubiKey</a>.'],
    ['Brief W30 tidak menyediakan harga terverifikasi; karena itu artikel ini tidak menyebut tarif per unit.',
     'Artikel ini tidak menyebut tarif per unit karena harga perlu mengikuti penawaran aktual.'],
    ['<strong>Target publikasi</strong>: 2026-11-16<br />',
     '<strong>Dipublikasikan</strong>: 2026-12-04<br />'],
  ]],
  5509 => ['tilaka-bumn-dokumen-internal-massal', [
    ['Verifikasi daftar PSrE tetap sebaiknya dilakukan di <a href="https://tte.komdigi.go.id/listpsrenew" target="_blank" rel="noopener noreferrer">direktori PSrE Komdigi</a> saat artikel dipublikasikan.',
     'Periksa status PSrE terbaru di <a href="https://tte.komdigi.go.id/listpsrenew" target="_blank" rel="noopener noreferrer">direktori Komdigi</a> sebelum memilih penyedia.'],
  ]],
  5478 => ['mfa-hardware-pemerintah-yubikey-spbe-bssn', [
    ['"content":"Tidak ada klaim dalam draft ini bahwa BSSN mewajibkan merek tertentu. BSSN perlu dibaca',
     '"content":"Artikel ini tidak menyatakan bahwa BSSN mewajibkan YubiKey atau merek tertentu. BSSN perlu dibaca'],
    ['<div class="rank-math-answer">Tidak ada klaim dalam draft ini bahwa BSSN mewajibkan merek tertentu. BSSN perlu dibaca',
     '<div class="rank-math-answer">Artikel ini tidak menyatakan bahwa BSSN mewajibkan YubiKey atau merek tertentu. BSSN perlu dibaca'],
    ['Bagian ini memberi contoh cara menerapkan desain tanpa memakai klaim klien yang belum boleh dipublikasikan.',
     'Contoh berikut adalah skenario ilustratif, bukan studi kasus klien.'],
  ]],
  5132 => ['akad-kredit-paperless-multifinance', [
    ['Brief awal menyebut potensi penghematan dari kertas, storage, courier, dan logistik. Itu arah yang benar, tetapi artikel publik sebaiknya tidak menulis angka penghematan tanpa data internal yang sudah disetujui.',
     'Akad digital berpotensi menghemat biaya kertas, storage, courier, dan logistik. Besarnya perlu dihitung dari data internal perusahaan Anda.'],
  ]],
  5118 => ['e-kyc-nasabah-tanda-tangan-digital', [
    ['"content":"Untuk layanan digital bank pada konteks terbaru, POJK 21 Tahun 2023 menjadi rujukan yang lebih relevan dibanding rujukan lama di brief.',
     '"content":"Untuk layanan digital bank pada konteks terbaru, POJK 21 Tahun 2023 menjadi rujukan yang lebih relevan dibanding rujukan lama.'],
    ['<div class="rank-math-answer">Untuk layanan digital bank pada konteks terbaru, POJK 21 Tahun 2023 menjadi rujukan yang lebih relevan dibanding rujukan lama di brief.',
     '<div class="rank-math-answer">Untuk layanan digital bank pada konteks terbaru, POJK 21 Tahun 2023 menjadi rujukan yang lebih relevan dibanding rujukan lama.'],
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
// Number of rank-math/faq-block comments whose JSON decodes to a questions list, or null when one of them does not.
$faqOk = static function (string $c): ?int {
  $total = substr_count($c, '<!-- wp:rank-math/faq-block');
  if (preg_match_all('~<!-- wp:rank-math/faq-block (\{.*?\}) /?-->~s', $c, $m) !== $total) return null;
  foreach ($m[1] as $json) if (empty(json_decode($json, true)['questions'])) return null;
  return $total;
};
$purge = static function (int $id): void {
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    // WP-Optimize returns true when no cache file exists, so false means the delete really failed.
    else WP_CLI::warning("$id: WP-Optimize page cache purge FAILED — clear the cache by hand and check the public page");
  } else WP_CLI::warning("$id: WP-Optimize page cache API not found — purge by hand and check the public page");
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
  // A re-run after a write whose purge failed must still clear the cached page.
  if (!$done) { WP_CLI::log("$id: nothing to change"); if (!$dry) $purge($id); continue; }
  $faq = $faqOk($out);
  if ($faq === null) { WP_CLI::warning("$id: FAQ block JSON would not decode after the change — nothing written for this post"); continue; }
  if ($faq) WP_CLI::log("$id: FAQ block JSON valid after the change ($faq block)");
  // An existing backup is the older original (a previous partial run). It is only still valid if applying every change to
  // it gives the content this run would write; otherwise the post was edited since, and the rollback check would refuse it too.
  if (metadata_exists('post', $id, $metaKey)) {
    $prev = (string) get_post_meta($id, $metaKey, true);
    if ($prev === '' || $apply($prev, $changes)[0] !== $out) { WP_CLI::warning("$id: post was edited after the backup was taken — nothing written for this post. Apply the remaining change(s) by hand, or, once the old backup is surely not needed, delete meta _dti_prev_catatan_content and run again"); continue; }
  }
  if (!$dry) {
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
