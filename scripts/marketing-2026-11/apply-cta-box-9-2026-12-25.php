<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 25 Des 2026: title of the dti-product-cta box in 9 posts outside BLC7 (amon-dti-marketing 25 Des): the "tersertifikasi" claim was
 *  removed from the main site on 25 Des and from 15 blog posts in BLC7. Only this one string changes:
 *    <strong>Butuh pemusnahan data yang tersertifikasi?</strong> -> <strong>Perlu memusnahkan data di HDD atau SSD?</strong>
 *  Posts: 5235, 5311, 5408, 5491, 5789, 5814, 5951, 5971, 5988. Title, heading, definition and keyword of 5235 stay.
 *  The rest of the BLC8 work on these posts (PP 33/2026, links, box link text) comes later in a separate script.
 *  RULES, BACKUP and ROLLBACK as in apply-blc7-nist-rev2.php (exact match once; own meta _dti_prev_ctabox9_content).
 *  Back up the DB before a `prod` run.
 *  humanizer: humanizer-amon@1.0.0 (same text as BLC7, already checked)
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

$metaKey = '_dti_prev_ctabox9_content';
$notBefore = [];
$drafts = [];
$cta = ['<strong>Butuh pemusnahan data yang tersertifikasi?</strong>', '<strong>Perlu memusnahkan data di HDD atau SSD?</strong>'];
$posts = [
  5235 => ['pemusnahan-data-tersertifikasi', ['CTA' => $cta]],
  5311 => ['apa-itu-data-destruction-pemusnahan-data', ['CTA' => $cta]],
  5408 => ['crypto-erase-ssd-cara-aman-menghapus-data', ['CTA' => $cta]],
  5491 => ['chain-of-custody-pemusnahan-data-audit', ['CTA' => $cta]],
  5789 => ['kebijakan-retensi-data-cara-menyusun', ['CTA' => $cta]],
  5814 => ['jasa-pemusnahan-hardisk-memilih-vendor-dokumen-bukti', ['CTA' => $cta]],
  5951 => ['pemusnahan-data-ponsel-tablet-perusahaan', ['CTA' => $cta]],
  5971 => ['pemusnahan-tape-backup-media-arsip-lama', ['CTA' => $cta]],
  5988 => ['sanitasi-data-perangkat-sewa-laptop-server', ['CTA' => $cta]],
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
