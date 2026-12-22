<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 23 Des 2026: factual corrections (and one answer box) from the vault brief "Audit-Kutipan-AI-20-Halaman-2026-12-23"
 *  part (d), DTI/Sprint-2026-12-18. Only post_content changes, by exact string replacement. Title, slug, headings, links and
 *  SEO meta are never touched.
 *  GROUPS (chosen with only=<group>[,<group>]) and earliest go-live on prod (enforced, see EARLY):
 *    7B  5685  now. Adds the "Jawaban singkat" box above the first paragraph. 7A is NOT here: apply-hapus-catatan-editor.php
 *              does it. The two scripts touch different text of 5685 and work in either order.
 *    6   5233  2 Jan 2027 (after the CTA evaluation of 1 Jan). Permenkes 82/2013 -> Permenkes 6/2026, 3 places. Also covers
 *              5233 in B7 of "Daftar-Pembaruan-Artikel-Lama-2026-12-23" (its optional SE 8399/2026 sentence is not added).
 *    9   5301  after the evaluation of 25 Des 2026. UU ITE Pasal 5 (4) as amended (paragraph, FAQ, figure, closing),
 *              Pasal 17 (2a), and the scanned-signature statement (3 places). 9E is NOT here, see below.
 *    11  5189  about 25 Jan 2027 (Humanizer pilot comparison post). 11A Pasal 43/44, 11D PADK 1/2026.
 *    11B 5189  about 25 Jan 2027 and ONLY together with 11C (waiting for Datasan's position): NIST Rev. 2. Alone it would
 *              cite Rev. 2 next to a table that still lists degaussing under Destroy.
 *  EARLY: a prod write of a group before its date is refused, unless `early` is passed. A dry run logs which groups are held.
 *  NOT DONE: 8, 10, 11C, 12 (waiting for Nico or on hold) and 9E (POJK 21/2023 replacing POJK 12/POJK.03/2018): the
 *  official text was not read for this script (ojk.go.id rejects automated requests). 5301 still cites POJK 12/POJK.03/2018.
 *  SOURCES (read in the official text 23 Des 2026):
 *    Permenkes 6/2026: Pasal 74 (1) "wajib melakukan pencatatan dan pelaporan ..."; Pasal 83 a: hospitals adjust
 *      within 2 years of promulgation, b: licensed class D pratama hospitals within 4 years; Pasal 84 h
 *      repeals Permenkes 82/2013; Pasal 85 with the closing page: in force 12 Juni 2026.
 *    UU 1/2024 (jdih.komdigi.go.id): Pasal 5 (4) "tidak berlaku dalam hal diatur lain dalam Undang-Undang"; Pasal 17 (2a)
 *      and its elucidation ("antara lain adalah transaksi keuangan yang tidak dilakukan dengan tatap muka secara fisik").
 *    UU 2/2014 (jdih.kemenkeu.go.id): Pasal 16 (1) m. Pasal 16 (7) lets the parties waive the reading, not the signing.
 *    UU 27/2022 (jdih.kemenkeu.go.id): Pasal 43 (1) a-b and Pasal 44 (1) a, both "wajib". The brief's "mengatur" in 11A is
 *      therefore written as "mewajibkan", as in the sentence it replaces.
 *    PADK OJK 1/2026: Lampiran I Bab II, "Pemusnahan (Disposal) Perangkat Keras dan Perangkat Lunak", points 1, 2, 5, 6.
 *    NIST SP 800-88 Rev. 2 (csrc.nist.gov): published September 2025, supersedes Rev. 1.
 *  FAQ CHECK: Rank Math builds the FAQ JSON-LD from the block JSON, so before a write (and in a dry run) every
 *  rank-math/faq-block in the new content must pass json_decode; if not, nothing is written for that post.
 *  RULES per change: new text already there = already applied (tested first, because 7B and 11D keep the old text inside the
 *  new one). Otherwise the old text must be there exactly once: 0 times = edited since, skipped with a warning; more than
 *  once = the whole post is left alone. The slug must match and the post must be published (5685 is a draft on staging).
 *  BACKUP: old post_content in meta _dti_prev_kutipanai_content_<group> (not shared with other groups or scripts), taken
 *  before the first write. 11 and 11B share a post: undo the one written last first (a rollback of both does 11B, then 11).
 *  ROLLBACK restores it and removes the meta, but only if the post still holds exactly what this script wrote; if
 *  it was edited since (also by another script, e.g. apply-hapus-catatan-editor.php on 5685), the post is refused: roll that
 *  script back first, fix by hand or use the WP revision. wp_update_post bumps post_modified; rollback does not restore the date.
 *  Back up the DB before a `prod` run (not done by this script).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=7B,6] [early] | rollback [dry] [only=...]
 *  (+ `prod` outside staging, only with Nico's ACC; a prod write also needs only=, since the groups have different dates) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$early = in_array('early', $args ?? [], true);
$onlyArgs = array_values(preg_grep('~^only=~', $args ?? []));
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod', 'early'], $onlyArgs);
if ($unknown || count($onlyArgs) > 1) WP_CLI::error('Unknown or repeated argument(s): ' . implode(', ', $unknown ?: $onlyArgs) . ' — nothing written. Allowed: dry, rollback, prod, early, only=<group>[,<group>].');
// Staging (dti.amon.id) only unless `prod` is passed. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
if (!$dry && $host !== 'dti.amon.id' && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if (!$dry && $prod && !$onlyArgs) WP_CLI::error('A prod write needs only=<group>: the groups have different go-live dates. Nothing written.');
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaPrefix = '_dti_prev_kutipanai_content_'; // + group
$posts = [ // group => [post id, slug, earliest go-live, [label => [old, new], …]]
  '7B' => [5685, 'biaya-tanda-tangan-digital-indonesia-2026', '2026-12-23', [
    '7B' => ["<!-- wp:paragraph -->\r\n<p>Dua penawaran <strong>tanda tangan digital</strong> bisa tampak jauh berbeda,",
     '<div class="dti-snippet-answer" style="margin:0 0 24px;padding:16px 20px;border-left:4px solid #E85A5A;background:#fdf6f6;border-radius:6px"><strong>Jawaban singkat:</strong> Biaya tanda tangan digital bergantung pada jumlah dokumen, jumlah peristiwa penandatanganan, kebutuhan integrasi, dan cakupan layanan. Bandingkan penawaran dengan memisahkan biaya awal dari biaya berulang, lalu bagi totalnya dengan jumlah dokumen yang benar-benar diproses pada periode yang sama. Bea Meterai dihitung terpisah dan hanya untuk dokumen yang terutang.</div>'
     . "\n\n<!-- wp:paragraph -->\r\n<p>Dua penawaran <strong>tanda tangan digital</strong> bisa tampak jauh berbeda,"],
  ]],
  '6' => [5233, 'simrs-rumah-sakit-panduan-lengkap', '2027-01-02', [
    '6A' => ['Definisi ini berasal dari Peraturan Menteri Kesehatan Nomor 82 Tahun 2013 tentang Sistem Informasi Manajemen Rumah Sakit, yang sekaligus mewajibkan setiap rumah sakit menyelenggarakan SIMRS.',
     'Definisi ini berasal dari Peraturan Menteri Kesehatan Nomor 82 Tahun 2013, yang sudah dicabut oleh Permenkes Nomor 6 Tahun 2026 tentang Rumah Sakit. Pasal 74 ayat (1) Permenkes 6/2026 mewajibkan setiap rumah sakit melakukan pencatatan dan pelaporan semua kegiatan penyelenggaraan rumah sakit dalam sistem informasi kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional.'],
    '6B' => ['<li><strong>Permenkes 82/2013</strong> — kewajiban menyelenggarakan SIMRS beserta arsitektur minimalnya.</li>',
     '<li><strong>Permenkes 6/2026 tentang Rumah Sakit</strong>: kewajiban pencatatan dan pelaporan dalam sistem informasi kesehatan yang terintegrasi dengan sistem nasional (Pasal 74). Peraturan yang berlaku sejak 12 Juni 2026 ini mencabut Permenkes 82/2013 tentang SIMRS (Pasal 84 huruf h).</li>'],
    '6C' => ['Ya. Permenkes 82/2013 mewajibkan setiap rumah sakit menyelenggarakan Sistem Informasi Manajemen Rumah Sakit. Kewajiban ini kemudian diperkuat Permenkes 24/2022 yang mewajibkan rekam medis elektronik, sehingga pencatatan berbasis kertas saja tidak lagi memadai.',
     'Permenkes 6/2026 Pasal 74 mewajibkan setiap rumah sakit mencatat dan melaporkan semua kegiatannya dalam sistem informasi kesehatan yang terintegrasi dengan Sistem Informasi Kesehatan Nasional. Permenkes 82/2013, yang dulu mengatur SIMRS secara khusus, sudah dicabut. Rekam medis elektronik diwajibkan oleh Permenkes 24/2022. Rumah sakit diberi waktu paling lama dua tahun sejak 12 Juni 2026 untuk menyesuaikan diri dengan Permenkes 6/2026, sedangkan RS kelas D pratama yang perizinan berusahanya sudah ada sebelum tanggal itu paling lama empat tahun (Pasal 83).'],
  ]],
  '9' => [5301, 'tanda-tangan-elektronik-vs-tanda-tangan-basah', '2026-12-26', [
    '9A' => ['<p>Pasal 5 ayat (4) UU ITE mengecualikan dua kategori: surat yang menurut undang-undang harus dibuat dalam bentuk tertulis, serta surat beserta dokumennya yang menurut undang-undang harus dibuat dalam bentuk akta notaril atau akta yang dibuat oleh pejabat pembuat akta. Akta notaris, akta PPAT, dan sebagian dokumen keimigrasian karenanya masih memerlukan tanda tangan basah di hadapan pejabat berwenang. Selalu periksa ketentuan sektoral sebelum menghapus jalur kertas sepenuhnya.</p>',
     '<p>Sejak diubah oleh UU 1/2024, Pasal 5 ayat (4) UU ITE memberi pengecualian dalam hal diatur lain dalam undang-undang. Rumusan lama yang menyebut dua kategori dokumen tidak lagi tercantum. Untuk akta notaris, akta PPAT, dan dokumen lain yang bentuknya diatur khusus, periksa peraturan terkait dan tanyakan ke pejabat berwenang sebelum menghapus jalur kertas.</p>'],
    '9B' => ['<p>Pasal 5 ayat (4) UU ITE mengecualikan surat yang menurut undang-undang harus berbentuk tertulis serta surat dan dokumen yang harus dibuat dalam bentuk akta notaril atau akta pejabat pembuat akta. Akta notaris dan akta PPAT termasuk di dalamnya. Periksa juga ketentuan sektoral yang berlaku di bidang usaha Anda.</p>',
     '<p>Tergantung undang-undang yang mengatur dokumennya. UU ITE sendiri tidak lagi memuat daftarnya. Setelah diubah UU 1/2024, Pasal 5 ayat (4) merujuk ke undang-undang lain yang mengatur berbeda. Contohnya akta notaris: Pasal 16 ayat (1) huruf m UU Jabatan Notaris, sebagaimana diubah UU 2/2014, mengatur akta dibacakan di hadapan penghadap dan ditandatangani saat itu juga oleh penghadap, saksi, dan notaris. Untuk akta PPAT dan dokumen lain, periksa peraturan yang mengaturnya.</p>'],
    '9C figure' => ['Dokumen yang dikecualikan Pasal 5 ayat (4) UU ITE, mis. akta notaris',
     'Dokumen yang bentuknya diatur khusus oleh undang-undang lain'],
    '9C closing' => ['Sisakan tanda tangan basah untuk kategori dokumen yang memang dikecualikan Pasal 5 ayat (4) UU ITE, dan',
     'Sisakan tanda tangan basah untuk dokumen yang diatur lain oleh undang-undang, dan'],
    '9D' => ['Kewajiban dan ekspektasi itu muncul dari kombinasi regulasi sektoral dan penilaian risiko internal.',
     'Pasal 17 ayat (2a) UU ITE, yang disisipkan UU 1/2024, mengatur bahwa transaksi elektronik yang memiliki risiko tinggi bagi para pihak menggunakan tanda tangan elektronik yang diamankan dengan sertifikat elektronik. Penjelasannya mencontohkan transaksi keuangan yang tidak dilakukan dengan tatap muka secara fisik. Di luar itu, periksa regulasi sektoral dan penilaian risiko internal.'],
    '9F opening' => ['gambar hasil pindaian tanda tangan basah yang ditempelkan ke berkas PDF <strong>bukan</strong> tanda tangan elektronik dalam pengertian hukum. Ia tidak terikat',
     'gambar hasil pindaian tanda tangan basah yang ditempelkan ke berkas PDF tidak otomatis memenuhi syarat Pasal 11 UU ITE, dan sulit dipakai untuk membuktikan siapa yang menandatangani atau apakah dokumen berubah. Ia tidak terikat'],
    '9F figure' => ['Gambar hasil pindaian tanda tangan basah yang ditempel pada PDF tidak termasuk kategori mana pun sebagai tanda tangan elektronik menurut PP 71/2019.',
     'Gambar hasil pindaian tanda tangan basah yang ditempel pada PDF tidak otomatis memenuhi syarat Pasal 11 UU ITE, dan sulit dipakai untuk membuktikan siapa yang menandatangani atau apakah dokumen berubah.'],
    '9F FAQ' => ['Tidak dalam pengertian PP 71/2019. Gambar pindaian tidak terikat secara kriptografis pada isi dokumen, tidak dapat membuktikan siapa yang membubuhkannya, dan tidak menunjukkan apakah dokumen berubah setelah ditandatangani.',
     'Belum tentu. Gambar pindaian tidak otomatis memenuhi syarat Pasal 11 UU ITE, dan sulit dipakai untuk membuktikan siapa yang menandatangani atau apakah dokumen berubah. Gambar itu tidak terikat secara kriptografis pada isi dokumen.'],
  ]],
  '11' => [5189, 'pemusnahan-data-perbankan-pojk-padk', '2027-01-25', [
    '11A' => ['Pasal 43 mewajibkan pengendali data menghapus atau memusnahkan data pribadi ketika masa retensi berakhir, tujuan pemrosesan tercapai, atau persetujuan ditarik.',
     'Pasal 43 mewajibkan pengendali data pribadi menghapus data pribadi, antara lain ketika data itu tidak lagi diperlukan atau persetujuan ditarik. Pasal 44 mewajibkan pengendali memusnahkannya, antara lain ketika masa retensi habis dan data berketerangan dimusnahkan menurut jadwal retensi arsip.'],
    '11D' => ['Sekadar membuang perangkat lama tidak memenuhi standar itu.</p>',
     'Sekadar membuang perangkat lama tidak memenuhi standar itu. Lampiran I PADK 1/2026, pada bagian pemusnahan perangkat keras dan perangkat lunak, meminta bank memperhatikan antara lain masa retensi, kepastian bahwa data sensitif sudah dihapus atau dimusnahkan, metode yang sesuai dengan klasifikasi aset TI seperti degaussing atau shredding, dan persetujuan yang memadai.</p>'],
  ]],
  '11B' => [5189, 'pemusnahan-data-perbankan-pojk-padk', '2027-01-25', [ // only together with 11C
    '11B' => ['NIST Special Publication 800-88 Rev.1 (Guidelines for Media Sanitization).',
     'NIST Special Publication 800-88 Rev. 2 (Guidelines for Media Sanitization), yang menggantikan Rev. 1 pada September 2025.'],
  ]],
];
if ($onlyArgs) {
  $only = explode(',', substr($onlyArgs[0], 5));
  if ($bad = array_diff($only, array_map('strval', array_keys($posts)))) WP_CLI::error('Unknown group(s) in only=: ' . implode(', ', $bad) . ' — nothing written. Groups: ' . implode(', ', array_keys($posts)) . '.');
  $posts = array_intersect_key($posts, array_flip($only));
}

// Groups before their go-live date: refused on prod before anything is written, unless `early`. Rollback is never held.
$held = [];
if ($host !== 'dti.amon.id' && !$rollback) foreach ($posts as $group => [$id, , $earliest]) if (wp_date('Y-m-d') < $earliest) $held[] = "$group ($id, from $earliest)";
if ($held && !$early && !$dry) WP_CLI::error('Before the go-live date: ' . implode(', ', $held) . ' — nothing written. Append `early` only if Nico chose an earlier date.');
if ($held) WP_CLI::warning(($early ? 'Before the go-live date, `early` passed: ' : 'A prod write now would be refused for: ') . implode(', ', $held));
if (isset($posts['11B']) && !$rollback) WP_CLI::warning('11B may only be released together with 11C (Datasan), which this script does not contain.');

// Applies every change whose new text is not there yet and whose old text is there exactly once. Returns [content, changes
// made, messages], or null content when an old text occurs more than once (ambiguous: the post must not be written at all).
$apply = static function (string $c, array $changes): array {
  $done = []; $msg = [];
  foreach ($changes as $label => [$old, $new]) {
    if (strpos($c, $new) !== false) { $msg[] = "$label: already applied"; continue; }
    $n = substr_count($c, $old);
    if ($n > 1) return [null, [], ["$label: old text found $n times (need exactly 1)"]];
    if ($n === 0) {
      $msg[] = "$label: old text NOT found and new text not there either — edited since? check by hand";
      continue;
    }
    $c = str_replace($old, $new, $c);
    $done[$label] = [$old, $new];
  }
  return [$c, $done, $msg];
};
// Number of rank-math/faq-block comments whose JSON decodes to a questions list, or null when one of them does not.
$faqOk = static function (string $c): ?int {
  $total = substr_count($c, '<!-- wp:rank-math/faq-block');
  if (preg_match_all('~<!-- wp:rank-math/faq-block (\{.*?\}) /?-->~s', $c, $m) !== $total) return null;
  foreach ($m[1] as $json) if (empty(json_decode($json, true)['questions'])) return null;
  return $total;
};
$purge = static function (int $id): void {
  if (class_exists('WPO_Page_Cache') && method_exists('WPO_Page_Cache', 'delete_single_post_cache')) {
    if (WPO_Page_Cache::delete_single_post_cache($id)) WP_CLI::log("$id: WP-Optimize page cache for this post purged");
    else WP_CLI::log("$id: no WP-Optimize page cache to purge (or the purge failed) — check the public page");
  } else WP_CLI::log("$id: WP-Optimize page cache not active — nothing to purge");
};
$write = static function (int $id, string $content): void { // stops the run on failure; posts already logged as done stay written
  $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($content)], true);
  if (is_wp_error($r) || !$r) WP_CLI::error("$id: " . (is_wp_error($r) ? $r->get_error_message() : 'update returned 0') . ' — run stopped');
  clean_post_cache($id);
  if (get_post($id)->post_content !== $content) WP_CLI::error("$id: stored content differs from what was sent (a save filter?) — run stopped, check this post; old content is in the WP revision and, unless rolled back, the backup meta");
};

$changed = 0;
foreach ($rollback ? array_reverse($posts, true) : $posts as $group => [$id, $slug, , $changes]) {
  $metaKey = $metaPrefix . $group;
  $p = get_post($id);
  if (!$p || $p->post_type !== 'post' || $p->post_name !== $slug) { WP_CLI::warning("$id missing or slug mismatch (" . ($p ? $p->post_name : 'no post') . ') — skipped'); continue; }
  $c = $p->post_content;

  if ($rollback) {
    if (!metadata_exists('post', $id, $metaKey)) { WP_CLI::log("$id: no backup of group $group — nothing to roll back"); continue; }
    $prev = (string) get_post_meta($id, $metaKey, true);
    if ($c !== $prev) {
      if ($prev === '' || $apply($prev, $changes)[0] !== $c) { WP_CLI::warning("$id: content was edited after this script wrote it (or the backup is empty) — refused; undo by hand or restore the WP revision"); continue; }
      if (!$dry) { $write($id, $prev); $purge($id); }
    }
    if (!$dry) delete_post_meta($id, $metaKey); // backup consumed: a later run takes a fresh one
    $changed++;
    WP_CLI::success(($dry ? '[dry] ' : '') . "$id: group $group rolled back to the backup");
    continue;
  }

  if ($p->post_status !== 'publish') { WP_CLI::warning("$id is {$p->post_status}, not published — skipped"); continue; }
  [$out, $done, $msg] = $apply($c, $changes);
  foreach ($msg as $m) strpos($m, 'already applied') !== false ? WP_CLI::log("$id: $m") : WP_CLI::warning("$id: $m");
  if ($out === null) { WP_CLI::warning("$id: ambiguous — nothing written for this post"); continue; }
  if (!$done) { WP_CLI::log("$id: nothing to change"); continue; }
  $faq = $faqOk($out);
  if ($faq === null) { WP_CLI::warning("$id: FAQ block JSON would not decode after the change — nothing written for this post"); continue; }
  if ($faq) WP_CLI::log("$id: FAQ block JSON valid after the change ($faq block)");
  if (!$dry) {
    // An existing backup is the older original (a previous partial run): keep it.
    if (!metadata_exists('post', $id, $metaKey) && !add_post_meta($id, $metaKey, wp_slash($c), true)) WP_CLI::error("$id: backup meta could not be written — run stopped, this post not changed");
    if (!metadata_exists('post', $id, $metaKey) || get_post_meta($id, $metaKey, true) === '') WP_CLI::error("$id: backup meta is empty — run stopped, this post not changed");
    $write($id, $out);
    $purge($id);
  }
  $changed++;
  foreach ($done as $label => [$old, $new]) WP_CLI::log("$id [$label]\n  - $old\n  + $new");
  WP_CLI::success(($dry ? '[dry] ' : '') . "$id: group $group, " . count($done) . ' of ' . count($changes) . ' change(s) applied');
}
WP_CLI::log(($dry ? '[dry] ' : '') . "groups " . ($rollback ? 'rolled back' : 'changed') . ": $changed of " . count($posts));
