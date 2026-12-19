<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** amon-dti-marketing brief 3 Des 2026 (Nico chose "Tautan internal (Recommended)" in amon-dti-marketing):
 *  vault note "Brief-Tautan-Internal-DHealth-SIMRS-2026-12-03" (DTI folder)
 *  One contextual body link per SIMRS article to the DHealth SIMRS product page, with varied anchors.
 *  Title, meta, H1 and slug are never touched: only post_content, by one exact string replacement per post.
 *  SCOPE NOTE (Night Shift 4c0e9919ec, 4 Des): this is more than inserting a link. In four posts the sentence that carries
 *  the link is also rewritten (copy changed, went through humanizer-amon; the old text is kept below as $old):
 *    5233 "Evaluasi vendor sebaiknya…" -> "Saat membandingkan <a>aplikasi SIMRS</a> dari beberapa vendor, evaluasi sebaiknya…"
 *    5172 "DHealth SIMRS dari DTI…" -> "<a>SIMRS DHealth</a> dari DTI…" (product name reordered as the anchor)
 *    5303 whole sentence reworded: "SIMRS" -> anchor "aplikasi SIMRS untuk rumah sakit" (more words on screen); "mendukung
 *         penerapan fleksibel — cloud, on-premise, maupun hybrid — sesuai" -> "bisa diterapkan secara fleksibel di cloud,
 *         on-premise, atau hybrid, menyesuaikan"; "masing-masing" -> "tiap"
 *    5193 "DHealth SIMRS dibangun…, dengan modul integrasi yang menyatukan…" -> "<a>Modul SIMRS DHealth</a> dibangun… dan
 *         menyatukan…" (the phrase "modul integrasi" is gone)
 *  Only 5315 is a pure link insert (existing <strong>aplikasi SIMRS</strong> wrapped). The prod ACC question of 3 Des named
 *  only "one link per article", not these copy changes; commit e6babc9 says "contextual internal link" and 2d596d3
 *  only "DHealth SIMRS link — reviewer NITs".
 *  Skipped by design: 5651 and 5697 already link to the product page from body text (not only the CTA box).
 *  Back up the DB before a `prod` run (not done by this script; WordPress also keeps a revision).
 *  wp_update_post bumps post_modified (Rank Math "updated" date / schema dateModified); rollback does not restore it.
 *  Rollback swaps the exact new text back to the original, so the content (not the dates) returns byte-identical;
 *  if the linked text was edited since, that post is refused (fix by hand, or use the WP revision).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] | rollback [dry]   (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod']); if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing written. Allowed: dry, rollback, prod.');
// Staging (dti.amon.id) only unless `prod` is passed: a prod change needs Nico's ACC. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !in_array('prod', $args ?? [], true)) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');
// Absolute on purpose (Nico 4 Des, Night Shift eeed591252: "Biarkan, cukup dicatat"): the product page lives on the main
// site, not in this WordPress; on staging the link therefore points at prod. Changing it would touch 5 prod posts again.
$href = 'https://dtisolution.id/id/produk/dhealth-simrs';
$a = static fn(string $anchor): string => '<a href="' . $href . '">' . $anchor . '</a>';
$posts = [
  5233 => ['simrs-rumah-sakit-panduan-lengkap', 'aplikasi SIMRS',
    '<p>Evaluasi vendor sebaiknya tidak berhenti pada demonstrasi antarmuka.',
    '<p>Saat membandingkan ' . $a('aplikasi SIMRS') . ' dari beberapa vendor, evaluasi sebaiknya tidak berhenti pada demonstrasi antarmuka.'],
  5315 => ['aplikasi-simrs-fitur-cara-memilih-rumah-sakit', 'aplikasi SIMRS',
    '<p>Memilih <strong>aplikasi SIMRS</strong> adalah',
    '<p>Memilih ' . $a('<strong>aplikasi SIMRS</strong>') . ' adalah'],
  5172 => ['simrs-adalah-pengertian-fungsi-operasional-rumah-sakit', 'SIMRS DHealth',
    '<p>DHealth SIMRS dari DTI dikembangkan dengan pendekatan itu:',
    '<p>' . $a('SIMRS DHealth') . ' dari DTI dikembangkan dengan pendekatan itu:'],
  5303 => ['simrs-cloud-vs-on-premise', 'aplikasi SIMRS untuk rumah sakit',
    '<p>DHealth, SIMRS dari DTI, mendukung penerapan fleksibel — cloud, on-premise, maupun hybrid — sesuai kebutuhan dan kapasitas tata kelola masing-masing rumah sakit.</p>',
    '<p>DHealth, ' . $a('aplikasi SIMRS untuk rumah sakit') . ' dari DTI, bisa diterapkan secara fleksibel di cloud, on-premise, atau hybrid, menyesuaikan kebutuhan dan kapasitas tata kelola tiap rumah sakit.</p>'],
  5193 => ['bridging-simrs-bpjs-vklaim-eklaim-ina-cbg', 'Modul SIMRS DHealth',
    '<p>DHealth SIMRS dibangun untuk industri kesehatan teregulasi di Indonesia, dengan modul integrasi yang menyatukan alur pendaftaran, rekam medis elektronik, dan klaim dalam satu ekosistem.',
    '<p>' . $a('Modul SIMRS DHealth') . ' dibangun untuk industri kesehatan teregulasi di Indonesia dan menyatukan alur pendaftaran, rekam medis elektronik, dan klaim dalam satu ekosistem.'],
];
// Protected boxes, matched the same way as the lead-magnet scripts and pilot-cek.py: walk the tag attribute by attribute
// (a class='…' text inside ANOTHER attribute's value never counts), the class must hold the whole token bounded by
// whitespace or its own quote (not dti-product-cta-wrap, not data-class=, no mixed quotes), case-insensitive, stray '/'
// allowed. A box holding its own tag (<div> in a <div> box) would be cut at the first inner close tag and hide what
// follows, so such a post is refused instead of guessed.
$tok = '(?:dti-product-cta|dti-related-links|dti-leadmagnet-cta|dti-snippet-answer|dti-related-lp|dti-legacy-cluster-links)';
// Same pattern is copied in 7 PHP scripts + pilot-cek.py: after changing it, run python3 cek-pola-box.py (fails on drift).
$attrs = '(?:(?:[\s\/]+|(?<=["\'])(?=[^\s>]))(?!class\s*=)[^\s=>"\'\/]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]++))?)*';
$cls = '(?:[\s\/]+|(?<=["\']))class\s*=\s*(?:"(?:[^"]*\s)?' . $tok . '(?=[\s"])[^"]*"|\'(?:[^\']*\s)?' . $tok . '(?=[\s\'])[^\']*\')';
// shared-defs:begin (identical in apply-tautan-kueri-11-20.php and apply-tautan-dhealth-simrs.php; cek-pola-box.py fails on drift)
// "This site" for the already-linked check: dtisolution.id, the staging host dti.amon.id (content copied back from
// staging may still point there), and the host this run is on. Not recognised, so such a post would get a second link:
// hrefs spelled with HTML entities (&#47;) and relative hrefs without a leading '/' (from /blog/<slug>/ those point
// elsewhere anyway). Neither occurs in these posts; check by hand if the content changes.
$bare = preg_replace('/^www\./', '', $host);
$siteRe = '(?:dtisolution\.id|dti\.amon\.id' . ($bare !== '' && !in_array($bare, ['dtisolution.id', 'dti.amon.id'], true) ? '|' . preg_quote($bare, '~') : '') . ')';
// Markup a browser never shows as text: a link inserted there is dead, and an <a> there does not nest.
$hidden = '/<!--.*?-->|<(script|style|textarea)\b.*?<\/\1\s*>/si';
$boxes = '/<(div|p|figure)' . $attrs . $cls . $attrs . '[\s\/]*>(.*?)<\/\1\s*>/si';
$outsideBoxes = static function (string $c, int $id) use ($boxes): string { // the content with every protected box cut out
  $nb = preg_match_all($boxes, $c, $bm, PREG_SET_ORDER);
  if ($nb === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  foreach ($bm as $b) {
    $in = preg_match('/<' . $b[1] . '\b/i', $b[2]);
    if ($in === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
    if ($in) WP_CLI::error("$id: a protected box contains a nested <{$b[1]}> — cannot tell where it ends; nothing written for ANY post (the run stops) — fix or link that post by hand, then rerun");
  }
  $outside = preg_replace($boxes, '', $c);
  if ($outside === null) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  return $outside;
};
// shared-defs:end
$bodyLinks = static function (string $c, int $id) use ($outsideBoxes, $siteRe): int { // product-page links outside the protected boxes
  $outside = $outsideBoxes($c, $id);
  // Only this site (relative, or $siteRe with or without www/scheme): another site with the same path is not "already linked".
  $n = preg_match_all('~href\s*=\s*["\'](?:(?:https?:)?//(?:www\.)?' . $siteRe . '(?::\d+)?)?/id/produk/dhealth-simrs/?(?:[#?][^"\']*)?["\']~i', $outside);
  if ($n === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written'); // never read as "no link"
  return $n;
};
$pending = [];
foreach ($posts as $id => [$slug, $anchor, $old, $new]) {
  $p = get_post($id);
  if (!$p || $p->post_name !== $slug || $p->post_type !== 'post') { WP_CLI::warning("$id missing or slug mismatch — skipped"); continue; }
  if (!$rollback && $p->post_status !== 'publish') { WP_CLI::warning("$id is {$p->post_status}, not published — skipped"); continue; }
  $c = $p->post_content;
  [$from, $to] = $rollback ? [$new, $old] : [$old, $new];
  if (substr_count($c, $new) === ($rollback ? 0 : 1)) { WP_CLI::log("$id: " . ($rollback ? 'link not present — nothing to roll back' : 'link already present')); continue; }
  if (!$rollback && strpos($c, '<!-- wp:') !== false) { WP_CLI::warning("$id: block-editor content — skipped, link it by hand"); continue; }
  if (!$rollback && $bodyLinks($c, $id) > 0) { WP_CLI::warning("$id: already links to the product page from body text — skipped"); continue; }
  // shared-guards:begin (identical in apply-tautan-kueri-11-20.php and apply-tautan-dhealth-simrs.php; cek-pola-box.py fails on drift)
  // Every guard below is forward only: a rollback restores the exact original bytes and must never be blocked.
  $n = substr_count($c, $from);
  // A body link: the text must be outside every protected box (CTA, related-links, dti-related-lp …), not inside one.
  if (!$rollback && $n === 1 && substr_count($outsideBoxes($c, $id), $from) !== 1) { WP_CLI::warning("$id: the text sits inside a protected box, not in the body — skipped"); continue; }
  if ($n !== 1) { WP_CLI::warning("$id: expected text found $n times (need exactly 1) — skipped" . ($rollback ? '; edited since? remove the link by hand or restore the WP revision' : '')); continue; }
  // The text must be visible: not in a comment, <script>, <style> or <textarea> (the link would be dead text there).
  $vis = $rollback ? '' : preg_replace($hidden, '', $c);
  if ($vis === null) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  if (!$rollback && substr_count($vis, $from) !== 1) { WP_CLI::warning("$id: the text sits inside a comment, <script>, <style> or <textarea> — skipped"); continue; }
  $before = $rollback ? '' : preg_replace($hidden, '', substr($c, 0, strpos($c, $from)));
  if ($before === null) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  // Nor inside a tag (an attribute value such as alt="…"): the last tag opening ('<' + letter, '/', '!' or '?'; a bare
  // '<' as in "<2 detik" is text) before it must already be closed by a '>'. Not caught: an attribute value that itself
  // holds '>' before the text, and a comment/<script>/<textarea> that is never closed; none in these posts.
  $lm = preg_match('/.*\K<[a-z\/!?]/si', $before, $lmm, PREG_OFFSET_CAPTURE);
  if ($lm === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  $lt = $lm ? $lmm[0][1] : false; $gt = strrpos($before, '>');
  if (!$rollback && $lt !== false && ($gt === false || $lt > $gt)) { WP_CLI::warning("$id: the text sits inside a tag (an attribute value) — skipped, link it by hand"); continue; }
  // Nor inside a link already: <a> in <a> is invalid HTML, the browser splits it and the anchor changes.
  // The last <a> before it opened after the last </a> = inside a link -> refuse this post.
  $ao = preg_match_all('/<a\b/i', $before, $om, PREG_OFFSET_CAPTURE); $ac = preg_match_all('/<\/a\s*>/i', $before, $cm, PREG_OFFSET_CAPTURE);
  if ($ao === false || $ac === false) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written');
  if ($ao && (!$ac || end($om[0])[1] > end($cm[0])[1])) { WP_CLI::warning("$id: the text sits inside an existing link (<a> opened before it, not closed) — skipped, link it by hand"); continue; }
  // shared-guards:end
  $out = str_replace($from, $to, $c);
  $hb = preg_match_all('/<h[1-6]\b/i', $c); $ha = preg_match_all('/<h[1-6]\b/i', $out);
  $lb = preg_match_all('/<a\b/i', $c); $la = preg_match_all('/<a\b/i', $out);
  if (in_array(false, [$hb, $ha, $lb, $la], true)) WP_CLI::error("$id: regex error " . preg_last_error() . ' — nothing written'); // false === false must not pass as "unchanged"
  if ($hb !== $ha || $la - $lb !== ($rollback ? -1 : 1)) WP_CLI::error("$id: headings $hb->$ha, links $lb->$la — unexpected, nothing written");
  $pending[$id] = [$out, $anchor];
}
// Write only after every post passed its checks.
$written = [];
foreach ($pending as $id => [$out, $anchor]) {
  if (!$dry) {
    $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($out)], true);
    if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — ' . ($written ? 'already written: ' . implode(', ', $written) : 'nothing written'));
    $written[] = $id;
  }
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id " . ($rollback ? 'link removed' : "link added, anchor '$anchor'"));
}
foreach ([5651, 5697] as $id) WP_CLI::log("$id: not in this script (already links to the product page from body text)");
