# Requirements — Pertemuan 7 (Tugas 6): Latihan Bootstrap 5

## 1. Informasi Tugas
- **Pertemuan:** 7 (Tugas 6)
- **Topik:** Responsive Web Design & UI Components menggunakan Bootstrap 5
- **Teknologi:** HTML5, CSS3, Bootstrap 5 (CDN / lokal), JavaScript (validasi form)
- **Status:** Belum dikerjakan (scaffolding folder & requirements saja)

## 2. Referensi Materi Dosen & Mahasiswa
- **Materi Dosen:**
  - [Latihan Bootstrap — Pak Fajar Baskoro](https://fajarbaskoro.blogspot.com/2022/09/latihan-bootstrap.html)
  - [PWEB - Landing Page — Pak Fajar Baskoro](https://fajarbaskoro.blogspot.com/2025/09/pweb-landing-page.html)
- **Referensi Mahasiswa (Kelas PWeb B 2026):**
  - Asher Yedijah Hoesono (5025251106): `https://github.com/AsherYedi/PemrogramanWeb_Asher-Yedijah-Hoesono_5025251106` (Pertemuan 7)
  - Boy Steven Benaya Aritonang (5025251154): `https://boyeep.blogspot.com/2026/10/project-bootstrap.html`
  - Hadryan Rizky Dimas Saputra (5025251027): `https://hadryandimas.blogspot.com/2026/10/pemweb-p7-bootstrap.html`

## 3. Ruang Lingkup & Latihan yang Harus Dibuat
1. **Latihan 1 — Halaman Portal / Content Layout (Bootstrap Grid System)**
   - Header / Navbar responsif (`navbar-expand-*`, collapse toggler).
   - Layout 2 kolom dengan Bootstrap 12-column grid (`container`, `row`, `col-md-3` sidebar + `col-md-9` main content).
   - Sidebar berisi kartu/list-group menu/informasi; area utama berisi feature cards dan konten artikel.
   - Footer di bagian bawah (`col-md-12`) yang tetap rapi pada viewport desktop maupun mobile.
2. **Latihan 2 — Halaman Auth UI (Login & Register)**
   - **Login (Split-Screen):** Form email, password, opsi *Remember Me*, tautan *Forgot Password*, dan validasi dasar.
   - **Register:** Form nama lengkap/username, email, password, konfirmasi password, checkbox *Terms & Conditions* (dengan modal), dan validasi client-side JavaScript.
   - Dapat dibuat dalam dua halaman terpisah (`login.html`, `register.html`) atau satu halaman dengan tab/toggle, plus halaman indeks (`index.html`) untuk navigasi antar latihan.

## 4. Rencana Struktur Berkas
```text
P7/
├── requirements.md     # Dokumen acuan tugas ini
├── README.md           # Dokumentasi, penjelasan konsep Bootstrap, dan screenshot
├── index.html          # Halaman menu / portal utama (atau Latihan 1)
├── portal.html         # (Opsional jika dipisah dari index.html)
├── login.html          # Latihan 2: Split-screen Login
├── register.html       # Latihan 2: Halaman Registrasi
└── assets/
    ├── css/
    │   └── custom.css  # Penyesuaian styling semantik di atas Bootstrap 5
    └── js/
        └── auth.js     # Validasi form login & register
```

## 5. Kriteria Desain & Deliverables
- Responsif penuh pada desktop, tablet, dan mobile (memanfaatkan breakpoints Bootstrap `sm`, `md`, `lg`).
- Gunakan token warna semantik & hindari efek gradien klise yang berlebihan.
- Dokumentasikan di blog (`pemweb-altop.blogspot.com`) atau `README.md` beserta screenshot tampilan desktop & mobile, link source code GitHub, dan link deployment (GitHub Pages / Vercel / Netlify).
