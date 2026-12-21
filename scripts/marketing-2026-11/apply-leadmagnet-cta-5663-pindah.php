<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** amon-dti-marketing brief 19 Des 2026 (Nico chose "Ubah CTA + event klik" via choices in amon-dti-marketing; analysis:
 *  /home/nico/AMON-Vault/2-AMON-Group/DTI/Sprint-2026-12-18/Analisis-CTA-Lead-Magnet-2026-12-19.md §4 option 1).
 *  Post 5663: the lead-magnet box added by apply-leadmagnet-cta.php (21 Nov, before the 2nd H2, about a third into the
 *  article) had zero downloads in 28 days. This script MOVES that one box (no second box) to right before the H2
 *  "Menghitung kesiapan sebelum go-live", i.e. after the section on legal proof / audit trail ("Hal yang sering
 *  disalahpahami"), and changes its copy from "legal validity" (which the article itself already covers) to what the PDF
 *  adds beyond the article: the evidentiary-strength comparison table, the PSrE certificate chain, non-repudiation and
 *  audit trail (sections 02-04 of /home/nico/dti-website/public/resources/panduan-keabsahan-hukum-tte-psre-tilaka.pdf,
 *  7 pages, as served on prod 19 Des). The PDF has NO checklist; the resource page's highlights that still listed one
 *  were fixed in amon-dti-website f8df72d (reported via amon-dti-marketing). Same resource:
 *  /id/resource/tilaka-legal-validity; no hospital-records checklist resource exists yet (need noted for
 *  amon-dti-marketing).
 *  The box carries data-cta / data-post / data-resource, which the GA4 event cta_leadmagnet_click in dti-theme/header.php
 *  reads (roadmap BLB5, LIVE 19 Des; the 20 Des fixes, left button only and IIFE, wait for the BLO4 deploy). This
 *  script does not touch the theme.
 *  Exact-bytes swap: forward needs the old box + "\n\n" right before the old H2 exactly once; rollback needs the new box
 *  + "\n\n" right before the new H2 exactly once and puts the old bytes back, so the content returns byte-identical.
 *  Title, slug, meta, H1 and the headings are not touched. Back up the DB before a `prod` run (not done here).
 *  wp_update_post bumps post_modified; rollback does not restore it.
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] | rollback [dry]   (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, prod.');
// Staging (dti.amon.id) only unless `prod` is passed: a prod change needs Nico's ACC. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !in_array('prod', $args ?? [], true)) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html). Nothing written.');
$id = 5663; $slug = 'tanda-tangan-digital-rumah-sakit-rekam-medis';
$style = 'margin:28px 0;padding:18px 20px;border-left:4px solid #2C4A7E;background:#f4f6fa;border-radius:6px';
// The box exactly as apply-leadmagnet-cta.php wrote it on 21 Nov (prod 14:23:28 WIB).
$oldBox = '<div class="dti-leadmagnet-cta" style="' . $style . '">'
  . '<strong>' . esc_html('Panduan gratis: Keabsahan Hukum Tanda Tangan Elektronik & Peran PSrE') . '</strong><br>'
  . esc_html('Ringkasan dasar hukum TTE (UU ITE, PP 71/2019) dan cara memastikan TTE rumah sakit Anda sah di pengadilan. Siap dipakai untuk rapat dengan tim legal dan komite rekam medis.')
  . '<br><a href="' . esc_url('/id/resource/tilaka-legal-validity') . '"><strong>' . esc_html('Unduh panduannya →') . '</strong></a></div>';
// Relative link on purpose (as in apply-leadmagnet-cta.php): prod resolves it on the main site; on staging it is a 404.
$newBox = '<div class="dti-leadmagnet-cta" data-cta="leadmagnet" data-post="5663" data-resource="tilaka-legal-validity" style="' . $style . '">'
  . '<strong>' . esc_html('Panduan gratis: kekuatan pembuktian TTE dan jejak audit') . '</strong><br>'
  . esc_html('Tabel perbandingan TTE tersertifikasi dan tidak tersertifikasi dari sisi pembuktian, peran PSrE dalam rantai sertifikat, serta non-repudiation, integritas dokumen, dan jejak audit. PDF 7 halaman dari Tilaka.')
  . '<br><a href="' . esc_url('/id/resource/tilaka-legal-validity') . '"><strong>' . esc_html('Unduh panduannya →') . '</strong></a></div>';
$oldH2 = '<h2>Dokumen mana yang perlu TTE tersertifikasi?</h2>';
$newH2 = '<h2>Menghitung kesiapan sebelum go-live</h2>';
// Same pattern is copied in 7 PHP scripts + pilot-cek.py: after changing it, run python3 cek-pola-box.py (fails on drift).
// Used here only to count lead-magnet boxes: exactly one before and one after, whatever the editor did to attribute order.
$attrs = '(?:(?:[\s\/]+|(?<=["\'])(?=[^\s>]))(?!class\s*=)[^\s=>"\'\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]++))?)*';
$cls = '(?:[\s\/]+|(?<=["\']))class\s*=\s*(?:"(?:[^"]*\s)?dti-leadmagnet-cta(?=[\s"])[^"]*"|\'(?:[^\']*\s)?dti-leadmagnet-cta(?=[\s\'])[^\']*\')';
$marker = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/div\s*>/si';
// $markerRb is unused here (the swap is exact bytes); kept so the line stays identical to the other copies.
$markerRb = '/<div' . $attrs . $cls . $attrs . '[\s\/]*>.*?<\/div\s*>(?:\n\n)?/si';
$boxes = static function (string $c) use ($marker, $id): int {
  $n = preg_match_all($marker, $c);
  if ($n === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written'); // never read as "no box"
  return $n;
};
$p = get_post($id);
if (!$p || $p->post_name !== $slug || $p->post_type !== 'post') WP_CLI::error("$id missing or slug mismatch — nothing written");
if (!$rollback && $p->post_status !== 'publish' && $host !== 'dti.amon.id') WP_CLI::error("$id is {$p->post_status}, not published — nothing written");
$c = $p->post_content;
[$fromA, $toA, $fromB, $toB] = $rollback
  ? [$newBox . "\n\n" . $newH2, $newH2, $oldH2, $oldBox . "\n\n" . $oldH2]   // take the new box out, put the old one back
  : [$oldBox . "\n\n" . $oldH2, $oldH2, $newH2, $newBox . "\n\n" . $newH2];  // take the old box out, put the new one in
if (substr_count($c, $rollback ? $oldBox : $newBox) === 1 && substr_count($c, $rollback ? $newBox : $oldBox) === 0) { WP_CLI::log("$id: " . ($rollback ? 'old box already in place — nothing to roll back' : 'new box already in place')); return; }
if (strpos($c, '<!-- wp:') !== false) WP_CLI::error("$id: block-editor content — move the box by hand; nothing written");
foreach ([[$fromA, 'the ' . ($rollback ? 'new' : 'old') . ' box right before its H2'], [$fromB, 'the target H2']] as [$s, $what]) {
  $k = substr_count($c, $s);
  if ($k !== 1) WP_CLI::error("$id: expected $what exactly once, found $k — box edited or content changed since? Nothing written; move it by hand.");
}
if ($boxes($c) !== 1) WP_CLI::error("$id: expected exactly one lead-magnet box before the change — nothing written");
$out = str_replace($fromA, $toA, $c);
if (substr_count($out, $fromB) !== 1) WP_CLI::error("$id: target H2 not found once after removing the box — nothing written");
$out = str_replace($fromB, $toB, $out);
if ($boxes($out) !== 1) WP_CLI::error("$id: expected exactly one lead-magnet box after the change — nothing written");
$hb = preg_match_all('/<h[1-6]\b/i', $c); $ha = preg_match_all('/<h[1-6]\b/i', $out);
$lb = preg_match_all('/<a\b/i', $c); $la = preg_match_all('/<a\b/i', $out);
if (in_array(false, [$hb, $ha, $lb, $la], true)) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
if ($hb !== $ha || $lb !== $la) WP_CLI::error("$id: headings $hb->$ha or links $lb->$la changed — nothing written");
if (strlen($out) - strlen($c) !== ($rollback ? -1 : 1) * (strlen($newBox) - strlen($oldBox))) WP_CLI::error("$id: unexpected size change — nothing written");
$pos = strpos($out, $rollback ? $oldBox : $newBox);
$words = str_word_count(wp_strip_all_tags(substr($out, 0, $pos))); $total = str_word_count(wp_strip_all_tags($out));
if (!$dry) {
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($out)], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — nothing written');
  if (get_post_field('post_content', $id, 'raw') !== $out) WP_CLI::error("$id: saved content differs from what was written (a filter changed it) — rollback cannot match it: restore post 5663 from its WP revision or the DB backup");
}
WP_CLI::success(($dry ? '[dry] ' : '') . "$id " . ($rollback ? 'old box restored before the 2nd H2' : 'box moved before H2 "Menghitung kesiapan sebelum go-live"') . " (box at word $words of $total; headings $ha, links $la; md5 " . md5($out) . ')');
