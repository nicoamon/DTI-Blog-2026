<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** amon-dti-marketing brief 4 Des 2026 (asal: /home/nico/AMON-Vault/3-Projects/Night-Shift/pagi/2026-12-01/cd060900c9.md) —
 *  lead-magnet CTA box in post 5233 (SIMRS rumah sakit, panduan lengkap), same pattern as apply-leadmagnet-cta-5697.php.
 *  Nico chose "5697 sekarang, 5233 ≥4 Des" via choices on 1 Des 2026 in amon-dti-marketing; title test ended 3 Des (title kept);
 *  prod needs Nico's ACC in amon-dti-blog. ONE box, at the end of the section "Migrasi SIMRS: Strategi dan Pengendalian Risiko",
 *  i.e. right before the H2 that follows it (both headings are checked); the box is never inside the paragraph holding
 *  the DHealth product link (that paragraph opens the next section). Copy taken from the resource page's meta description.
 *  On staging the post may be a draft copy; on any other host it must be published. Box title is a <strong>,
 *  so the outline is unchanged. Relative link, no UTM. Idempotent (marker class dti-leadmagnet-cta).
 *  Back up the DB before a `prod` run (not done by this script). wp_update_post bumps post_modified; rollback does not restore it.
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] | rollback [dry]   (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, prod.');
// Staging (dti.amon.id) only unless `prod` is passed: a prod change needs Nico's ACC. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !in_array('prod', $args ?? [], true)) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html). Nothing written.');
$id = 5233; $slug = 'simrs-rumah-sakit-panduan-lengkap';
$after = 'Migrasi SIMRS: Strategi dan Pengendalian Risiko';
$before = 'Kriteria Memilih SIMRS Rumah Sakit';
// Relative link on purpose: the resource pages live on the main site (dtisolution.id/id/resource/…), which serves this blog
// at /blog, so prod resolves it there. On staging (dti.amon.id) the same link is a 404, because staging has no main
// site: expected in QA, not a broken link. (apply-tautan-dhealth-simrs.php uses an absolute URL instead; Night Shift 39d39dbfc7.)
$box = '<div class="dti-leadmagnet-cta" style="margin:28px 0;padding:18px 20px;border-left:4px solid #2C4A7E;background:#f4f6fa;border-radius:6px">'
  . '<strong>' . esc_html('Playbook migrasi SIMRS lima fase') . '</strong><br>'
  . esc_html('Panduan langkah demi langkah untuk berpindah dari SIMRS lama: asesmen, migrasi data, integrasi SatuSehat dan BPJS, pelatihan, sampai go-live dan hypercare.')
  . '<br><a href="' . esc_url('/id/resource/dhealth-simrs-migration') . '"><strong>' . esc_html('Dapatkan playbook') . '</strong></a></div>';
// Whole class token inside a class attribute only (same as apply-leadmagnet-cta.php): not dti-leadmagnet-cta-wrap, not data-class=.
// Walk the tag attribute by attribute, so a class='…' text inside ANOTHER attribute's value (title="… class='x'") never counts.
// Attributes are separated by whitespace or a stray '/' (browsers ignore it), or by nothing right after a quoted value
// (style="a"class="…"). Case-insensitive (/i): CLASS="DTI-LEADMAGNET-CTA" counts as a box too, so no second box goes in.
// Unquoted values are possessive (++): a value like a/b=c/b=c… can then be split only one way (no runaway backtracking),
// and id=a/class="…" stays one id value, as the browser reads it. The class token is bounded by whitespace or its own quote.
// Same pattern is copied in 5 PHP scripts + pilot-cek.py: after changing it, run python3 cek-pola-box.py (fails on drift).
$attrs = '(?:(?:[\s\/]+|(?<=["\'])(?=[^\s>]))(?!class\s*=)[^\s=>"\'\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]++))?)*';
$cls = '(?:[\s\/]+|(?<=["\']))class\s*=\s*(?:"(?:[^"]*\s)?dti-leadmagnet-cta(?=[\s"])[^"]*"|\'(?:[^\']*\s)?dti-leadmagnet-cta(?=[\s\'])[^\']*\')';
// The close tag allows whitespace before > (</div >, as the editor may save it), like apply-tautan-dhealth-simrs.php and pilot-cek.py.
$marker = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/div\s*>/si';
$markerRb = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>.*?<\/div\s*>(?:\n\n)?/si';
$p = get_post($id);
if (!$p || $p->post_name !== $slug) WP_CLI::error("$id missing or slug mismatch — nothing written");
$okStatus = $p->post_status === 'publish' || ($host === 'dti.amon.id' && $p->post_status === 'draft'); // staging holds an older draft copy
if (!$rollback && ($p->post_type !== 'post' || !$okStatus)) WP_CLI::error("$id is {$p->post_type}/{$p->post_status}, not a published post — nothing written");
$c = $p->post_content;
$has = preg_match($marker, $c, $bx); // false = PCRE error: never read that as "no box" (a second box would be inserted)
if ($has === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
if ($rollback) {
  if (!$has) { WP_CLI::log("$id: no lead-magnet box — nothing to roll back"); return; }
  // A <div> nested in the box (edited in the editor) would cut the match short and leave an orphan </div>.
  if (stripos($bx[1], '<div') !== false) WP_CLI::error("$id: box contains a nested <div> — not rolled back, remove it by hand");
  $new = preg_replace($markerRb, '', $c, 1);
  if ($new === null) WP_CLI::error("$id: regex error " . preg_last_error() . ' during rollback — nothing written'); // null would empty the post
} else {
  if ($has) { WP_CLI::log("$id: box already present"); return; }
  if (strpos($c, '<!-- wp:') !== false) WP_CLI::error("$id: block-editor (Gutenberg) content: the box would land between <!-- wp:heading --> and <h2>, inside the heading block (editor flags it invalid) — add it by hand as a Custom HTML block. Nothing written");
  preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/si', $c, $m, PREG_OFFSET_CAPTURE);
  $texts = array_map(static fn($t) => trim(html_entity_decode(wp_strip_all_tags($t[0]))), $m[1]);
  $i = array_search($before, $texts, true);
  if ($i === false || $i === 0 || $texts[$i - 1] !== $after) WP_CLI::error("$id: expected H2 '$after' followed by '$before' not found — nothing written");
  $pos = $m[0][$i][1];
  $new = substr($c, 0, $pos) . $box . "\n\n" . substr($c, $pos);
}
$hb = preg_match_all('/<h[1-6]\b/i', $c); $ha = preg_match_all('/<h[1-6]\b/i', $new);
if ($hb !== $ha) WP_CLI::error("$id: heading count changed ($hb -> $ha) — nothing written");
if (!$dry) {
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($new)], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0'));
}
WP_CLI::success(($dry ? '[dry] ' : '') . "$id " . ($rollback ? 'box removed' : "box inserted before H2 '$before'") . " (headings $ha)");
