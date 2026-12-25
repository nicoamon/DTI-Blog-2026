<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 25 Des 2026: legal corrections in post 5209 (tte-tersertifikasi-vs-tidak-tersertifikasi), 8 replacements in the post content only.
 *  Source: vault 2-AMON-Group/DTI/Sprint-2026-12-18/Tinjauan-Legal-TTE-Perbankan-Pasal-17-2a-2026-12-25.md §5 (amon-na-legal, v1.1).
 *    5a  the two kinds of TTE are in Pasal 60 ayat (2) PP 71/2019, not Pasal 59
 *    5b  Pasal 17 ayat (2a) UU ITE: new paragraph in the legal basis section, and the whole FAQ answer about OJK
 *    5c  UU 27/2022 does not require biometric data to be processed in Indonesia (Pasal 56: transfer abroad with conditions)
 *    5d  "beban pembuktian jauh lebih ringan/berat" in the short answer and the first FAQ (recommended by legal)
 *  Second source: Teks-Koreksi-Legal-Blog-TTE-dan-SIMRS-2026-12-25.md §8 in the same folder (amon-na-legal, v1.0), rows 5209 only:
 *    8   the two remaining "beban pembuktian" texts, in the "Satu hal perlu diluruskan" paragraph and in the comparison table
 *  The new texts are legal's wording, verbatim: do not reword them here. Title, slug, meta and headings stay.
 *  RULES, BACKUP and ROLLBACK as in apply-blc7-nist-rev2.php (exact match once; own meta _dti_prev_tte5209_content).
 *  Back up the DB before a `prod` run.
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=5209] | rollback [dry] [only=5209]   (+ `prod` with Nico's ACC) */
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

$metaKey = '_dti_prev_tte5209_content';
$notBefore = [];
$drafts = [];
$posts = [
  5209 => ['tte-tersertifikasi-vs-tidak-tersertifikasi', [
    '5d jawaban singkat' => [
      'diverifikasi pihak ketiga tepercaya, sehingga bebannya jauh lebih ringan saat dokumen dipersoalkan.</div>',
      'diverifikasi pihak ketiga tepercaya, yang dapat membantu pembuktian saat dokumen dipersoalkan.</div>',
    ],
    '5a Pasal 60 ayat (2)' => [
      'Pasal 59 PP tersebut menyatakan tanda tangan elektronik meliputi TTE tersertifikasi dan TTE tidak tersertifikasi.',
      'Pasal 60 ayat (2) PP tersebut menyatakan tanda tangan elektronik meliputi TTE tersertifikasi dan TTE tidak tersertifikasi.',
    ],
    '8 paragraf Satu hal perlu diluruskan' => [
      'yang melekat padanya, dan dengan sendirinya seberapa berat beban pembuktian yang harus dipikul pihak yang mendalilkannya.',
      'yang melekat padanya, serta bukti yang perlu disiapkan bila tanda tangannya dipersoalkan.',
    ],
    '5b paragraf Pasal 17 ayat (2a)' => [ // inserted between the "Satu hal perlu diluruskan" paragraph and the next heading
      'PSrE: pengertian, penyelenggara, dan kenapa penting</a>.</p>' . "\n\n" . '<h2>Perbedaan praktis di lapangan</h2>',
      'PSrE: pengertian, penyelenggara, dan kenapa penting</a>.</p>' . "\n"
        . '<p>Untuk transaksi berisiko tinggi, ada aturan tersendiri. Pasal 17 ayat (2a) UU ITE, yang ditambahkan UU 1/2024, mengatur penggunaan tanda tangan elektronik yang diamankan dengan sertifikat elektronik. Contoh dalam penjelasannya adalah transaksi keuangan yang tidak dilakukan dengan tatap muka secara fisik. Kami belum menemukan peraturan pelaksana yang merinci cakupannya, jadi bank perlu menilai transaksi mana yang termasuk dan memantau perubahan PP 71/2019.</p>'
        . "\n\n" . '<h2>Perbedaan praktis di lapangan</h2>',
    ],
    '8 tabel posisi saat sengketa' => [
      '<td>Beban pembuktian besar pada pihak yang mendalilkan</td>',
      '<td>Bukti identitas dan keutuhan dokumen perlu disiapkan sendiri</td>',
    ],
    '5c data biometrik' => [
      ', termasuk memastikan penyedia yang digunakan memproses data biometrik di dalam negeri dengan kendali akses yang jelas.',
      ', termasuk memeriksa lokasi pemrosesan data biometrik oleh penyedia dan kendali aksesnya. Bila data dikirim ke luar negeri, syarat Pasal 56 undang-undang itu berlaku.',
    ],
    '5d FAQ sah secara hukum' => [
      'pihak yang mengandalkan TTE tidak tersertifikasi memikul beban pembuktian yang jauh lebih berat.',
      'pihak yang mengandalkan TTE tidak tersertifikasi perlu menyiapkan sendiri bukti identitas penanda tangan dan keutuhan dokumennya.',
    ],
    '5b FAQ OJK' => [
      '<p>Ketentuan OJK yang berlaku umumnya berbasis risiko. Regulator menuntut verifikasi identitas yang andal, pengamanan informasi, dan manajemen risiko teknologi informasi yang sepadan, bukan menunjuk satu teknologi tertentu sebagai satu-satunya yang diperbolehkan. Meski begitu, untuk dokumen berisiko tinggi, TTE tersertifikasi adalah jalan paling langsung memenuhi tuntutan itu sekaligus memperkuat posisi hukum institusi.</p>',
      '<p>POJK 21/2023 Pasal 22 membolehkan bank memakai tanda tangan elektronik dalam layanan digital dan mewajibkan kebijakan serta prosedur penggunaannya, tanpa menentukan satu jenis untuk semua dokumen. Namun bank juga harus memperhatikan UU ITE. Pasal 17 ayat (2a) mengatur bahwa transaksi elektronik berisiko tinggi, antara lain transaksi keuangan tanpa tatap muka secara fisik, menggunakan tanda tangan elektronik yang diamankan dengan sertifikat elektronik. Karena itu, untuk transaksi semacam ini kami menyarankan TTE tersertifikasi.</p>',
    ],
  ]],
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
