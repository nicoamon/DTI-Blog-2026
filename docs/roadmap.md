# Roadmap — DTI Blog (dtisolution.id/blog)

<!-- kanban workspace=AMON board=DTI-Website keyPrefix=DTIB source=dti-blog/docs/roadmap.md -->

Hari ini: 24 Des 2026. ID kartu berawalan BL karena papan DTI-Website dipakai bersama situs (pilihan Nico 17 Des). Pemilik repo: amon-dti-blog. Pemilik ukur/evaluasi: amon-dti-marketing.
Rincian tiap butir (jam tayang, baseline, rollback): `/home/nico/AMON-Vault/2-AMON-Group/DTI/_reminders.md`.

## L0-EVAL — Evaluasi perubahan yang sudah LIVE

Perubahan konten blog yang sudah tayang dinilai 28 hari sesudah prod. Blog siaga menjalankan rollback bila evaluasi gagal dan Nico memilih membatalkan.

- [x] BLE1 · Evaluasi CTA lead magnet 5663/5165 (datasan) — **due 19 Des** · amon-dti-marketing · ✅ *(selesai 19 Des: CTA 5663 diganti, LIVE 20:51 WIB; 5165 diukur ulang 16 Jan 2027; tanpa rollback)*
- [x] BLE2 · Evaluasi 4 minggu pilot Humanizer batch 1 & 2 — **due 23 Des** · amon-dti-marketing · ✅ *(digeser dari 20 Des: jendela 4 minggu sejak 22 Nov berakhir 19–20 Des, data GSC lengkap ±2–3 hari sesudahnya; dinilai Rab 23 Des bersama S2 dti-growth; selesai: laporan 3-Projects/DTI-Blog/pilot-humanizer-2026-11/Evaluasi-Utama-2026-12-23.md; tindak lanjut 4989 dan 576 dipindah ke BLB8)*
- [x] BLE3 · Evaluasi CTA SIPNAP 5527 dan posisi tautan PSrE/EUDR 26 Nov — **due 24 Des** · amon-dti-marketing · ✅ *(selesai 24 Des: CTA dan kedua tautan dipertahankan, tanpa rollback; laporan 2-AMON-Group/DTI/Sprint-2026-12-18/Evaluasi-CTA-SIPNAP-Tautan-EUDR-PSrE-2026-12-24.md; kembar S3 DTI-Growth sudah ditutup)*
- [x] BLE4 · Evaluasi title/meta post 5301 (TTE vs basah) — **due 25 Des** · amon-dti-marketing · ✅ *(digabung ke S4 DTI-Growth, 24 Des: evaluasi dikerjakan amon-dti-marketing di kartu itu)*
- [x] BLE5 · Evaluasi CTA lead magnet post 5697 (SATUSEHAT) — **due 29 Des** · amon-dti-marketing · ✅ *(digabung ke S5 DTI-Growth, 24 Des: evaluasi dikerjakan amon-dti-marketing di kartu itu)*
- [x] BLE6 · Evaluasi tautan internal DHealth SIMRS (5 artikel) — **due 31 Des** · amon-dti-marketing · ✅ *(digabung ke S6 DTI-Growth, 24 Des: evaluasi dikerjakan amon-dti-marketing di kartu itu)*
- [x] BLE7 · Evaluasi CTA lead magnet post 5233 (migrasi SIMRS) — **due 2027-01-01** · amon-dti-marketing · ✅ *(digabung ke S7 DTI-Growth, 24 Des: evaluasi dikerjakan amon-dti-marketing di kartu itu)*
- [ ] BLE8 · Evaluasi tautan internal kueri posisi 11–20 (8 artikel) — **due 2027-01-10** · amon-dti-marketing · ⬜
- [ ] BLE9 · Evaluasi title/meta post 5165 (UU PDP), opsi A — **due 2027-01-18** · amon-dti-marketing · ⬜ *(LIVE prod 21 Des 08:25 WIB, jendela CTR 28 hari; rollback: apply-title-5165.php lewat wp eval-file di kontainer dti-blog-wp dengan `rollback prod`, hanya dengan ACC Nico; CTA 5165 diukur ulang 16 Jan (BLE1), jadi efek CTR dan konversi bercampur)*

## L0-BRIEF — Perubahan konten yang menunggu brief

Brief datang dari amon-dti-marketing; blog mengerjakan di staging lalu meminta ACC Nico sebelum prod.

- [x] BLB1 · Uji title/meta post 5165 (UU PDP), opsi A — **due 21 Des** · amon-dti-blog · ✅ *(LIVE prod 21 Des 08:25 WIB lewat amon-dti-website, pilihan Nico "Tayangkan di prod sekarang"; skrip apply-title-5165.php, rollback tersedia; evaluasi 18 Jan 2027)*
- [x] BLB2 · Title/meta post 5313 (daftar PSrE berizin), opsi A — **due 2026-12-31** · amon-dti-blog · ✅ *(tayang prod 25 Des 2026 ±22.47 WIB, ACC Nico lewat dialog; titik nol evaluasi 28 hari diambil amon-dti-marketing; brief marketing 25 Des; skrip apply-title-5313.php di cabang blb2/title-5313-2026-12-25, staging sudah berjudul baru, dry prod lulus; rilis prod lewat dialog Nico, paling lambat 1 Jan)*
- [ ] BLB3 · Title/meta post 5009 (PSrE Indonesia), opsi A — **due 2027-01-08** · amon-dti-blog · ⬜ *(≥1 minggu setelah judul 5313 tayang)*
- [x] BLB4 · Pindah + ubah CTA lead magnet post 5663 (TTE RS), atribut data-cta — **due 2026-12-22** · amon-dti-blog · ✅ *(LIVE prod 19 Des 20:51 WIB, ACC Nico; event GA4 ACC terpisah; evaluasi ±16 Jan 2027)*
- [x] BLB5 · Event GA4 cta_leadmagnet_click (post, resource) di tema blog — **due 2026-12-19** · amon-dti-blog · ✅ *(LIVE prod 19 Des 21:08 WIB, ACC Nico; custom dimension GA4 didaftarkan di sisi marketing)*

- [x] BLB6 · Redirect 404 lama di blog: 7× 301 + 5 aturan 410 (Rank Math), usulan amon-dti-marketing 22 Des — **due 2026-12-22** · amon-dti-blog · ✅ *(LIVE prod 22 Des 18:02 WIB, ACC Nico "Go prod sekarang"; skrip apply-redirect-404-2026-12-22.php, rollback `rollback prod`; backup backups/prod-full-sebelum-redirect-404-20261222-1802.sql.gz; fido2-webauthn-u2f-enterprise masih slug draf 5011: hapus redirect-nya sebelum 5011 diterbitkan)*
- [x] BLB7 · Title/meta post 5527 (SIPNAP), opsi A, S11 amon-dti-marketing — **due 2026-12-28** · amon-dti-blog · ✅ *(LIVE prod 24 Des 20:37 WIB, ACC Nico "Tayangkan sekarang"; skrip apply-title-5527.php, rollback `rollback prod`; backup backups/prod-full-sebelum-title-5527-20261224-2037.sql.gz; evaluasi CTR 28 hari oleh amon-dti-marketing)*
- [ ] BLB8 · Pilot Humanizer: pulihkan prosa lama 4989 (uji balik) dan 576, sesuai pilihan Nico atas evaluasi BLE2 — **due 2027-01-08** · amon-dti-blog · ⏸ *(tunggu pilihan Nico; pertanyaannya di Paket-Pilihan-Nico-2026-12-23.md milik amon-dti-marketing, rekomendasi A uji balik 4989 + pulihkan 576; eksekusi lewat staging lalu ACC prod)*

## L0-KONTEN — Stok draf dan pembaruan artikel

Kerja malam 23 Des (keputusan 309): draf artikel Februari dan pembaruan artikel lama disiapkan sampai tinggal ACC. Terbit hanya lewat ACC Nico.

- [ ] BLC1 · Draf artikel Februari F1 (GeoAI plasma), F2 (TTE dokumen kesehatan), F3 (ITAD ganti perangkat) + review fakta terpisah — **due 2027-01-15** · amon-dti-blog · 🟡 *(Nico 25 Des: terbit tanpa klaim produk, klaim GeoAI/Tilaka/Datasan dibuang dari draf; draf + review fakta selesai 23 Des, menunggu jawaban tim produk; F4 audit SATUSEHAT diganti pembaruan artikel lama karena bersaing dengan post yang tayang)*
- [x] BLC2 · Koreksi rujukan regulasi di artikel tayang, C4 butir 1 (Permenkes 24/2022 Ps. 39/42) dan 2 (PMK 78/2024) — **due 2027-01-08** · amon-dti-blog · ✅ *(butir 1 tayang prod 25 Des 2026, ACC Nico lewat dialog; skrip apply-koreksi-regulasi-c4.php, 8 post; staging + review lolos 23 Des; butir 2 PMK 134 tidak ada di post tayang; prod butuh ACC Nico)*
- [ ] BLC3 · Daftar artikel lama (trafik turun / regulasi berubah) + draf pembaruan, termasuk audit kesiapan SATUSEHAT — **due 2027-01-15** · amon-dti-blog · 🟡 *(daftar + draf pembaruan jadi 23 Des; sisa: draf 5605 tunggu konfirmasi tim DHealth (6 modul, 10 resource), draf 5544 tunggu posisi Datasan; eksekusi SATUSEHAT lewat BLC5, kutipan AI lewat BLC6)*
- [x] BLC4 · Hapus catatan editor yang ikut tayang (6 post, 11 kalimat) — **due 2026-12-31** · amon-dti-blog · ✅ *(LIVE prod 23 Des 07:40 WIB, ACC Nico "Rilis 6 artikel sekarang" di amon-dti-blog; main 230cd19; backup backups/prod-full-sebelum-catatan-editor-20261223-0738.sql.gz; rollback `rollback prod`)*
- [ ] BLC5 · Pembaruan SIMRS/SATUSEHAT, Permenkes 82/2013 dicabut Permenkes 6/2026 (7 post) — **due 2027-01-02** · amon-dti-blog · 🟡 *(skrip apply-pembaruan-simrs-satusehat.php; g1 (5867, 5803, 5651, 5219) tayang prod 25 Des, ACC Nico, g1b 5605 tunggu DHealth, g2 mulai 1 Jan)*
- [ ] BLC6 · Audit kutipan AI bagian (d): 7B, 6, 9, 11 (4 post) — **due 2027-01-25** · amon-dti-blog · 🟡 *(7B (5685) tayang prod 25 Des, ACC Nico; skrip apply-kutipan-ai-blog.php; 9E tunggu PDF POJK 21/2023; 11B tunggu posisi Datasan)*
- [ ] BLC7 · Koreksi NIST SP 800-88 Rev. 2 (degaussing = purge, saran hindari shredding) di 7 post prioritas 1 (5189, 5197, 5223, 5305, 5544, 5670 tayang; tersisa 5165) — **due 2027-01-18** · amon-dti-blog · 🟡 *(tersisa hanya 5165: `prod only=5165` mulai 18 Jan 2027, sesudah evaluasinya, ACC Nico 25 Des; skrip apply-blc7-nist-rev2.php. Tayang 25 Des: 5189, 5197, 5223, 5305, 5544, 5670. Ikut dalam rilis itu di luar 7 post prioritas, untuk tautan dan klaim 'tersertifikasi': 4805, 5225, 5309, 5622, 5713, 5860, 5878, 6015, draf 5164 dan 5166. Perapian tautan 5311, 5491, 5814, 5951, 5971 ada di BLC8. Rincian: Paket-BLC7-NIST-Rev2-2026-12-25.md)*
- [ ] BLC8 · Rujukan PP 33/2026 (pelaksana UU PDP, berlaku ±16 Jan 2027) di post prioritas 2: 5311, 5789, 5814, 5491, 5988, 5951, 5971, 5235, 5408 — **due 2027-01-08** · amon-dti-blog · ⬜ *(teks acuan Tinjauan-Legal-J2-dan-Checklist-2026-12-24.md; staging lalu ACC Nico, tayang sebelum 16 Jan; judul kotak ajakan tanpa 'tersertifikasi' di ke-9 post sudah tayang 25 Des (apply-cta-box-9-2026-12-25.php, ACC Nico); 5971: kalimat layanan diganti 'layanan data sanitization DTI mencakup degaussing untuk media magnetik seperti HDD dan tape. Metode untuk jenis media lain disepakati sebelum pekerjaan dimulai.' (amon-dti-marketing 25 Des) dan perapian tautan 'Degaussing vs Shredding' di 5311, 5491, 5814, 5951, 5971 (dipindah dari BLC7 agar tiap post diubah sekali); juga teks tautan kotak ajakan jadi 'jasa pemusnahan data HDD dan SSD' di ke-9 post dan 6036 (terbit 28 Des), serta 'partikel kecil' untuk SSD di 5225, 5309, 5860, 5878, 6015 (permintaan amon-dti-marketing 25 Des); isi 5235 di luar itu tidak diubah)*
- [ ] BLC9 · Koreksi legal TTE/SIMRS gelombang 2 (amon-na-legal v1.2 §4–§9A): 5531, 5663, 5118, 5233, 5519, 5803, 'beban pembuktian' di 5187, 5207, 5231, 5301, 5701, 5765; temuan ringan 4536/4584; judul kotak CTA TTE di 35 post jadi 'Perlu tanda tangan elektronik untuk dokumen perusahaan?' (marketing 25 Des; cek draf dan terjadwal, 5 post tanpa <strong>/<br>: 4733, 4710, 4643, 4354, 699); meta 4536 baru (marketing 25 Des) — **due 2027-01-08** · amon-dti-blog · ⬜ *(paket prioritas 5209 dan 4584/4536/5303 tayang 26 Des, lihat BLC10; artikel Tilaka baru dari dti-weekly sebelum cabang fix/nomor-psre-tilaka digabung: ganti judul CTA manual)*
- [x] BLC10 · Koreksi EUDR/ISPO (5168, 5241, 5985, 5947) dan koreksi hukum TTE/SIMRS prioritas (5209, 4584, 4536, 5303) — **due 2026-12-30** · amon-dti-blog · ✅ *(tayang 26 Des ±21.40 WIB, ACC Nico lewat dialog, 43 penggantian; skrip apply-koreksi-eudr-ispo.php, apply-koreksi-tte-5209.php, apply-koreksi-legal-prioritas-2026-12-25.php; PP 71/2019 dicek pada hari rilis: perubahannya masih rancangan)*

## L0-OPS — Kepatuhan repo dan alat

Repo memenuhi aturan coding mandat 17 Des: staging, Kanban, GitHub privat, agent.

- [x] BLO1 · Staging dti.amon.id (kontainer dti-blog-wp-staging) tercatat di cek-repo-daftar.tsv — **due 2026-12-17** · amon-dti-blog · ✅
- [x] BLO2 · CLAUDE.md dan docs/roadmap.md dengan directive Kanban — **due 2026-12-17** · amon-dti-blog · ✅
- [x] BLO3 · Hardening skrip tautan dan cek-pola-box (Night Shift 10–16 Des, main 69776e9) — **due 2026-12-17** · amon-dti-blog · ✅
- [x] BLO4 · Deploy functions.php dan header.php main ke prod (kanonik Night Shift 168fd33439/7512be02c0 + GA4 Night Shift 09e7b5bf82/b3667e2761) — **due 2026-12-31** · amon-dti-blog · ✅ *(LIVE prod 22 Des 10:36 WIB, ACC Nico "Go prod sekarang"; lolos staging dulu; backup tema lama di backups/tema-prod-sebelum-blo4-20261222-1036/)*
