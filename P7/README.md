# Pertemuan 7 (Tugas 6): Latihan Bootstrap 5

This folder contains the Bootstrap 5 exercises for Pertemuan 7. The project implements a responsive portal page, a split-screen login page, and a registration page with client-side JavaScript validation.

## File structure

The following tree lists all files in `P7/`:

```text
P7/
├── README.md
├── requirements.md
├── index.html
├── login.html
├── register.html
└── assets/
	├── css/
	│   └── custom.css
	└── js/
		└── auth.js
```

Run this command in PowerShell to inspect the directory contents:

```powershell
Get-ChildItem -Recurse "P7"
```

## Requirements checklist

Each requirement from `P7/requirements.md` maps to a deliverable in this folder:

- [x] **Latihan 1: Portal layout (`index.html`)** includes a responsive `navbar-expand-lg` navigation bar with a collapse toggler and links to `index.html`, `login.html`, and `register.html`.
- [x] **12-column grid (`index.html`)** uses `container`, `row`, `col-md-3` for the sidebar, and `col-md-9` for the main content.
- [x] **Sidebar and content (`index.html`)** include a `list-group` topic menu, information cards, three feature cards, and three articles.
- [x] **Responsive footer (`index.html`)** uses `col-md-12` inside a Bootstrap grid container and stacks cleanly on small screens.
- [x] **Latihan 2A: Split-screen login (`login.html`)** includes an editorial brand panel, email and password fields, a **Ingat saya di perangkat ini** checkbox, a **Lupa kata sandi?** Bootstrap modal, inline validation, and a link to `register.html`.
- [x] **Latihan 2B: Registration (`register.html`)** includes full name, username, email, password with a live strength meter, password confirmation, a Terms and Conditions checkbox with a Bootstrap modal, client-side validation, and a link to `login.html`.
- [x] **Semantic styling (`assets/css/custom.css`)** defines CSS custom properties (`--bg-page`, `--bg-surface`, `--brand-primary`, `--brand-accent`, `--text-primary`, `--border-default`), loads Plus Jakarta Sans and Inter from Google Fonts, and avoids decorative gradients or emoji icons.
- [x] **Client-side validation (`assets/js/auth.js`)** validates email format, username format, password length, password match, and terms agreement, and shows accessible status alerts on demo submission.

## Bootstrap 5 concepts used

The pages load Bootstrap 5.3.3 and Bootstrap Icons 1.11.3 from jsDelivr CDN and apply these components and utilities:

- **Grid system:** `container`, `container-fluid`, `row`, `col-md-3`, `col-md-9`, `col-md-12`, `col-lg-5`, `col-lg-7`, and `row-cols-*` with `g-3` and `g-4` gutters.
- **Navigation:** `navbar`, `navbar-expand-lg`, `navbar-toggler`, and `collapse navbar-collapse`.
- **Content components:** `list-group`, `badge`, `collapse`, and custom surface cards layered over Bootstrap spacing utilities.
- **Forms and validation:** `form-control`, `form-check`, `input-group`, `has-validation`, `is-valid`, `is-invalid`, and `invalid-feedback`.
- **Interactive dialogs:** Bootstrap `modal` for the forgot-password form (`#forgotPasswordModal`) and the Terms and Conditions dialog (`#termsModal`).
- **Responsive utilities:** Flexbox helpers (`d-flex`, `flex-column`, `flex-md-row`), display toggles (`d-none d-lg-grid`), and spacing scales (`p-4`, `p-md-5`, `py-4`).

## Preview locally

You can open the HTML files directly in a browser or serve the folder over HTTP.

1. Open a terminal in the repository root.
2. Start a local static server from `P7/`:

```powershell
python -m http.server 8080 --directory P7
```

3. Open `http://localhost:8080/index.html` in your browser.
4. Test the layout at mobile (`375px`), tablet (`768px`), and desktop (`1280px`) widths in browser DevTools.
5. Open `login.html` and `register.html` to test inline validation, password visibility toggles, password strength feedback, and modal dialogs.

## Deploy to GitHub Pages

Push the repository to GitHub before you enable GitHub Pages.

1. Commit the files in `P7/` and push them to your GitHub repository.
2. Open your repository on GitHub and select **Settings**.
3. Select **Pages** in the left sidebar.
4. Under **Build and deployment**, set **Source** to **Deploy from a branch**.
5. Select your default branch (`main`) and the root folder (`/`), then select **Save**.
6. Wait for the deployment to finish, then open `https://<username>.github.io/<repository>/P7/index.html`.
