<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** BLB2 — title/meta post 5313 (daftar PSrE berizin Komdigi). Nico: option A, 29 Nov 2026 (go-live after the title
 *  evaluation). Brief amon-dti-marketing 25 Dec 2026; evaluation:
 *  /home/nico/AMON-Vault/2-AMON-Group/DTI/Sprint-2026-12-18/Evaluasi-Judul-5301-5313-2026-12-25.md
 *  humanizer: humanizer-amon@1.0.0. Title/meta only: H1, slug, body, canonical are NOT touched. Idempotent. Original
 *  values backed up once in _dti_prev_rank_math_title / _dti_prev_rank_math_description.
 *  wp eval-file … [dry] [force] | rollback [force]   (+ `prod` outside staging, only with Nico's ACC)
 *  Forward `force` overwrites title/meta the team changed after a previous run (unlike apply-redirect-404, where force needs rollback). */
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'force', 'prod']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, force, prod.');
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
// Staging (dti.amon.id) only unless `prod` is passed: a prod change needs Nico's ACC. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !in_array('prod', $args ?? [], true)) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
$id = 5313;
$p = get_post($id);
if (!$p || $p->post_name !== 'daftar-psre-berizin-komdigi') WP_CLI::error("$id missing or slug mismatch — wrong DB; nothing changed");
$t = 'Cek PSrE Berizin Komdigi: Daftar Resmi dan Cara Verifikasi'; // 58 chars, no %sep% suffix
$d = 'Cara memastikan PSrE terdaftar di Komdigi: cek daftar resmi, cocokkan badan hukum, dan kenali beda PSrE instansi dan non-instansi sebelum memilih penyedia.'; // 155 chars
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
// A backup means this script already ran. If title/meta no longer hold our values, the team changed them since: writing now
// would overwrite their edit and keep the older backup (rollback would then restore a value two edits back). Needs `force`.
// A key counts as edited only if its live value is neither ours nor its backup: an interrupted earlier run leaves the
// original (= backup) or our value, and a key without backup still holds the original.
$editedKeys = [];
foreach (['rank_math_title' => [$ot, $t], 'rank_math_description' => [$od, $d]] as $k => [$live, $ours]) {
  if ($live !== $ours && metadata_exists('post', $id, "_dti_prev_$k") && $live !== get_post_meta($id, "_dti_prev_$k", true)) $editedKeys[] = $k;
}
if ($editedKeys && !in_array('force', $args ?? [], true)) WP_CLI::error("$id " . implode(', ', $editedKeys) . " changed after this script ran (current title: '$ot') — not overwritten. Append `force` to overwrite anyway (the old backup is kept), or `rollback force` to restore the backup and discard the current edit.");
// Audit trail: a write outside staging says so, with the host and both values before and after.
if ($host !== 'dti.amon.id') WP_CLI::warning(($dry ? '[dry] ' : '') . "PROD run on host '$host' (needs Nico's ACC): title '$ot' -> '$t' | meta '$od' -> '$d'");
if (!$dry) {
  // Backups first, each checked by reading it back: without a valid backup nothing live is written.
  foreach (['rank_math_title' => $ot, 'rank_math_description' => $od] as $k => $v) {
    if (metadata_exists('post', $id, "_dti_prev_$k")) continue;
    add_post_meta($id, "_dti_prev_$k", wp_slash($v), true);
    if (!metadata_exists('post', $id, "_dti_prev_$k") || get_post_meta($id, "_dti_prev_$k", true) !== $v) WP_CLI::error("$id: backup of $k could not be stored — title/meta not changed");
  }
  update_post_meta($id, 'rank_math_title', wp_slash($t)); update_post_meta($id, 'rank_math_description', wp_slash($d)); // slashed like the backup, so a '\\' in a copied text survives
  // update_post_meta() returns false when the value is unchanged too, so check the stored values instead.
  if (get_post_meta($id, 'rank_math_title', true) !== $t || get_post_meta($id, 'rank_math_description', true) !== $d) WP_CLI::error("$id: title/meta not stored as sent — check Rank Math; backups are in _dti_prev_*, run `rollback force` to undo");
}
$purge();
WP_CLI::success(($dry ? '[dry] ' : '') . "$id title '$ot' -> '$t' | meta " . mb_strlen($d) . ' chars');
