<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** amon-dti-website BLB1 / Night Shift 78425df87c — title/meta test post 5165 (UU PDP). Nico: option A
 *  (4 Dec "tunda ke setelah 19 Des"; 21 Dec "Kerjakan" via amon-na-cos briefing K5).
 *  Draft: 78425df87c-title-meta-uu-pdp-5165.md (dti-growth drafts, branch pagi/78425df87c) (humanizer-amon@1.0.0).
 *  Title/meta only: H1, slug and body are NOT touched. Idempotent. Original values backed up once in
 *  _dti_prev_rank_math_title / _dti_prev_rank_math_description. wp eval-file … [dry] | rollback [force]   (+ `prod` outside staging, only with Nico's ACC) */
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'force', 'prod']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, force, prod.');
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
// Staging (dti.amon.id) only unless `prod` is passed: a prod change needs Nico's ACC. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !in_array('prod', $args ?? [], true)) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
$id = 5165;
$p = get_post($id);
if (!$p || $p->post_name !== 'kewajiban-pemusnahan-data-pribadi-uu-pdp') WP_CLI::error("$id missing or slug mismatch — wrong DB; nothing changed");
$t = 'Kewajiban Pemusnahan Data Pribadi UU PDP: Kapan dan Caranya'; // option A, 59 chars, no %sep% suffix
$d = 'UU PDP mewajibkan data pribadi dimusnahkan saat tak lagi diperlukan. Kapan berlaku, beda hapus dan musnahkan, serta bukti yang diminta auditor.';
$ot = get_post_meta($id, 'rank_math_title', true); $od = get_post_meta($id, 'rank_math_description', true);
// update_post_meta does not fire save_post, so WP-Optimize keeps serving the cached page with the old <title>/meta:
// drop this post's cached page (forward and rollback). Afterwards check <title> on the live URL.
$purge = function () use ($id, $dry) {
  if ($dry) return;
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    else WP_CLI::warning("$id: WP-Optimize page cache purge returned false — purge the cache by hand and check <title>");
  }
  else WP_CLI::warning("$id: WP-Optimize page cache API not found — purge the cache by hand and check <title>");
};
if ($rollback) {
  // At least one backup must exist; the loop below restores each key only from its own backup.
  if (!metadata_exists('post', $id, '_dti_prev_rank_math_title') && !metadata_exists('post', $id, '_dti_prev_rank_math_description')) WP_CLI::error('no backup — nothing to roll back');
  // Only undo OUR values: if the team has since edited title/meta in Rank Math, a rollback would
  // silently overwrite their work. Append `force` to roll back anyway.
  if (($ot !== $t || $od !== $d) && !in_array('force', $args ?? [], true)) {
    WP_CLI::error("$id title/meta were changed after this script ran — not rolled back (would overwrite those edits). Current title: '$ot'. Append `force` to roll back anyway.");
  }
  $skipped = [];
  // An empty backup means Rank Math's default was in use: delete the meta instead of storing ''.
  foreach (['rank_math_title', 'rank_math_description'] as $k) {
    // No backup for this key (partial earlier run, manual cleanup…): get_post_meta() would return ''
    // and the live value would be DELETED. Leave it untouched instead.
    if (!metadata_exists('post', $id, "_dti_prev_$k")) { WP_CLI::warning("$id: no backup for $k — left as is"); $skipped[] = $k; continue; }
    if ($dry) continue; // the backup check above also runs in dry mode, so a dry run predicts a partial rollback
    $prev = get_post_meta($id, "_dti_prev_$k", true);
    if ($prev === '') delete_post_meta($id, $k); else update_post_meta($id, $k, wp_slash($prev));
    delete_post_meta($id, "_dti_prev_$k"); // backup consumed — a later run takes a fresh one
  }
  if ($skipped) { if (count($skipped) < 2) $purge(); WP_CLI::warning(($dry ? '[dry] ' : '') . "$id: PARTIAL rollback, not restored: " . implode(', ', $skipped)); return; }
  $purge();
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id rolled back"); return;
}
// Purge here too: a first run may have written the meta but failed to purge, and a re-run must clear the cache.
if ($ot === $t && $od === $d) { WP_CLI::log(($dry ? '[dry] ' : '') . "$id title/meta already set"); $purge(); return; }
// Audit trail: a write outside staging says so, with the host and both values before and after.
if ($host !== 'dti.amon.id') WP_CLI::warning(($dry ? '[dry] ' : '') . "PROD run on host '$host' (needs Nico's ACC): title '$ot' -> '$t' | meta '$od' -> '$d'");
if (!$dry) {
  if (!metadata_exists('post', $id, '_dti_prev_rank_math_title')) update_post_meta($id, '_dti_prev_rank_math_title', wp_slash($ot));
  if (!metadata_exists('post', $id, '_dti_prev_rank_math_description')) update_post_meta($id, '_dti_prev_rank_math_description', wp_slash($od));
  update_post_meta($id, 'rank_math_title', wp_slash($t)); update_post_meta($id, 'rank_math_description', wp_slash($d)); // slashed like the backup, so a '\\' in a copied text survives
}
$purge();
WP_CLI::success(($dry ? '[dry] ' : '') . "$id title '$ot' -> '$t' | meta " . mb_strlen($d) . ' chars');
