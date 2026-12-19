<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** agentic-marketing Night Shift da93a9e941 — lead-magnet CTA box in posts 5663 + 5165
 *  (Nico chose "Kedua artikel", 17 Nov 2026, in agentic-marketing; prod needs Nico's ACC in dti-website).
 *  Inserts ONE box right before the post's 2nd H2 (expected heading text is checked). Box title is a
 *  <strong>, not a heading, so the article outline is unchanged. Existing product CTA untouched.
 *  Internal links are relative and carry no UTM. Idempotent (marker class dti-leadmagnet-cta).
 *  Post 5189 is never touched (title test until 13 Dec).
 *  Post 5663: from 19 Des the box is MOVED and reworded by apply-leadmagnet-cta-5663-pindah.php; undo that with ITS
 *  rollback first (this script's rollback would remove the moved box, not put the 21 Nov box back).
 *  wp eval-file <this file> --user=<admin> [dry] | rollback [dry] */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$unknown = array_diff($args ?? [], ['dry', 'rollback']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback.');
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');
$box = static function (string $title, string $text, string $href, string $label): string {
  return '<div class="dti-leadmagnet-cta" style="margin:28px 0;padding:18px 20px;border-left:4px solid #2C4A7E;background:#f4f6fa;border-radius:6px">'
    . '<strong>' . esc_html($title) . '</strong><br>' . esc_html($text)
    . '<br><a href="' . esc_url($href) . '"><strong>' . esc_html($label) . '</strong></a></div>';
};
// Relative link on purpose: the resource pages live on the main site (dtisolution.id/id/resource/…), which serves this blog
// at /blog, so prod resolves it there. On staging (dti.amon.id) the same link is a 404, because staging has no main
// site: expected in QA, not a broken link. (apply-tautan-dhealth-simrs.php uses an absolute URL instead; Night Shift 39d39dbfc7.)
$posts = [
  5663 => ['slug' => 'tanda-tangan-digital-rumah-sakit-rekam-medis',
           'h2' => 'Dokumen mana yang perlu TTE tersertifikasi?',
           'box' => $box('Panduan gratis: Keabsahan Hukum Tanda Tangan Elektronik & Peran PSrE',
             'Ringkasan dasar hukum TTE (UU ITE, PP 71/2019) dan cara memastikan TTE rumah sakit Anda sah di pengadilan. Siap dipakai untuk rapat dengan tim legal dan komite rekam medis.',
             '/id/resource/tilaka-legal-validity', 'Unduh panduannya →')],
  5165 => ['slug' => 'kewajiban-pemusnahan-data-pribadi-uu-pdp',
           'h2' => 'Apa beda penghapusan dan pemusnahan?',
           'box' => $box('Checklist gratis: Kepatuhan Pemusnahan Data — UU PDP & ISO 27001',
             'Daftar periksa yang bisa langsung dipakai tim IT dan kepatuhan sebelum memusnahkan perangkat, termasuk bukti yang perlu disimpan untuk audit.',
             '/id/resource/datasan-disposal-compliance', 'Unduh checklist-nya →')],
];
// Any attribute order (the box may have been touched in the editor). The class must be the whole token:
// `\b` would also match dti-leadmagnet-cta-wrap, because '-' counts as a word boundary.
// Walk the tag attribute by attribute, so a class='…' text inside ANOTHER attribute's value (title="… class='x'") never counts.
// Attributes are separated by whitespace or a stray '/' (browsers ignore it), or by nothing right after a quoted value
// (style="a"class="…"). Case-insensitive (/i): CLASS="DTI-LEADMAGNET-CTA" counts as a box too, so no second box goes in.
// Unquoted values are possessive (++): a value like a/b=c/b=c… can then be split only one way (no runaway backtracking),
// and id=a/class="…" stays one id value, as the browser reads it. The class token is bounded by whitespace or its own quote.
// Same pattern is copied in 7 PHP scripts + pilot-cek.py: after changing it, run python3 cek-pola-box.py (fails on drift).
$attrs = '(?:(?:[\s\/]+|(?<=["\'])(?=[^\s>]))(?!class\s*=)[^\s=>"\'\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]++))?)*';
$cls = '(?:[\s\/]+|(?<=["\']))class\s*=\s*(?:"(?:[^"]*\s)?dti-leadmagnet-cta(?=[\s"])[^"]*"|\'(?:[^\']*\s)?dti-leadmagnet-cta(?=[\s\'])[^\']*\')';
// The close tag allows whitespace before > (</div >, as the editor may save it), like apply-tautan-dhealth-simrs.php and pilot-cek.py.
$marker = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/div\s*>/si';
// Rollback removes exactly what the insert added (box + "\n\n"), so the content returns byte-identical.
$markerRb = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>.*?<\/div\s*>(?:\n\n)?/si';
foreach ($posts as $id => $cfg) {
  $p = get_post($id);
  if (!$p || $p->post_name !== $cfg['slug']) { WP_CLI::warning("$id missing or slug mismatch — skipped"); continue; }
  // Insert only into published posts; a rollback must still reach a post that was unpublished after the box went in.
  if (!$rollback && ($p->post_type !== 'post' || $p->post_status !== 'publish')) { WP_CLI::warning("$id is {$p->post_type}/{$p->post_status}, not a published post — skipped"); continue; }
  $c = $p->post_content;
  $has = preg_match($marker, $c, $bx); // false = PCRE error: never read that as "no box" (a second box would be inserted)
  if ($has === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  if ($rollback) {
    if (!$has) { WP_CLI::log("$id: no lead-magnet box — nothing to roll back"); continue; }
    // A <div> nested in the box (edited in the editor) would cut the match short and leave an orphan </div>.
    if (stripos($bx[1], '<div') !== false) { WP_CLI::warning("$id: box contains a nested <div> — not rolled back, remove it by hand"); continue; }
    $new = preg_replace($markerRb, '', $c, 1);
    if ($new === null) WP_CLI::error("$id: regex error " . preg_last_error() . ' during rollback — nothing written'); // null would empty the post
  } else {
    if ($has) { WP_CLI::log("$id: box already present"); continue; }
    if (strpos($c, '<!-- wp:') !== false) { WP_CLI::warning("$id: block-editor (Gutenberg) content: the box would land between <!-- wp:heading --> and <h2>, inside the heading block (editor flags it invalid) — add it by hand as a Custom HTML block — skipped"); continue; }
    preg_match_all('/<h2\b[^>]*>(.*?)<\/h2>/si', $c, $m, PREG_OFFSET_CAPTURE);
    if (count($m[0]) < 2) { WP_CLI::warning("$id: fewer than 2 H2 — skipped"); continue; }
    $h2text = trim(wp_strip_all_tags($m[1][1][0]));
    if ($h2text !== $cfg['h2']) { WP_CLI::warning("$id: 2nd H2 is '$h2text', expected '{$cfg['h2']}' — skipped"); continue; }
    $pos = $m[0][1][1];
    $new = substr($c, 0, $pos) . $cfg['box'] . "\n\n" . substr($c, $pos);
  }
  $headingsBefore = preg_match_all('/<h[1-6]\b/i', $c); $headingsAfter = preg_match_all('/<h[1-6]\b/i', $new);
  if ($headingsBefore !== $headingsAfter) WP_CLI::error("$id: heading count changed ($headingsBefore -> $headingsAfter) — aborted before any write, nothing written");
  $pending[$id] = [$new, $headingsAfter, $cfg['h2']];
}
// Write only after every post passed its checks, so a failed check can never leave a half-applied run.
$written = [];
foreach ($pending ?? [] as $id => [$new, $headings, $h2]) {
  if (!$dry) {
    $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($new)], true);
    if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — ' . ($written ? 'already written: ' . implode(', ', $written) : 'nothing written'));
    $written[] = $id;
  }
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id " . ($rollback ? 'box removed' : "box inserted before H2 '$h2'") . " (headings $headings)");
}

