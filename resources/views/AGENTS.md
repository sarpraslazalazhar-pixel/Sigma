---
description: Standar desain UI Ledger Workbench, urutan filter, token M3, dan QA visual untuk seluruh view Blade SIGMA.
---

# Standar UI Blade SIGMA (Anti-Slop & Material Design 3)

Aturan ini berlaku setiap kali membuat atau meredesign halaman/komponen di `resources/views/**`.

## 1. Arsitektur Halaman Operasional (Anti-Slop)
- **Header & Toolbar Ramping:** Maksimal 1 baris header (judul + angka ringkas riil) dan 1 baris toolbar terpadu. Dilarang menaruh *segmented filter tabs* sekaligus `<select>` dropdown untuk filter status yang sama.
- **Urutan Filter Default:** Opsi filter default (`Semua`) selalu diletakkan di **posisi paling kiri** (indeks pertama) pada *filter rail*.
- **Tabel Ledger Presisi (Desktop `lg+`):** Gunakan `table-fixed` dengan kolom Rupiah rata kanan (`font-mono tabular-nums`, jarak kanan `pr-6` sebelum kolom teks kiri berikutnya) dan indikator status berupa titik semantik tenang (`h-2 w-2 rounded-full` + teks), bukan deretan 3–4 kotak badge berbingkai.
- **Panel Aksi & Riwayat via Slide-Over Drawer:** Untuk form pemeriksaan/persetujuan atau timeline riwayat pada halaman antrean, gunakan *right-anchored slide-over drawer* daripada mendorong baris daftar ke bawah.

## 2. Token M3 & Konsistensi Tema
- Gunakan token M3 dari `DESIGN.md` / `resources/css/app.css` (`bg-md-*`, `text-md-*`, `border-md-*`). Jangan menulis hex literal (`#0F2F57`, `#1E60D5`), kelas palet mentah (`slate-*`, `amber-*`), atau `animate-pulse` berulang pada UI baru/redesign.
- SIGMA adalah aplikasi *light-mode*: **jangan** menambahkan utilitas `dark:*` pada komponen Blade.
- Gunakan `rounded-full` hanya untuk CTA utama (*filled/tonal primary*) dan indikator navigasi aktif; gunakan `rounded-lg`/`rounded-xl` untuk kontrol sekunder, chip, dan input.

## 3. Jebakan Teknis Livewire & CSS yang Wajib Dihindari
- Banner loading lebar penuh wajib memakai `wire:loading.block` atau `wire:loading.flex` (bukan `wire:loading` polos yang default-nya `inline-block`).
- Tab garis bawah dilarang menggabungkan `overflow-x-auto` dengan `-mb-px`; gunakan pseudo-element `after:` tanpa margin negatif agar tidak memunculkan scrollbar vertikal di Windows Chrome.
- Seluruh kontrol interaktif pada layar mobile minimal `44px` (`min-h-[44px]`).

## 4. Verifikasi Wajib Sebelum Selesai
- Setiap perubahan UI/Blade wajib di-build (`npm run build`), dijalankan pengujian PHPUnit terkait (`php artisan test <path-test> --compact`), dan diperiksa secara visual di browser pada desktop (`1440x900`) dan mobile (`390x844`) untuk memastikan 0 console error dan 0 horizontal overflow (`scrollWidth <= innerWidth`).
- Jika file PHP komponen Livewire ikut berubah, wajib jalankan `vendor/bin/pint --dirty --format agent` sebelum selesai.
