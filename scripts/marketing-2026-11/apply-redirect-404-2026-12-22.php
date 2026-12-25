<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** Rank Math redirects for old /blog/ slugs that bots still request (proposal amon-dti-marketing 22 Dec 2026,
 *  /home/nico/AMON-Vault/2-AMON-Group/DTI/Sprint-2026-12-18/Usulan-Redirect-404-2026-12-22.md, Nico "Sekaligus sekarang").
 *  7× 301 to a live post, 4× 410 Content Deleted, 1 regex 410 for theme-demo pagination. Idempotent, reversible.
 *  Args: [dry] [rollback [force]] [prod]. Rollback skips a redirect someone edited after the script made it, unless force. Without prod the script refuses to write outside staging (dti.amon.id).
 *  Every redirect this script creates is recorded in option dti_redirect_404_20261222 (ID list); rollback deletes
 *  exactly those IDs and nothing else. A redirect that already exists for the same source is never touched.
 *  ⚠️ fido2-webauthn-u2f-enterprise is still the slug of draft 5011: remove its redirect before republishing 5011. */
$a = $args ?? [];
// A typo such as `rolback prod` or `dry-run prod` must not fall through to the forward (writing) path.
$unknown = array_diff($a, ['dry', 'rollback', 'prod', 'force']);
if ($unknown) WP_CLI::error('Unknown argument(s): ' . implode(', ', $unknown) . ' — nothing changed. Allowed: dry, rollback, prod, force.');
$dry = in_array('dry', $a, true); $rollback = in_array('rollback', $a, true); $prod = in_array('prod', $a, true); $force = in_array('force', $a, true);
// `force` only means something for rollback: `force prod` without `rollback` would otherwise run the forward (writing) path.
if ($force && !$rollback) WP_CLI::error("'force' is only valid together with 'rollback' — nothing changed.");
$log = fn($m) => WP_CLI::log(($dry ? '[dry] ' : '') . $m);
$host = (string) wp_parse_url(home_url(), PHP_URL_HOST);
if (!$dry && $host !== 'dti.amon.id' && !$prod) WP_CLI::error("Host '$host' is not staging — add 'prod' (needs Nico's ACC).");
if (!class_exists('\\RankMath\\Redirections\\Redirection') || !class_exists('\\RankMath\\Redirections\\DB')) WP_CLI::error('Rank Math Redirections module not available — nothing changed.');
$opt = 'dti_redirect_404_20261222';

// source pattern (relative to /blog/, no slashes) => [comparison, code, target slug or '']
$rules = [
  'e-meterai-tanda-tangan' => ['exact', 301, 'e-meterai-dan-tanda-tangan-elektronik'],               // 6012
  'begini-cara-e-kyc-meminimalkan-kejahatan-keuangan' => ['exact', 301, 'e-kyc-verifikasi-identitas-digital-onboarding-nasabah'], // 5489
  'facial-recognition-system-solusi-proaktif-dan-nyaman-verifikasi-identitas-pelanggan' => ['exact', 301, 'e-kyc-verifikasi-identitas-digital-onboarding-nasabah'],
  'ekyc-di-era-digital-untuk-bank-dan-ecommerce' => ['exact', 301, 'e-kyc-verifikasi-identitas-digital-onboarding-nasabah'],
  'mengenal-aml-kyc-anti-money-laundering' => ['exact', 301, 'e-kyc-verifikasi-identitas-digital-onboarding-nasabah'],
  'tugas-dokter-casemix-dan-mengapa-sistem-casemix-penting-dalam-dunia-medis' => ['exact', 301, 'klaim-ina-cbg-casemix-cara-kerja-simrs'], // 5697
  'fido2-webauthn-u2f-enterprise' => ['exact', 301, 'fido2-webauthn-cara-kerja-lebih-aman-dari-otp-sms'], // 5170
  'robocall-revolusi-dalam-layanan-perbankan-dan-e-commerce' => ['exact', 410, ''],
  '5-rekomendasi-tempat-sahur-setelah-itikaf' => ['exact', 410, ''],
  '5-tips-puasa-untuk-penderita-asam-lambung' => ['exact', 410, ''],
  '8-manfaat-layanan-pelanggan-menggunakan-chatbot-ai-bagi-bisnis-mu' => ['exact', 410, ''],
  // Rank Math stripslashes() regex patterns before matching, so no backslash escapes (\d would become d).
  '^home-example-(2-2|4)/page/[0-9]+$' => ['regex', 410, ''],
];

if ($rollback) {
  $ids = array_values(array_filter(array_map('intval', (array) get_option($opt, [])), fn($i) => $i > 0));
  if (!$ids) { WP_CLI::success('Nothing to roll back (no recorded redirect IDs).'); return; }
  // A redirect someone edited in Rank Math (other source, code, target or status) is theirs now: skip it unless `force`.
  $edited = function ($r) use ($rules) {
    $src = array_values((array) maybe_unserialize($r['sources'] ?? []));
    if (count($src) !== 1) return count($src) . ' sources';
    $pat = (string) ($src[0]['pattern'] ?? ''); $rule = null;
    foreach ($rules as $p => $v) if (strcasecmp($p, $pat) === 0) $rule = $v;
    if (!$rule) return "source '$pat' is not one of this script's rules";
    [$cmp, $code, $slug] = $rule;
    if (($src[0]['comparison'] ?? '') !== $cmp) return "comparison '" . ($src[0]['comparison'] ?? '') . "' instead of '$cmp'";
    if ((int) $r['header_code'] !== $code) return "code {$r['header_code']} instead of $code";
    $to = $code === 301 ? home_url('/' . $slug . '/') : '';
    if (untrailingslashit((string) $r['url_to']) !== untrailingslashit($to)) return "target '{$r['url_to']}'";
    // This script only creates active redirects; one an admin deactivated (or trashed) was changed on purpose.
    if (($r['status'] ?? '') !== 'active') return "status '" . ($r['status'] ?? '') . "' instead of 'active'";
    return '';
  };
  $exists = fn($id) => (bool) \RankMath\Redirections\DB::get_redirection_by_id($id);
  $del = [];
  foreach ($ids as $id) {
    $r = \RankMath\Redirections\DB::get_redirection_by_id($id);
    if (!$r) { $log("#$id is already gone (deleted by hand?) — counted as rolled back"); continue; }
    if (!$force && ($why = $edited($r))) { WP_CLI::warning("#$id was changed after this script made it ($why) — not deleted; add 'force' to delete it anyway."); continue; }
    $del[] = $id;
  }
  $log('rollback: delete redirect IDs ' . ($del ? implode(',', $del) : '(none)'));
  if ($dry) return;
  if ($del) \RankMath\Redirections\DB::delete($del);
  // Check what is really gone. The option is the only record of what this script made: keep the IDs that are
  // still there, so the rollback can be re-run, and drop the option only when every recorded ID is gone.
  $left = array_values(array_filter($ids, $exists));
  if ($left) {
    update_option($opt, $left, false);
    WP_CLI::error('rollback incomplete: still present #' . implode(', #', $left) . " — kept in option $opt; fix the cause (or add 'force' for edited ones) and re-run rollback.");
  }
  delete_option($opt);
  WP_CLI::success('rollback done: ' . count($del) . ' redirect(s) deleted, ' . (count($ids) - count($del)) . ' already gone.');
  return;
}


// Targets must be published posts on prod. Staging is an older clone, so a missing target there is a warning only.
foreach ($rules as $src => [$cmp, $code, $slug]) {
  if ($code !== 301) continue;
  $p = get_page_by_path($slug, OBJECT, 'post');
  if (!$p || $p->post_status !== 'publish') {
    $msg = "target '$slug' for '$src' is not a published post on $host";
    if ($host !== 'dti.amon.id') WP_CLI::error("$msg — nothing changed.");
    WP_CLI::warning("$msg (staging clone; redirect still created for the test).");
  }
}
// A source that is itself a published post/page would be hidden by the redirect.
foreach ($rules as $src => [$cmp]) {
  if ($cmp !== 'exact') continue;
  // Rank Math matches on every request, not only on 404: a redirect would hide this post once it is published.
  global $wpdb;
  foreach ($wpdb->get_results($wpdb->prepare("SELECT ID, post_type, post_status FROM {$wpdb->posts} WHERE post_name = %s AND post_type IN ('post','page') AND post_status <> 'trash'", $src)) as $s) {
    if ($s->post_status === 'publish') WP_CLI::error("source '$src' is a published {$s->post_type} ({$s->ID}) — nothing changed.");
    WP_CLI::warning("source '$src' is still the slug of {$s->post_type} {$s->ID} ({$s->post_status}): remove this redirect before publishing it.");
  }
}

// Active redirects whose source has exactly this pattern + comparison (LIKE search, then exact compare).
$find = function ($src, $cmp) {
  $hits = [];
  for ($paged = 1; $paged <= 50; $paged++) {
    $res = \RankMath\Redirections\DB::get_redirections(['search' => $src, 'status' => 'active', 'limit' => 200, 'paged' => $paged]);
    $batch = array_values((array) ($res['redirections'] ?? []));
    foreach ($batch as $r) {
      foreach ((array) maybe_unserialize($r['sources'] ?? []) as $s) {
        if (strcasecmp((string) ($s['pattern'] ?? ''), $src) === 0 && ($s['comparison'] ?? '') === $cmp) $hits[] = $r;
      }
    }
    if (count($batch) < 200) break;
  }
  return $hits;
};

$ids = array_values(array_filter(array_map('intval', (array) get_option($opt, [])), fn($i) => $i > 0));
$made = 0; $have = 0;
foreach ($rules as $src => [$cmp, $code, $slug]) {
  $to = $code === 301 ? home_url('/' . $slug . '/') : '';
  $hits = $find($src, $cmp);
  if ($hits) {
    $r = $hits[0];
    $same = (int) $r['header_code'] === $code && untrailingslashit((string) $r['url_to']) === untrailingslashit($to);
    if (!$same) WP_CLI::warning("'$src': an active redirect #{$r['id']} already exists ({$r['header_code']} → '{$r['url_to']}'), not $code → '$to'. Left as is.");
    else $log("'$src': already $code" . ($to ? " → $to" : '') . " (#{$r['id']})");
    $have++; continue;
  }
  $log("'$src' ($cmp): create $code" . ($to ? " → $to" : ''));
  if ($dry) { $made++; continue; }
  $rid = \RankMath\Redirections\Redirection::from([
    'sources' => [['pattern' => $src, 'comparison' => $cmp]],
    'url_to' => $to, 'header_code' => $code, 'status' => 'active',
  ])->save();
  // Rank Math 1.0.275: a positive int is a new row; a string means it updated an existing row (not ours).
  if (!is_int($rid) || $rid <= 0) {
    update_option($opt, $ids, false);
    WP_CLI::error("'$src': redirect not created (save() returned " . var_export($rid, true) . "). Created so far are recorded; run rollback to undo.");
  }
  $ids[] = $rid; update_option($opt, $ids, false); $made++;
  $log("  #$rid");
}
WP_CLI::success(($dry ? 'would create' : 'created') . ": $made · already present: $have · host $host");
