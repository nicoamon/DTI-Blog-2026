<?php
defined('WP_CLI') && WP_CLI || exit; // WP-CLI only
/** 25 Des 2026 (BLC7): NIST SP 800-88 Rev. 2 corrections, "Degaussing vs Shredding" link cleanup and removal of the
 *  "tersertifikasi" claim (briefs of amon-dti-marketing 24 and 25 Des, legal review of amon-na-legal 24 Des, par. 4 and 7).
 *  Only post_content changes, by exact string replacement. Title, slug and SEO meta are never touched, and
 *  only one heading changes: 5223 "Penghancuran fisik" (marketing 25 Des), with an explicit id = slug of the old text. Every
 *  sentence before/after: vault DTI/Sprint-2026-12-18/Paket-BLC7-NIST-Rev2-2026-12-25.md.
 *  SCOPE
 *    1. NIST Rev. 2: 5189, 5197, 5223, 5305, 5544, 5670, 5165 (5165 also PP 33/2026 Pasal 86-88), tables and FAQ in 5622
 *       and 5713, "Rev. 1" in 5309 and 5225.
 *    2. Links: 5878, 6015 old slug -> 5223; link text in 5189, 5197, 5305, 5309, 5544 = title of 5223; 5223 no longer links itself.
 *    3. "tersertifikasi": title of the dti-product-cta box in 14 posts, link text in 5165 and 5166, degaussing link in 5309 and 5544,
 *       and the group "sertifikat" (8 posts, see $grup; can be dropped as a whole; approved by marketing 25 Des). Also link text in
 *       4805, the box title in 5166, and "dari DTI" dropped from the box link in 13 posts.
 *  SOURCES (read in full text 25 Des 2026)
 *    NIST SP 800-88r2 (Sep 2025): 3.1.2 degaussing = purge, not an approved destroy technique; 3.1.3 "Pulverize and shred
 *      techniques for ISM should be avoided for anything but the lowest security categories of data"; 4.3 and Fig. 1 decision flow.
 *    NIST FAQ (16 Jul 2026): Q2 techniques per media -> IEEE 2883; Q6 single overwrite pass; Q8 degaussing; Q10 medium/high.
 *    3.2.2 (r2): cryptographic erase may not be acceptable when confidentiality must last decades.
 *    PP 33/2026 (5165 and 5622 checked by amon-na-legal 25 Des, legal review par. 12): Pasal 84 (1) a-d; Pasal 86 (2) f-g, 149 (1), 87 (3)-(5), 88, 225. "Purge first" is DTI's advice, not NIST's: the text says so and names Fig. 1.
 *  RULES: each old text must be there exactly once (or its new text exactly once = already applied). Anything else skips the
 *  whole post with a warning. The slug must match, and the status too (5164 and 5166 are drafts; on staging any status is accepted).
 *  DATE GATE: 5165 is not written before 2027-01-18 (Asia/Jakarta): its text says PP 33/2026 is in force. `force` lifts the gate on staging only, never on prod.
 *  BACKUP: old post_content in meta _dti_prev_blc7_content, taken before the first write. ROLLBACK restores it and removes the
 *  meta, but only if the post still holds exactly what this script wrote; otherwise the post is refused (fix by hand or use
 *  the WP revision). wp_update_post bumps post_modified; rollback does not restore that date.
 *  OTHER SCRIPT: apply-kutipan-ai-blog.php also edits 5189. Its group 11B has the same new text as the Rev. 2 change here, so
 *  it reports "already applied" afterwards. Roll back the script that wrote last first.
 *  Back up the DB before a `prod` run (not done by this script).
 *  humanizer: humanizer-amon@1.0.0
 *  wp eval-file <this file> --user=<admin> [dry] [only=<id,id>] [force] | rollback [dry] [only=<id,id>]
 *  (+ `prod` outside staging, only with Nico's ACC) */
$dry = in_array('dry', $args ?? [], true);
$rollback = in_array('rollback', $args ?? [], true);
$prod = in_array('prod', $args ?? [], true);
$force = in_array('force', $args ?? [], true);
$onlyArgs = array_values(preg_grep('~^only=~', $args ?? []));
$unknown = array_diff($args ?? [], ['dry', 'rollback', 'prod', 'force'], $onlyArgs);
if ($unknown || count($onlyArgs) > 1) WP_CLI::error('Unknown or repeated argument(s): ' . implode(', ', $unknown ?: $onlyArgs) . ' — nothing written. Allowed: dry, rollback, prod, force, only=<id>[,<id>].');
// Staging (dti.amon.id) only unless `prod` is passed. A dry run is read-only and allowed anywhere.
$host = strtolower((string) wp_parse_url(home_url(), PHP_URL_HOST));
$staging = $host === 'dti.amon.id';
if (!$dry && !$staging && !$prod) WP_CLI::error("Host '$host' is not staging (dti.amon.id) — append `prod` only with Nico's ACC. Nothing written.");
if ($force && !$staging) WP_CLI::error('`force` (writes 5165 before its date) works on staging only. Nothing written.');
if ($prod) WP_CLI::warning("`prod` passed (host '$host'): writing to production needs Nico's ACC (AskUserQuestion) that names every changed sentence.");
if (!$dry && !current_user_can('unfiltered_html')) WP_CLI::error('Run with --user=<admin> (needs unfiltered_html): without it wp_update_post re-filters the whole post through kses. Nothing written.');

$metaKey = '_dti_prev_blc7_content';
$notBefore = [5165 => '2027-01-18']; // id => first day a write is allowed, Asia/Jakarta
$drafts = [5164, 5166];

$cta = ['<strong>Butuh pemusnahan data yang tersertifikasi?</strong>', '<strong>Perlu memusnahkan data di HDD atau SSD?</strong>'];
$ctaLink = ['<strong>jasa pemusnahan data HDD dan SSD dari DTI</strong></a>', '<strong>jasa pemusnahan data HDD dan SSD</strong></a>'];
$jasaLink = ['<strong>jasa pemusnahan data tersertifikasi</strong>', '<strong>jasa pemusnahan data</strong>'];
$degaussLink = ['>Jasa degaussing on-site tersertifikasi</a>', '>Jasa degaussing on-site</a>'];
$bacaJuga = ['>Degaussing vs Shredding: Cara Memusnahkan Data HDD dan SSD</a></li>', '>Degaussing vs Penghancuran Fisik vs Crypto-Erase: Panduan</a></li>'];
$ssdFaq = 'Untuk SSD berisi data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan.';

$posts = [ // id => [slug, [label => [old, new], …]]
  5189 => ['pemusnahan-data-perbankan-pojk-padk', [
    'Rev. 2' => ['NIST Special Publication 800-88 Rev.1 (Guidelines for Media Sanitization).',
      'NIST Special Publication 800-88 Rev. 2 (Guidelines for Media Sanitization), yang menggantikan Rev. 1 pada September 2025.'],
    'Purge row' => ['(mis. cryptographic erase, secure erase).',
      '(mis. cryptographic erase, secure erase, atau degaussing untuk media magnetik).'],
    'Destroy row' => ['Penghancuran fisik media, seperti penghancuran (shredding) atau degaussing, sehingga media tidak dapat digunakan lagi.',
      'Penghancuran fisik media, seperti peleburan, insinerasi, atau shredding, sehingga data tidak dapat dipulihkan dan media tidak dapat digunakan lagi.'],
    'purge first' => ['tingkat Purge atau Destroy umumnya menjadi batas minimal.</p>',
      "tingkat Purge atau Destroy umumnya menjadi batas minimal. NIST Rev. 2 menyarankan shredding dihindari kecuali untuk data berkategori keamanan terendah. Karena itu, untuk data nasabah kami menyarankan purge yang terverifikasi sebelum penghancuran fisik. Saran ini berbeda dari Gambar 1 NIST Rev. 2, yang langsung mengarah ke Destroy untuk media yang tidak dipakai lagi dan untuk data berkategori tinggi yang keluar dari kendali organisasi. Untuk mengikuti alur NIST, lanjutkan ke Destroy. $ssdFaq</p>"],
    'Baca juga' => $bacaJuga,
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5197 => ['data-sanitization-rumah-sakit-lindungi-data-pasien', [
    'Rev. 2' => ['<td>NIST SP 800-88 Rev. 1</td>', '<td>NIST SP 800-88 Rev. 2</td>'],
    'Purge item' => ['Memakai teknik seperti <em>cryptographic erase</em> atau perintah <em>secure erase</em> bawaan perangkat, sehingga',
      'Memakai teknik seperti <em>cryptographic erase</em>, perintah <em>secure erase</em> bawaan perangkat, atau degaussing untuk media magnetik, sehingga'],
    'Destroy item' => ['Menghancurkan media secara fisik (shredding, degaussing untuk media magnetik, atau incineration) sampai tidak lagi berfungsi.',
      'Menghancurkan media secara fisik (peleburan, insinerasi, atau shredding) sampai data tidak dapat dipulihkan dan media tidak lagi berfungsi.'],
    'purge first' => ['Pada media semacam ini, <em>cryptographic erase</em> atau penghancuran fisik lebih dapat diandalkan.',
      "Pada media semacam ini, <em>cryptographic erase</em> lebih dapat diandalkan bila syaratnya terpenuhi. NIST juga mengingatkan bahwa cryptographic erase bisa tidak memadai untuk data yang kerahasiaannya perlu dijaga puluhan tahun. Selain itu, NIST Rev. 2 menyarankan shredding dihindari kecuali untuk data berkategori keamanan terendah. Untuk media berisi data pasien, DTI menyarankan purge yang terverifikasi sebelum penghancuran fisik. Alur NIST di Gambar 1 berbeda: media yang tidak dipakai lagi dan data berkategori tinggi yang keluar dari kendali organisasi langsung diarahkan ke Destroy. Untuk mengikutinya, lanjutkan ke Destroy. $ssdFaq"],
    'FAQ SSD' => ['Pilihan yang lebih andal adalah cryptographic erase, perintah secure erase bawaan perangkat, atau penghancuran fisik untuk media yang berisi data paling sensitif atau sudah rusak.',
      'Pilihan yang lebih andal adalah cryptographic erase atau perintah secure erase bawaan perangkat, lalu penghancuran fisik bila kebijakan rumah sakit mensyaratkannya. Bila SSD rusak sehingga purge tidak bisa dijalankan, FAQ NIST mengarahkan ke insinerasi atau peleburan untuk data berkategori menengah dan tinggi.'],
    'Baca juga' => $bacaJuga,
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5223 => ['degaussing-vs-penghancuran-fisik-vs-crypto-erase', [
    'snippet' => ['gunakan crypto-erase pada drive terenkripsi penuh atau penghancuran fisik dengan ukuran partikel kecil. Penghancuran fisik berlaku untuk semua media, namun menghilangkan opsi penggunaan ulang.</div>',
      'gunakan perintah sanitize bawaan perangkat, atau crypto-erase pada drive terenkripsi penuh. Penghancuran fisik berlaku untuk semua media, namun menghilangkan opsi penggunaan ulang. Untuk data sensitif, kami menyarankan purge yang terverifikasi lebih dulu.</div>'],
    'Rev. 2' => ['<strong>NIST SP 800-88 Rev. 1</strong>', '<strong>NIST SP 800-88 Rev. 2</strong>'],
    'Destroy definition' => ['<em>Destroy</em> (media tidak lagi dapat digunakan sama sekali). Ketiga metode yang kita bahas jatuh pada tingkatan yang berbeda.',
      '<em>Destroy</em> (data tidak dapat dipulihkan dan media tidak lagi dapat digunakan). Degaussing dan crypto-erase tergolong Purge, sedangkan penghancuran fisik tergolong Destroy.'],
    'heading' => ['<h3>Penghancuran fisik: paling universal, paling final</h3>',
      '<h3 id="penghancuran-fisik-paling-universal-paling-final">Penghancuran fisik: kapan dipakai dan apa batasnya</h3>'],
    'physical destruction' => ['Namun ukuran partikel menentukan efektivitasnya. Pada HDD, potongan berukuran sentimeter sudah cukup karena data tersebar di seluruh permukaan piringan. Pada SSD, satu chip NAND seukuran kuku dapat menampung ratusan gigabita; potongan sebesar itu masih berpotensi dibaca secara forensik. Karena itu penghancuran SSD menuntut ukuran partikel yang jauh lebih kecil.',
      'Namun hasilnya bergantung pada teknik dan ukuran partikel. NIST Rev. 2 menyarankan shredding dan pulverisasi dihindari kecuali untuk data berkategori keamanan terendah, karena kerapatan data pada media modern bisa membuat teknik itu tidak efektif. Pada SSD, satu chip NAND seukuran kuku dapat menampung ratusan gigabita, sehingga potongan yang terlalu besar masih berpotensi dibaca secara forensik.'],
    'self link' => ['Pembahasan lebih rinci mengenai perbandingan dua metode ini dapat Anda baca pada artikel <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">Degaussing vs Shredding: Cara Memusnahkan Data HDD dan SSD</a>.</p>',
      "Untuk data sensitif, kami menyarankan purge yang terverifikasi sebelum penghancuran fisik. Gambar 1 di NIST Rev. 2 tidak memakai urutan ini: diagramnya langsung mengarah ke Destroy untuk media yang tidak dipakai lagi dan untuk data berkategori tinggi yang keluar dari kendali organisasi. Untuk mengikutinya, lanjutkan ke Destroy.</p>"],
    'SSD route 2' => ['<strong>Penghancuran fisik dengan ukuran partikel kecil</strong> — dipilih bila drive berisi data berklasifikasi tinggi, bila perintah sanitasi gagal atau tidak didukung firmware, atau bila drive sudah tidak dapat dikenali sistem.</li>',
      '<strong>Penghancuran fisik</strong>: dipilih bila kebijakan Anda mensyaratkannya, bila perintah sanitasi gagal atau tidak didukung firmware, atau bila drive sudah tidak dapat dikenali sistem. Untuk SSD berisi data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan.</li>'],
    'combined' => ['Pendekatan paling matang justru menggabungkan keduanya: crypto-erase',
      'Untuk data sensitif, kami menyarankan keduanya digabung: crypto-erase'],
    'figure' => ['<small>Penghancuran fisik dengan partikel kecil — kategori Destroy; media tidak dapat dipakai ulang</small>',
      '<small>Penghancuran fisik, kategori Destroy; insinerasi atau peleburan untuk data berkategori menengah dan tinggi. Media tidak dapat dipakai ulang</small>'],
    'FAQ SSD' => ['Untuk SSD, gunakan crypto-erase melalui perintah sanitasi bawaan perangkat atau penghancuran fisik dengan ukuran partikel kecil.',
      'Untuk SSD, gunakan crypto-erase melalui perintah sanitasi bawaan perangkat, lalu penghancuran fisik bila kebijakan Anda mensyaratkannya.'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5305 => ['degausser-vs-shredder-vs-software-wipe', [
    'Rev. 2' => ['NIST SP 800-88 Rev. 1, <em>Guidelines for Media Sanitization</em>.', 'NIST SP 800-88 Rev. 2, <em>Guidelines for Media Sanitization</em>.'],
    'Destroy paragraph' => ['Menghancurkan media secara fisik sehingga tidak dapat digunakan lagi — shredding, disintegrasi, atau insinerasi. Media tidak dapat dipakai ulang, dan verifikasi dilakukan atas ukuran partikel serta rantai kustodi, bukan atas pembacaan sektor.</p>',
      'Menghancurkan media secara fisik sehingga data tidak dapat dipulihkan dan media tidak dapat digunakan lagi, misalnya dengan peleburan, insinerasi, disintegrasi, atau shredding. Verifikasi dilakukan atas sisa media serta rantai kustodi, bukan atas pembacaan sektor. Rev. 2 menyarankan shredding dan pulverisasi dihindari kecuali untuk data berkategori keamanan terendah.</p>'],
    'table effective' => ['<td>Semua jenis media, termasuk SSD, chip, kartu memori</td>',
      '<td>Dapat diterapkan ke semua jenis media; efektivitasnya bergantung pada kategori data</td>'],
    'table' => ['<td>SSD, flash drive, memori NAND</td><td>—</td>',
      '<td>SSD, flash drive, memori NAND</td><td>Data berkategori menengah dan tinggi: FAQ NIST menilai shredding tidak efektif</td>'],
    'purge first' => ['kombinasi crypto-erase diikuti penghancuran fisik memberikan margin keamanan terbaik.',
      "kami menyarankan crypto-erase yang terverifikasi sebelum penghancuran fisik. NIST Rev. 2 punya alur sendiri di Gambar 1, yang langsung mengarah ke Destroy untuk media yang tidak dipakai lagi dan untuk data berkategori tinggi yang keluar dari kendali organisasi. Untuk mengikutinya, lanjutkan ke Destroy. $ssdFaq"],
    'link text' => ['ulasan <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs shredding untuk HDD dan SSD</a> serta perbandingan <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing, penghancuran fisik, dan crypto-erase</a>.</p>',
      'ulasan <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs penghancuran fisik vs crypto-erase</a>.</p>'],
    'broken HDD' => ['degaussing atau shredding; software wipe tidak dapat menjangkau media yang tidak merespons.</li>',
      'degaussing, lalu penghancuran fisik bila kebijakan mensyaratkannya; software wipe tidak dapat menjangkau media yang tidak merespons.</li>'],
    'SSD item' => ['perintah sanitasi firmware atau crypto-erase; shredding untuk klasifikasi tinggi. Jangan gunakan degausser.',
      'perintah sanitasi firmware atau crypto-erase, lalu penghancuran fisik bila kebijakan mensyaratkannya. Jangan gunakan degausser.'],
    'figure SSD' => ['<span class="sit">Klasifikasi tinggi</span>Penghancuran fisik partikel kecil</div>',
      '<span class="sit">Klasifikasi tinggi</span>Purge terverifikasi, lalu penghancuran fisik</div>'],
    'figure broken HDD' => ['<span class="sit">HDD / tape</span>Degaussing atau shredding</div>',
      '<span class="sit">HDD / tape</span>Degaussing, lalu penghancuran fisik bila disyaratkan</div>'],
    'figure broken SSD' => ['<span class="sit">SSD / flash</span>Shredding</div>',
      '<span class="sit">SSD / flash</span>Insinerasi atau peleburan untuk data berkategori menengah dan tinggi</div>'],
    'FAQ SSD' => ['gunakan perintah sanitasi firmware, cryptographic erase, atau penghancuran fisik.',
      'gunakan perintah sanitasi firmware atau cryptographic erase, lalu penghancuran fisik bila kebijakan mensyaratkannya.'],
    'FAQ overwrite' => ['NIST SP 800-88 Rev. 1 menyatakan satu pass overwrite yang diverifikasi sudah memadai untuk kategori Clear.',
      'FAQ NIST SP 800-88 Rev. 2 menyebut overwrite pada kategori Clear umumnya cukup satu pass.'],
    'FAQ broken disk' => ['Gunakan degaussing untuk HDD magnetik atau shredding untuk semua jenis media, lalu pastikan nomor seri',
      'Gunakan degaussing untuk HDD magnetik. Untuk SSD rusak berisi data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan. Pastikan nomor seri'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5544 => ['nist-sp-800-88-vs-ieee-2883-standar-sanitasi-data', [
    'snippet' => ['NIST SP 800-88 adalah pedoman sanitasi media dari pemerintah AS (2014) dengan kerangka Clear, Purge, Destroy. IEEE 2883-2022 adalah standar teknis yang lebih baru, dirancang untuk media modern seperti SSD NVMe.',
      'NIST SP 800-88 adalah pedoman sanitasi media dari pemerintah AS dengan kerangka Clear, Purge, Destroy. Versi yang berlaku, Rev. 2, terbit September 2025. IEEE 2883-2022 adalah standar teknis untuk media modern seperti SSD NVMe, dan Rev. 2 merujuk ke standar ini untuk teknik per jenis media.'],
    'Rev. 2' => ['NIST Special Publication 800-88 Revision 1, "Guidelines for Media Sanitization", diterbitkan National Institute of Standards and Technology pada Desember 2014.',
      'NIST Special Publication 800-88, "Guidelines for Media Sanitization", diterbitkan National Institute of Standards and Technology. Revisi 1 terbit Desember 2014 dan sejak September 2025 digantikan Revisi 2.'],
    'Purge item' => ['Diperlukan bila media keluar dari kendali organisasi, contohnya',
      'Menurut Gambar 1 Revisi 2, tingkat ini berlaku untuk data berkategori rendah dan menengah pada media yang akan dipakai lagi dan keluar dari kendali organisasi, contohnya'],
    'Destroy item' => ['pemusnahan fisik seperti shredding atau incineration, sehingga media tidak dapat digunakan lagi sama sekali.</li>',
      'pemusnahan fisik seperti insinerasi, peleburan, atau shredding, sehingga data tidak dapat dipulihkan dan media tidak dapat digunakan lagi. Revisi 2 menyarankan shredding dan pulverisasi dihindari kecuali untuk data berkategori keamanan terendah. Untuk SSD berisi data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan. Degaussing tergolong Purge, bukan Destroy, walaupun drive-nya mati.</li>'],
    'purge first' => ['dokumen serah terima yang kami bahas di <a href="/blog/sertifikat-pemusnahan-data-fungsi-chain-of-custody/">anatomi sertifikat pemusnahan data</a>.</p>',
      'dokumen serah terima yang kami bahas di <a href="/blog/sertifikat-pemusnahan-data-fungsi-chain-of-custody/">anatomi sertifikat pemusnahan data</a>. Diagram Revisi 2 (Gambar 1) langsung mengarah ke Destroy untuk media yang tidak dipakai lagi dan untuk data berkategori tinggi yang keluar dari kendali organisasi. Saran DTI berbeda: untuk data sensitif, lakukan purge yang terverifikasi sebelum penghancuran fisik.</p>'],
    'age' => ['Kelemahannya satu: usia. Revisi 1 terbit ketika SSD SATA masih barang baru dan NVMe belum lazim di pusat data. Panduan per jenis media di Appendix A tidak mengenal banyak teknologi simpan yang hari ini justru dominan.',
      'Kelemahan Revisi 1 adalah usianya. Dokumen itu terbit ketika SSD SATA masih barang baru dan NVMe belum lazim di pusat data. Panduan per jenis media di Appendix A tidak mengenal banyak teknologi simpan yang hari ini justru dominan. Revisi 2 menghapus lampiran itu dan merujuk ke standar industri seperti IEEE 2883 untuk teknik per jenis media.'],
    'convergence' => ['Perlu dicatat, IEEE 2883 tidak datang untuk menggusur NIST. NIST sendiri, dalam proses peninjauan SP 800-88 untuk revisi berikutnya, membuka masukan publik yang banyak mengarah pada penyelarasan dengan IEEE 2883. Arahnya konvergensi, bukan kompetisi.',
      'IEEE 2883 tidak menggusur NIST. Revisi 2 yang terbit September 2025 justru merujuk ke IEEE 2883 untuk teknik sanitasi per jenis media, sehingga keduanya dipakai berdampingan.'],
    'table head' => ['<th>NIST SP 800-88 Rev. 1</th>', '<th>NIST SP 800-88 Rev. 2</th>'],
    'table year' => ['<td>Tahun terbit</td><td>2014</td>', '<td>Tahun terbit</td><td>2025 (Rev. 1: 2014)</td>'],
    'table media' => ['<td>Terbatas, mendahului era NVMe</td>', '<td>Tidak merinci teknik per media, merujuk ke IEEE 2883</td>'],
    'table verification' => ['<td>Umum, berbasis sampling</td>',
      '<td>Verifikasi hasil dan validasi keputusan; sampling isi media tidak diharuskan kecuali oleh kebijakan organisasi</td>'],
    'ATM example' => ['jawaban "kami overwrite lalu shredding" jauh lebih kuat bila disertai rujukan level Purge atau Destroy menurut NIST SP 800-88, berikut',
      'jawaban "kami jalankan perintah sanitize bawaan drive lalu verifikasi hasilnya" jauh lebih kuat bila disertai rujukan level Purge menurut NIST SP 800-88, berikut'],
    'practice' => ['Prosedur yang hanya merujuk NIST 2014 berisiko', 'Prosedur yang masih memakai tabel teknik Revisi 1 (2014) berisiko'],
    'link text' => ['pilihannya kami bahas di <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs shredding untuk HDD dan SSD</a>',
      'pilihannya kami bahas di <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs penghancuran fisik vs crypto-erase</a>'],
    'FAQ replace' => ['sisi teknis yang tertinggal di NIST 2014, terutama', 'sisi teknis yang tertinggal di NIST Revisi 1 (2014), terutama'],
    'FAQ revision' => ['Proses revisi SP 800-88 yang berjalan pun mengarah pada penyelarasan dengan IEEE 2883.',
      'Revisi 2 (September 2025) kini merujuk ke IEEE 2883 untuk teknik per jenis media.'],
    'degaussing link' => $degaussLink,
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5670 => ['decommissioning-server-storage-checklist-keamanan-data', [
    'purge first' => ['tidak dapat dijangkau dari sistem operasi. Perbandingan metodenya',
      "tidak dapat dijangkau dari sistem operasi. NIST SP 800-88 Rev. 2 menyarankan shredding dihindari kecuali untuk data berkategori keamanan terendah. Karena itu, DTI menyarankan purge yang terverifikasi sebelum penghancuran fisik untuk data sensitif. Di Gambar 1 NIST Rev. 2, media yang tidak dipakai lagi dan data berkategori tinggi yang keluar dari kendali organisasi langsung diarahkan ke Destroy. Bila kebijakan Anda mengikuti alur itu, lanjutkan ke Destroy. $ssdFaq Perbandingan metodenya"],
    'HDD reuse' => ['<td>Overwrite terverifikasi (Clear) atau perintah sanitize firmware</td>',
      '<td>Perintah sanitize firmware (Purge). Overwrite terverifikasi (Clear) hanya bila dipakai ulang di internal dan datanya tidak berkategori tinggi</td>'],
    'SSD row' => ['<td>Shredding dengan ukuran partikel kecil, karena chip NAND tersebar di papan</td>',
      '<td>Perintah sanitize atau crypto-erase yang terverifikasi, lalu penghancuran fisik bila disyaratkan</td>'],
    'NVMe row' => ['<td>NVMe Sanitize (block erase/crypto erase)</td><td>Penghancuran fisik</td>',
      '<td>NVMe Sanitize (block erase/crypto erase)</td><td>NVMe Sanitize yang terverifikasi, lalu penghancuran fisik bila disyaratkan</td>'],
    'FAQ format' => ['Untuk HDD minimal diperlukan overwrite terverifikasi. Untuk SSD dan NVMe, gunakan perintah sanitize bawaan firmware atau crypto-erase.',
      'Untuk HDD yang keluar dari organisasi, gunakan perintah sanitize bawaan firmware, karena overwrite biasa hanya tergolong Clear. Untuk SSD dan NVMe, gunakan perintah sanitize bawaan firmware atau crypto-erase. Untuk data berkategori tinggi, Gambar 1 NIST Rev. 2 mengarah ke Destroy.'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5165 => ['kewajiban-pemusnahan-data-pribadi-uu-pdp', [
    'PP 33 Pasal 87' => ['<p>Setelah penghapusan atau pemusnahan dilakukan, <strong>Pasal 45</strong> mewajibkan pengendali data memberi tahu subjek data. Artinya organisasi perlu tahu persis data siapa yang dimusnahkan, kapan, dan dari media apa.</p>',
      '<p><strong>Pasal 45</strong> mewajibkan pengendali data memberi tahu subjek data tentang penghapusan dan pemusnahan data pribadinya. Artinya organisasi perlu tahu persis data siapa yang dimusnahkan, kapan, dan dari media apa. PP 33/2026, yang berlaku sejak Januari 2027, merinci waktunya. Untuk pemusnahan atas permintaan subjek data, pemberitahuan dilakukan paling lambat 3 x 24 jam setelah pemusnahan. Untuk keadaan lain dalam Pasal 84 ayat (1), misalnya masa retensi habis atau data diperoleh secara melawan hukum, pemberitahuan dilakukan dua kali: paling lambat 3 x 24 jam sebelum dan paling lambat 3 x 24 jam setelah pemusnahan (Pasal 87).</p>'],
    'technique by media' => ['dan memilih metodenya menurut jenis media.</p>', 'dan memilih tekniknya menurut jenis media.</p>'],
    'SSD row' => ['<td style="padding:10px">Crypto-erase terverifikasi atau shredder khusus SSD</td>',
      '<td style="padding:10px">Crypto-erase atau perintah sanitize bawaan yang terverifikasi, lalu penghancuran fisik bila disyaratkan</td>'],
    'tape row' => ['<td style="padding:10px">Degaussing atau penghancuran fisik</td>',
      '<td style="padding:10px">Degaussing, lalu penghancuran fisik bila disyaratkan</td>'],
    'purge first' => ['<p>Penghancuran fisik adalah cara paling kuat dan paling mudah dibuktikan, sehingga sering dipilih untuk data nasabah dan rekam medis. Tetapi ia bukan satu-satunya cara yang sah.</p>',
      "<p>Penghancuran fisik mudah dibuktikan secara visual, sehingga sering dipilih untuk data nasabah dan rekam medis. Tetapi ia bukan satu-satunya cara yang sah, dan NIST Rev. 2 menyarankan shredding dihindari kecuali untuk data berkategori keamanan terendah. Untuk data sensitif, kami menyarankan purge yang terverifikasi sebelum penghancuran fisik. Urutan ini saran DTI dan berbeda dari Gambar 1 NIST Rev. 2, yang langsung mengarah ke Destroy untuk media yang tidak dipakai lagi dan untuk data berkategori tinggi yang keluar dari kendali organisasi. Untuk mengikuti gambar itu, lanjutkan ke Destroy. $ssdFaq</p>"],
    'PP 33 Pasal 86' => ['sulit dipertahankan saat audit atau pemeriksaan. Minimal, simpan:</p>',
      'sulit dipertahankan saat audit atau pemeriksaan. PP 33/2026 Pasal 86 juga mensyaratkan laporan pemusnahan dalam berita acara dan audit berkala untuk memastikan data sudah dimusnahkan secara permanen. Minimal, simpan:</p>'],
    'step 4' => ['terbitkan Berita Acara per nomor seri, lalu kirim pemberitahuan ke subjek data bila diwajibkan.</li>',
      'terbitkan Berita Acara per nomor seri, dan beri tahu subjek data bila diwajibkan. Dalam beberapa keadaan, Pasal 87 PP 33/2026 juga mewajibkan pemberitahuan sebelum pemusnahan, jadi periksa hal ini sebelum pelaksanaan.</li>'],
    'FAQ evidence' => ['Sangat disarankan. Berita Acara Pemusnahan dan catatan chain of custody adalah bukti kepatuhan yang akan dicari auditor dan regulator.</p>',
      'Ya. PP 33/2026 Pasal 86 mensyaratkan laporan pemusnahan data pribadi dalam berita acara. Catatan chain of custody melengkapi buktinya bila media dipindahkan sebelum dimusnahkan.</p>'],
    'PP 33 Pasal 88' => ['Boleh, tetapi tanggung jawab tetap pada pengendali data. Pastikan vendor',
      'Boleh, tetapi tanggung jawab tetap pada pengendali data. Bila vendor ditunjuk sebagai prosesor data pribadi, pengendali harus memberi tahu dan memerintahkan pemusnahan kepadanya sebelum memberi tahu subjek data (PP 33/2026 Pasal 88). Pastikan vendor'],
    'service link' => $jasaLink,
  ]],
  5309 => ['apa-itu-degausser-cara-kerja-jenis-biaya', [
    'Rev. 2' => ['<p>NIST SP 800-88 Rev. 1 mengelompokkan', '<p>NIST SP 800-88 Rev. 2 mengelompokkan'],
    'FAQ SSD' => ['NIST SP 800-88 Rev. 1 secara eksplisit tidak menempatkan degaussing sebagai metode sanitasi untuk media flash.',
      'NIST SP 800-88 Rev. 2 menyatakan degaussing sebaiknya tidak dipakai untuk media non-magnetik seperti SSD.'],
    'reuse paragraph' => ['metode lain seperti overwrite terverifikasi atau cryptographic erase lebih tepat',
      'metode lain seperti perintah sanitize bawaan perangkat atau cryptographic erase lebih tepat'],
    'FAQ reuse' => ['Jika Anda berencana menjual kembali atau menggunakan ulang drive, pilih metode overwrite terverifikasi.',
      'Jika Anda berencana menjual kembali drive, gunakan perintah sanitize bawaan perangkat. Overwrite terverifikasi (Clear) hanya untuk pemakaian ulang di internal, bila datanya tidak berkategori tinggi.'],
    'link text' => ['perbandingan <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs shredding untuk HDD dan SSD</a>',
      'perbandingan <a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs penghancuran fisik vs crypto-erase</a>'],
    'degaussing link' => $degaussLink,
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5878 => ['pemusnahan-hard-drive-on-site-vs-off-site', [
    'old slug' => ['<a href="/blog/degaussing-vs-shredding-pemusnahan-data-hdd-ssd/">degaussing dan shredding untuk HDD dan SSD</a>',
      '<a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">degaussing vs penghancuran fisik vs crypto-erase</a>'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  6015 => ['alat-degausser-cara-memilih-kapasitas-media-bukti', [
    'old slug' => ['<a href="/blog/degaussing-vs-shredding-pemusnahan-data-hdd-ssd/">perbandingan degaussing dan shredding untuk HDD dan SSD</a>',
      '<a href="/blog/degaussing-vs-penghancuran-fisik-vs-crypto-erase/">perbandingan degaussing vs penghancuran fisik vs crypto-erase</a>'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5225 => ['sertifikat-pemusnahan-data-fungsi-chain-of-custody', [
    'Rev. 2' => ['NIST SP 800-88 Rev. 1 <em>Guidelines for Media Sanitization</em>.', 'NIST SP 800-88 Rev. 2 <em>Guidelines for Media Sanitization</em>.'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5622 => ['sanksi-uu-pdp-bukti-pemusnahan-data', [
    'HDD row' => ['<td>Overwrite terverifikasi (Purge), atau degaussing lalu penghancuran (Destroy)</td><td>Log overwrite per nomor seri,',
      '<td>Perintah sanitize dari firmware atau degaussing (Purge), lalu penghancuran fisik bila disyaratkan (Destroy)</td><td>Log perintah sanitize per nomor seri,'],
    'SSD row' => ['penghancuran hingga partikel kecil bila perangkat rusak</td>',
      'penghancuran fisik bila perangkat rusak. Untuk data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan</td>'],
    'broken SSD' => ['pilihan yang tersisa adalah penghancuran fisik sampai partikel kecil.</p>',
      'pilihan yang tersisa adalah penghancuran fisik. Untuk data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan.</p>'],
    'notification item' => ['<li>Catat pemberitahuan ke subjek data bila pemusnahan dilakukan atas permintaannya, sesuai Pasal 45.</li>',
      '<li>Catat pemberitahuan ke subjek data tentang pemusnahan, sesuai Pasal 45. Bila pemberitahuan itu dikecualikan, catat dasarnya menurut Pasal 50.</li>'],
    'FAQ HDD' => ['Untuk HDD, gunakan overwrite terverifikasi, degaussing, atau penghancuran.',
      'Untuk HDD, gunakan perintah sanitize dari firmware atau degaussing, lalu penghancuran fisik bila disyaratkan.'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5713 => ['sanitasi-data-perangkat-bekas-risiko-data-breach', [
    'sensitive row' => ['<td>Degaussing untuk media magnetik, penghancuran fisik untuk SSD dan flash</td>',
      "<td>Kami menyarankan purge yang terverifikasi lebih dulu (degaussing untuk media magnetik, perintah sanitize atau crypto-erase untuk SSD), lalu penghancuran fisik. $ssdFaq</td>"],
    'FAQ broken SSD' => ['opsi yang aman adalah penghancuran fisik hingga ukuran partikel yang memadai, disertai pencatatan nomor seri dan sertifikat.</p>',
      'opsi yang aman adalah penghancuran fisik, disertai pencatatan nomor seri dan sertifikat. Untuk data berkategori menengah dan tinggi, FAQ NIST mengarahkan ke insinerasi atau peleburan.</p>'],
    'CTA' => $cta,
    'CTA link' => $ctaLink,
  ]],
  5860 => ['itad-alur-inventaris-aset-sertifikat-pemusnahan', ['CTA' => $cta, 'CTA link' => $ctaLink]],
  5164 => ['degaussing-vs-shredding-pemusnahan-data-hdd-ssd', ['CTA' => $cta]],
  5166 => ['anatomi-sertifikat-pemusnahan-data', [
    'box title' => ['<strong>Butuh pemusnahan data dengan sertifikat & bukti audit?</strong>', $cta[1]],
    'service link' => $jasaLink,
  ]],
  4805 => ['data-terhapus-secara-menyeluruh-dan-lebih-aman', [
    'service link' => ['>layanan pemusnahan data tersertifikasi</a>', '>layanan pemusnahan data</a>'],
  ]],
];
// Group "sertifikat": other "tersertifikasi / bersertifikat" claims about DTI services. To drop it (marketing says no), delete
// this block before the first prod write; after a write, roll back first, because rollback compares with the full list.
$onSite = ['>Jasa pemusnahan data on-site bersertifikat</a></li>', '>Jasa pemusnahan data on-site</a></li>'];
$grup['sertifikat'] = [
  5165 => ['on-site link' => $onSite],
  5189 => ['on-site link' => $onSite,
    'tool item' => ['Solusi data sanitization yang tersertifikasi menjamin proses menimpa berjalan tuntas dan konsisten di seluruh armada perangkat.',
      'Pilih solusi yang mencatat hasil sanitasi tiap perangkat, sehingga kegagalan bisa diketahui dan ditindaklanjuti.']],
  5197 => ['on-site link' => $onSite],
  5225 => ['on-site link' => $onSite],
  5622 => ['on-site link' => $onSite],
  5670 => ['on-site link' => $onSite],
  5713 => ['on-site link' => $onSite, 'service link' => ['>data sanitization bersertifikat dari DTI</a>', '>data sanitization dari DTI</a>']],
  5860 => ['service link' => ['>data sanitization dan pemusnahan data bersertifikat</a>', '>data sanitization dan pemusnahan data</a>']],
];
foreach ($grup as $g => $list) foreach ($list as $id => $extra) foreach ($extra as $label => $pair) $posts[$id][1]["$g: $label"] = $pair;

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
