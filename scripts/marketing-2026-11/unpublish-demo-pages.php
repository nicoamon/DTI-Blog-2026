<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only — never runnable over HTTP if scripts/ is ever copied to a webroot
/** Unpublish leftover theme-demo pages (Gridlove/King) + Rank Math 301 → /blog/. Idempotent, reversible. [dry]
 *  Only the 30 page IDs in $allow are ever touched (audited 13 Nov 2026); the front page, the posts page and the
 *  privacy page are always protected. Any other published page is skipped and reported, never unpublished. Rollback: for every page
 *  with meta _dti_demo_unpublished OR _dti_demo_redirect_id, set it back to publish and delete the Rank Math redirection whose ID is
 *  in its _dti_demo_redirect_id meta (absent = redirect pre-existed). */
$dry = in_array('dry', $args ?? [], true);
$log = fn($m) => WP_CLI::log(($dry ? '[dry] ' : '') . $m);
// wp_update_post() re-saves the WHOLE post through kses (content_save_pre) unless
// the user has unfiltered_html — a status-only change would still strip embeds,
// and a later rollback would restore the stripped content. Run with --user=nico.
if (!$dry && !current_user_can('unfiltered_html')) { WP_CLI::error('Run with --user=<admin> (needs unfiltered_html) — refusing to write through kses.'); }
$front = (int) get_option('page_on_front');
// Explicit allow-list (finding fc2407a8d8): 26 Gridlove/King demo pages + 4 empty 2022 module pages
// (knowledge, produk, event, trending) whose menus are not assigned to any location. Nothing else.
// ID => slug (post_name) as audited on prod 13 Nov 2026. A page is touched only when BOTH match:
// on an imported/restored DB or a non-identical staging clone the same ID can be another page.
$allow = [
  2 => 'sample-page', 22 => 'hot', 25 => 'trend', 28 => 'users', 95 => 'categories', 98 => 'nsfw',
  105 => 'sample-page-2', 469 => 'reactions', 1965 => 'simple-layout-a3', 1999 => 'combo-layouts',
  2005 => 'slider-layouts', 2011 => 'cover-layout-1', 2014 => 'cover-layout-2', 2016 => 'cover-layout-3',
  2018 => 'cover-layout-4', 2027 => 'styleguide', 2032 => 'shortcodes', 2035 => 'contact',
  2043 => 'custom-widgets', 2049 => 'page-right-sidebar', 2055 => 'page-left-sidebar', 2059 => 'page-no-sidebar',
  2139 => 'home-example-2-2', 2142 => 'home-example-4', 2145 => 'highlight-posts-example', 2157 => 'home-example-5',
  4282 => 'knowledge', 4289 => 'produk', 4291 => 'event', 4298 => 'trending',
];
$protect = array_filter([$front, (int) get_option('page_for_posts'), (int) get_option('wp_page_for_privacy_policy')]);
$skipped = 0;
$dest = trailingslashit(home_url());
$n = 0;
// Check the Rank Math API before touching anything: a missing class mid-loop
// would leave pages drafted with no redirect (404s). A dry run checks it too
// (read-only) so it predicts what the real run will do.
$rm = class_exists('\\RankMath\\Redirections\\Redirection') && class_exists('\\RankMath\\Redirections\\DB');
if (!$rm) {
  if (!$dry) WP_CLI::error('Rank Math Redirections module not available — nothing changed.');
  WP_CLI::warning('Rank Math Redirections module not available — the real run would stop here.');
}
// Look for an ACTIVE redirect for $src. Not match_redirections_source(): it returns only ONE
// row (LIMIT 1, newest first) of a LIKE %source% search, so for 'trend' it can return the
// 'trending' row and miss the right one. Read every LIKE match and compare the pattern.
// Page through ALL matches: a short, common slug (e.g. 'hot') can match many rows, and a single
// page could silently cut off the right one.
// Returns null when the lookup cannot be completed: the caller then skips only THIS page
// (warning + counted) and the run continues to the summary, instead of stopping mid-run.
$active_matches = function ($src) {
  $rows = []; $per = 200; $prev_first = null;
  for ($paged = 1; $paged <= 1000; $paged++) {
    $res = \RankMath\Redirections\DB::get_redirections(['search' => $src, 'status' => 'active', 'limit' => $per, 'paged' => $paged]);
    $batch = array_values((array) ($res['redirections'] ?? []));
    $first = $batch[0]['id'] ?? null;
    if ($paged > 1 && $first !== null && $first === $prev_first) return null; // 'paged' ignored: same page again
    $prev_first = $first;
    $rows = array_merge($rows, $batch);
    if (count($batch) < $per) return $rows; // a short page is the last one (does not rely on FOUND_ROWS)
  }
  return null;
};
// Returns 'exists' (a redirect that really serves /$src), 'conflict' (same pattern in another
// letter case, which Rank Math's case-sensitive exact match does NOT serve, yet save()/
// update_iff() — a case-insensitive LIKE — would overwrite) or false (none: safe to create).
$hit_to = ''; $hit_cmp = ''; // destination + comparison of the redirect found by $has_exact (for the log)
$has_exact = function ($src) use ($active_matches, &$hit_to, &$hit_cmp) {
  $found = false; $hit_to = ''; $hit_cmp = '';
  $rows = $active_matches($src);
  if ($rows === null) return 'unknown';
  foreach ($rows as $row) {
    if (($row['status'] ?? '') !== 'active') continue;
    foreach ((array) maybe_unserialize($row['sources'] ?? []) as $one) {
      $pat = (string) ($one['pattern'] ?? ''); $cmp = (string) ($one['comparison'] ?? 'exact');
      $exact = $cmp === 'exact'; $icase = ($one['ignore'] ?? '') === 'case';
      if ($pat === $src) { $hit_to = (string) ($row['url_to'] ?? ''); $hit_cmp = $cmp; return 'exists'; }                                            // same case: serves /$src with any comparison
      if (strcasecmp($pat, $src) !== 0) continue;
      if ($exact && $icase) { $hit_to = (string) ($row['url_to'] ?? ''); $hit_cmp = $cmp; return 'exists'; }                                         // Rank Math honours ignore=case for exact only
      // Would update_iff() overwrite this row? Only a single-source, exact, ignore='' row matches its serialized LIKE.
      if ($exact && !$icase && count((array) maybe_unserialize($row['sources'])) === 1) $found = 'conflict';
    }
  }
  return $found;
};
// Redirect targets are compared as site paths: '/blog/', 'http://…/blog', 'https://www.…:8080/blog/' and '//…/blog'
// are the same target. The site's own host is stripped with or without www. and with any port, only when it is the
// whole host (dtisolution.id.example.com stays a different site). Defined once, not per page.
// Any port counts as this site on purpose (Night Shift 10e5144bf4): the result is only a warning, and a redirect saved
// with :443 or :8080 is still this site's own target. A regex error returns null, and null is then read as "different"
// below, so the warning is shown instead of silently skipped.
$home_host = preg_replace('~^www\.~i', '', (string) parse_url(home_url(), PHP_URL_HOST));
$same_site = static function ($u) use ($home_host): ?string {
  $r = preg_replace('~^(?:https?:)?//(?:www\.)?' . preg_quote($home_host, '~') . '(?::\d+)?(?=[/?#]|$)~i', '', trim((string) $u));
  return $r === null ? null : untrailingslashit($r);
};
$limit = 500; $created = 0; $existing = 0; $conflicts = 0; $unknown = 0;
$pages = get_pages(['post_status' => 'publish', 'number' => $limit]);
if (count($pages) >= $limit) WP_CLI::warning("Hit the $limit-page limit — the list may be truncated; run again after this batch.");
foreach ($pages as $p) {
  if (in_array($p->ID, $protect, true)) { $log("keep protected page {$p->ID} {$p->post_name}"); continue; }
  if (!isset($allow[$p->ID])) { $skipped++; $log("skip {$p->ID} {$p->post_name}: not a listed demo page"); continue; }
  if ($p->post_name !== $allow[$p->ID]) { $skipped++; WP_CLI::warning("skip {$p->ID} '{$p->post_name}': listed ID but the audited slug is '{$allow[$p->ID]}' — different database? Not touched."); continue; }
  $src = get_page_uri($p); // full path: child pages are parent/child, not just the last slug
  $exists = $rm ? $has_exact($src) : null; // read-only lookup, also in dry run
  if ($exists === 'unknown') { $unknown++; WP_CLI::warning("skip {$p->ID} {$src}: redirect lookup could not be completed (paging) — page not touched."); continue; }
  if ($exists === 'conflict') { $conflicts++; WP_CLI::warning("skip {$p->ID} {$src}: an active redirect has the same pattern in another letter case — it does not serve /$src, and saving a new one would overwrite it. Page not touched; fix the redirect in Rank Math → Redirections first."); continue; }
  $exists = $exists === null ? null : (bool) $exists; $n++;
  // An existing redirect already decides where /$src goes (it is live whether or not the page is
  // published), so drafting the page does not change that — but say so when it is not the audited target.
  // Compare as site paths ($same_site, defined once above the loop).
  // Only when a redirect exists ($hit_to is set): short-circuit, no path work for pages without one.
  // $to_a/$to_b exist only for this comparison (short-circuit may leave them unset): never read them after this line.
  $elsewhere = $exists && (($to_a = $same_site($hit_to)) === null || ($to_b = $same_site($dest)) === null || $to_a !== $to_b);
  unset($to_a, $to_b);
  if ($elsewhere) WP_CLI::warning("{$p->ID} {$src}: existing redirect ($hit_cmp) goes to '$hit_to', not $dest — left as is; change it in Rank Math → Redirections if that is wrong.");
  $log("{$p->ID} {$src} → draft + 301 to " . ($elsewhere ? $hit_to : $dest) . ($exists === null ? '' : ($exists ? ' (redirect already exists)' : ' (redirect to create)')));
  if ($dry) { if ($exists === true) $existing++; elseif ($exists === false) $created++; continue; }
  // Redirect FIRST, then unpublish: no window where the page is gone without a redirect (404).
  // If the unpublish then fails, the redirect created here is removed again (below).
  $rid = 0;
  if (!$exists) {
    $rid = \RankMath\Redirections\Redirection::from([
      'sources' => [['pattern' => $src, 'comparison' => 'exact']],
      'url_to' => $dest, 'header_code' => 301, 'status' => 'active',
    ])->save();
    // Rank Math 1.0.275: save() returns false (no sources), the new row's insert ID (int; 0 on a
    // failed insert) or — when it UPDATED an existing row instead — that row's ID as a string.
    // Only a positive int is a redirect this run created; anything else is not ours to record.
    if (!is_int($rid) || $rid <= 0) WP_CLI::error("{$p->ID} {$src}: redirect not created (save() returned " . var_export($rid, true) . (is_string($rid) ? ' — an existing redirect was updated; check it in Rank Math → Redirections' : '') . ") — stopped, page left published.");
    update_post_meta($p->ID, '_dti_demo_redirect_id', $rid); $log("  redirect #$rid: $src -> $dest");
    $created++;
  } else { $existing++; }
  $r = wp_update_post(['ID' => $p->ID, 'post_status' => 'draft'], true);
  if (is_wp_error($r) || !$r) {
    $why = is_wp_error($r) ? $r->get_error_message() : 'returned 0';
    // Otherwise an active 301 would hide a page that is still published, with no
    // _dti_demo_unpublished marker for the rollback to find it.
    if ($rid) {
      $gone = \RankMath\Redirections\DB::delete([$rid]);
      delete_post_meta($p->ID, '_dti_demo_redirect_id');
      WP_CLI::error("{$p->ID} {$src}: unpublish failed — $why. " . ($gone ? "Redirect #$rid removed again; page left published, no redirect." : "Redirect #$rid could NOT be removed — delete it in Rank Math → Redirections."));
    }
    WP_CLI::error("{$p->ID} {$src}: unpublish failed — $why. Page left published (its redirect pre-existed).");
  }
  update_post_meta($p->ID, '_dti_demo_unpublished', '2026-11');
}
$log($dry
  ? "pages to draft: $n · redirects to create: $created · already exist: $existing · skipped (not listed): $skipped · skipped (case conflict): $conflicts · skipped (lookup failed): $unknown" . ($rm ? '' : ' · redirect lookup skipped (Rank Math missing)') . " (dry: nothing written)"
  : "pages drafted: $n · redirects created: $created · already existed: $existing · skipped (not listed): $skipped · skipped (case conflict): $conflicts · skipped (lookup failed): $unknown");
