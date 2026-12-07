# Learning Proposal — Global Web Development Rules

## Ringkasan Pembelajaran
Dari interaksi dan koreksi terbaru, terdapat **2 aturan global** yang berlaku universal di semua proyek website ke depannya:

1. **Pemecahan File Modular (Modular Website Structure):** Setiap membuat website (framework apa pun: Laravel Blade, React, Vue, Next.js, maupun HTML/CSS/JS murni), selalu pecah layout, komponen/bagian halaman, dan script ke file terpisah sejak awal — jangan menumpuk banyak halaman dalam satu file raksasa.
2. **Tampilkan Preview Sebelum Menerapkan Perubahan UI/Desain:** Sebelum menerapkan perubahan tampilan visual yang signifikan (pemilihan font, perubahan warna/tema, redesign layout, atau halaman/komponen baru), tampilkan preview terlebih dahulu (halaman preview sementara, perbandingan opsi, atau mockup visual) agar pengguna bisa melihat dan memilih dengan jelas sebelum diterapkan permanen.

## Klasifikasi & Lokasi Target
- **Jenis:** **Global Rule** (batasan perilaku universal di semua proyek, bukan workflow khusus satu tool).
- **Aksi:** **Update Existing** → menambahkan 2 bagian baru ke `C:\Users\Argou\.gemini\config\AGENTS.md` (saat ini 1,19 KB; jauh di bawah batas 24 KB).

## Rencana Perubahan (`C:\Users\Argou\.gemini\config\AGENTS.md`)

```diff
 ## Project Markdown Documentation Location
 ...
 - **Outside a project:** Only fall back to storing `.md` files exclusively in `.gemini` when no project/workspace folder is active.
+
+## Modular Website File Structure
+
+Whenever building or refactoring any website or web application (Laravel Blade, React, Vue, Next.js, Svelte, or plain HTML/CSS/JS), **always split layouts, pages/tabs, reusable UI components, and scripts into separate modular files from the start** instead of combining multiple views or sections into a single monolithic file.
+
+- Keep each file focused on a single responsibility (e.g., `partials/sidebar`, `partials/header`, `partials/tabs/*`, `components/*`) to keep code easy to inspect, debug, and maintain.
+- Only keep code in one file if the user explicitly requests a single-file output.
+
+## Show Visual Preview Before Applying UI Changes
+
+Before permanently applying significant UI, visual, layout, color, or typography changes to an application, **present a clear preview first** so the user can inspect and approve the direction before it is finalized.
+
+- For visual choices with alternatives (such as font pairings, themes, or layout directions), provide a lightweight side-by-side preview (e.g., temporary preview page, interactive widget, or concise visual mockup) and remove temporary preview files once the user selects their preferred option.
+- For straightforward bug fixes or small copy/logic tweaks where the user already specified the exact change, apply directly without unnecessary preview friction.
```
