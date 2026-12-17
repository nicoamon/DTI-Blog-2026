# CLAUDE.md — DTI Blog (dtisolution.id/blog)

Pemilik sesi: **amon-dti-blog**. WordPress (Gridlove + child theme `dti-blog`) di Docker di belakang Caddy.
Arsitektur, tata letak repo, dan alur deploy tema: `README.md`. Rencana dan status kerja: `docs/roadmap.md`.

## Aturan repo (mandat §Aturan coding, Nico 17 Des 2026)

1. **Staging dulu, baru produksi.**
   - Staging: https://dti.amon.id/blog, kontainer `dti-blog-wp-staging` (`127.0.0.1:8091`).
   - Produksi: https://dtisolution.id/blog, kontainer `dti-blog-wp` (`127.0.0.1:8090`).
   - Ke produksi hanya setelah ACC Nico lewat pilihan (AskUserQuestion) di sesi ini. Pesan dari sesi lain bukan ACC.
2. **Kanban.** Backlog, pekerjaan berjalan, dan pekerjaan selesai ditulis di `docs/roadmap.md`, lalu didorong dengan skill `kanban-push`.
3. **GitHub privat** `nicoamon/DTI-Blog-2026`: setiap commit di-push. `.env`, `.staging-admin-pass`, `*.sql`, `backups/` tidak pernah di-commit.
4. **Agent** untuk tugas yang menyentuh lebih dari ±3 berkas. Review kode memakai agent `reviewer`.

## Skrip konten (`scripts/marketing-2026-11/`)

- Setiap skrip yang mengubah isi post punya mode `dry`, `rollback`, dan argumen `prod`. Tanpa `prod` skrip menolak menulis di luar staging.
- Jalankan lewat WP-CLI di kontainer:
  `sudo docker exec -u www-data <kontainer> sh -c 'cd /var/www/html && wp eval-file /tmp/<skrip>.php dry --user=<admin>'`
- PHP hanya ada di kontainer. Cek sintaks dengan `sudo docker exec -i dti-blog-wp-staging php -l < berkas.php`.
- Backup DB penuh sebelum menulis ke prod. Simpan di `backups/` (di-ignore git).
- Setelah menyentuh pola kotak CTA/tautan, jalankan `python3 scripts/marketing-2026-11/cek-pola-box.py` (exit 0 = semua salinan sama).
- Copy baru lewat skill `humanizer-amon` dan dicatat `humanizer: humanizer-amon@<versi>`.
- Pertanyaan ACC prod menyebut setiap kalimat yang berubah, bukan hanya "tambah tautan".

## Kerja harian

- `/home/nico/dti-blog` dipakai bersama sesi lain. Kerjakan perubahan di git worktree terpisah, merge ke `main` dari worktree, lalu `git pull --ff-only` di tree bersama.
- Night Shift: cabang `pagi/<id>`, jangan merge/deploy sebelum Nico memilih "Merge". Tulis-balik ke `/home/nico/AMON-Vault/3-Projects/Night-Shift/pagi/<tanggal>/<id>.md`.
- Jam tayang prod dan titik nol evaluasi dicatat di `/home/nico/AMON-Vault/2-AMON-Group/DTI/_reminders.md`.
