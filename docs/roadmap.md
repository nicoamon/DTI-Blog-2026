# Roadmap — DTI Blog (dtisolution.id/blog)

<!-- kanban workspace=AMON board=DTI-Website keyPrefix=DTIB source=dti-blog/docs/roadmap.md -->

Hari ini: 17 Des 2026. ID kartu berawalan BL karena papan DTI-Website dipakai bersama situs (pilihan Nico 17 Des). Pemilik repo: amon-dti-blog. Pemilik ukur/evaluasi: amon-dti-marketing.
Rincian tiap butir (jam tayang, baseline, rollback): `/home/nico/AMON-Vault/2-AMON-Group/DTI/_reminders.md`.

## L0-EVAL — Evaluasi perubahan yang sudah LIVE

Perubahan konten blog yang sudah tayang dinilai 28 hari sesudah prod. Blog siaga menjalankan rollback bila evaluasi gagal dan Nico memilih membatalkan.

- [x] BLE1 · Evaluasi CTA lead magnet 5663/5165 (datasan) — **due 19 Des** · amon-dti-marketing · ✅ *(selesai 19 Des: CTA 5663 diganti, LIVE 20:51 WIB; 5165 diukur ulang 16 Jan 2027; tanpa rollback)*
- [ ] BLE2 · Evaluasi 4 minggu pilot Humanizer batch 1 & 2 — **due 23 Des** · amon-dti-marketing · ⬜ *(digeser dari 20 Des: jendela 4 minggu sejak 22 Nov berakhir 19–20 Des, data GSC lengkap ±2–3 hari sesudahnya; dinilai Rab 23 Des bersama S2 dti-growth)*
- [ ] BLE3 · Evaluasi CTA SIPNAP 5527 dan posisi tautan PSrE/EUDR 26 Nov — **due 24 Des** · amon-dti-marketing · ⬜
- [ ] BLE4 · Evaluasi title/meta post 5301 (TTE vs basah) — **due 25 Des** · amon-dti-marketing · ⬜
- [ ] BLE5 · Evaluasi CTA lead magnet post 5697 (SATUSEHAT) — **due 29 Des** · amon-dti-marketing · ⬜
- [ ] BLE6 · Evaluasi tautan internal DHealth SIMRS (5 artikel) — **due 31 Des** · amon-dti-marketing · ⬜
- [ ] BLE7 · Evaluasi CTA lead magnet post 5233 (migrasi SIMRS) — **due 2027-01-01** · amon-dti-marketing · ⬜
- [ ] BLE8 · Evaluasi tautan internal kueri posisi 11–20 (8 artikel) — **due 2027-01-10** · amon-dti-marketing · ⬜
- [ ] BLE9 · Evaluasi title/meta post 5165 (UU PDP), opsi A — **due 2027-01-18** · amon-dti-marketing · ⬜ *(LIVE prod 21 Des 08:25 WIB, jendela CTR 28 hari; rollback: apply-title-5165.php lewat wp eval-file di kontainer dti-blog-wp dengan `rollback prod`, hanya dengan ACC Nico; CTA 5165 diukur ulang 16 Jan (BLE1), jadi efek CTR dan konversi bercampur)*

## L0-BRIEF — Perubahan konten yang menunggu brief

Brief datang dari amon-dti-marketing; blog mengerjakan di staging lalu meminta ACC Nico sebelum prod.

- [x] BLB1 · Uji title/meta post 5165 (UU PDP), opsi A — **due 21 Des** · amon-dti-blog · ✅ *(LIVE prod 21 Des 08:25 WIB lewat amon-dti-website, pilihan Nico "Tayangkan di prod sekarang"; skrip apply-title-5165.php, rollback tersedia; evaluasi 18 Jan 2027)*
- [ ] BLB2 · Title/meta post 5313 (daftar PSrE berizin), opsi A — **due 2026-12-28** · amon-dti-blog · ⬜ *(brief ±25 Des, setelah evaluasi 24 Des)*
- [ ] BLB3 · Title/meta post 5009 (PSrE Indonesia), opsi A — **due 2027-01-08** · amon-dti-blog · ⬜ *(≥1 minggu setelah judul 5313 tayang)*
- [x] BLB4 · Pindah + ubah CTA lead magnet post 5663 (TTE RS), atribut data-cta — **due 2026-12-22** · amon-dti-blog · ✅ *(LIVE prod 19 Des 20:51 WIB, ACC Nico; event GA4 ACC terpisah; evaluasi ±16 Jan 2027)*
- [x] BLB5 · Event GA4 cta_leadmagnet_click (post, resource) di tema blog — **due 2026-12-19** · amon-dti-blog · ✅ *(LIVE prod 19 Des 21:08 WIB, ACC Nico; custom dimension GA4 didaftarkan di sisi marketing)*

## L0-OPS — Kepatuhan repo dan alat

Repo memenuhi aturan coding mandat 17 Des: staging, Kanban, GitHub privat, agent.

- [x] BLO1 · Staging dti.amon.id (kontainer dti-blog-wp-staging) tercatat di cek-repo-daftar.tsv — **due 2026-12-17** · amon-dti-blog · ✅
- [x] BLO2 · CLAUDE.md dan docs/roadmap.md dengan directive Kanban — **due 2026-12-17** · amon-dti-blog · ✅
- [x] BLO3 · Hardening skrip tautan dan cek-pola-box (Night Shift 10–16 Des, main 69776e9) — **due 2026-12-17** · amon-dti-blog · ✅
- [ ] BLO4 · Deploy functions.php main ke prod (perbaikan canonical Night Shift 168fd33439/7512be02c0 sudah di main, belum tayang; header.php main juga memuat perbaikan GA4 Night Shift 09e7b5bf82/b3667e2761 dari 20 Des) — **due 2026-12-31** · amon-dti-blog · ⬜ *(butuh ACC Nico; untuk permalink cantik perilakunya sama, jadi tidak mendesak)*
