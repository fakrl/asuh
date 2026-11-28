# SIAA — Design System & UI Implementation Plan

> Referensi visual: **fakrul.dev (portfolio)** + **re-daily.my.id** — layout, warna, dan komponen mengikuti pola kedua project tersebut.

---

## 1. Design Philosophy

Kedua referensi proyek punya DNA yang sama:

| Prinsip | Bagaimana |
|---|---|
| **Monokromatik + 1 Accent** | Portfolio: hitam/putih murni. Re-Daily: warm brown `#2a1c14` + accent `#b4652e`. SIAA ikuti pola ini. |
| **Glassmorphism subtle** | Navbar pill blur, card glass. Bukan frosted penuh — cukup `backdrop-filter: blur(20px)` dengan opacity rendah. |
| **Typography dual: sans + serif** | Plus Jakarta Sans (UI body) + Fraunces (heading besar/editorial). |
| **Dark/Light mode native** | `:root` + `[data-theme=dark]` CSS variables. Tidak pakai media query saja — user bisa toggle manual. |
| **Motion minimal, purposeful** | M3 easing: `cubic-bezier(0.2,0,0,1)`. Transition max 400ms. No decorative animation. |
| **Rounded, tapi tidak bubble** | `border-radius` skala: 10 → 16 → 20 → 28 → 999px (pill). Card pakai 22px. |

---

## 2. Color Tokens

### 2.1 SIAA Palette (Warm Neutral — Terinspirasi Re-Daily)

Re-Daily punya warm brown palette karena coffee. SIAA adalah lembaga sosial — kita pakai **warm teal/sage** sebagai accent (tulus, natural, bukan corporate blue).

```css
:root {
    /* === BACKGROUND === */
    --bg: #f5f5f0;           /* off-white warm (mirip re-daily #f6efe4 tapi lebih netral) */
    --surface: #ffffff;
    --surface-raised: #fafaf8;

    /* === INK / TEXT === */
    --ink: #1a1a18;          /* near-black warm */
    --sec: #5a5a52;          /* secondary text */
    --mut: #9a9a90;          /* muted/placeholder */

    /* === BORDER === */
    --line: rgba(26, 26, 24, 0.12);

    /* === ACCENT — Sage Teal === */
    --accent: #2d7a6e;       /* primary action, link, highlight */
    --accent-soft: rgba(45, 122, 110, 0.12);  /* background tint */
    --accent-hover: #236159;

    /* === STATUS SEMANTICS === */
    --status-aktif: #2d7a6e;    /* teal — aktif */
    --status-lulus: #4a7c3f;    /* sage green — lulus */
    --status-berhenti: #c0392b; /* red — berhenti */
    --status-cuti: #b8860b;     /* amber — cuti */

    /* === SHADOW === */
    --shadow: 0 10px 34px rgba(26, 26, 24, 0.10);
    --shadow-hover: 0 16px 48px rgba(26, 26, 24, 0.16);

    /* === PILL (navbar glass) === */
    --pill: rgba(255, 255, 255, 0.78);

    /* === BUTTON STATE === */
    --tbtn: rgba(26, 26, 24, 0.07);
}

:root[data-theme=dark],
.dark {
    --bg: #111210;
    --surface: #1c1c1a;
    --surface-raised: #242422;

    --ink: #f0f0ea;
    --sec: #a8a89e;
    --mut: #6a6a62;

    --line: rgba(240, 240, 234, 0.12);

    --accent: #4db8a8;       /* teal lebih terang di dark mode */
    --accent-soft: rgba(77, 184, 168, 0.14);
    --accent-hover: #5dcaba;

    --status-aktif: #4db8a8;
    --status-lulus: #6cb55a;
    --status-berhenti: #e05a4b;
    --status-cuti: #d4a52e;

    --shadow: 0 10px 34px rgba(0, 0, 0, 0.5);
    --shadow-hover: 0 16px 48px rgba(0, 0, 0, 0.65);

    --pill: rgba(28, 28, 26, 0.80);
    --tbtn: rgba(240, 240, 234, 0.08);
}
```

### 2.2 Filament Custom Theme Colors (PHP)

Filament v3 pakai Tailwind preset via `php artisan make:filament-theme`. Map palette kita ke Filament color slots:

```php
// config: app/Providers/Filament/AdminPanelProvider.php
->colors([
    'primary'   => Color::hex('#2d7a6e'),  // accent teal
    'gray'      => Color::hex('#9a9a90'),  // --mut
    'danger'    => Color::hex('#c0392b'),  // status berhenti
    'success'   => Color::hex('#4a7c3f'),  // status lulus
    'warning'   => Color::hex('#b8860b'),  // status cuti
    'info'      => Color::hex('#2d7a6e'),  // sama dengan primary
])
->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)
```

---

## 3. Typography

| Token | Value | Referensi |
|---|---|---|
| `--font-sans` | `'Plus Jakarta Sans', system-ui, sans-serif` | Portfolio + Re-Daily body |
| `--font-serif` | `'Fraunces', Georgia, serif` | Re-Daily heading editorial |
| Body | `17px / 1.7` | Re-Daily body |
| Small | `0.86rem` | Nav links kedua project |
| Label | `0.78rem, weight 700, tracking 0.1em, uppercase` | Re-Daily `.eyebrow` class |
| H1 (page title) | `clamp(2.2rem, 6vw, 3.4rem)` | Re-Daily section heading |
| H2 (section) | `clamp(1.8rem, 5vw, 2.6rem)` | Re-Daily `.sh h2` |

**Implementasi di Filament:**
- Daftarkan Google Font `Plus Jakarta Sans` di `AdminPanelProvider::font()`
- Untuk heading ProfilAnak pakai `Fraunces` via custom CSS di panel

---

## 4. Layout & Grid

### 4.1 Container

```css
/* Ikuti pola re-daily .wrap */
.fi-layout-container {
    max-width: 1080px;
    margin: 0 auto;
    padding: 0 5%;
}
```

### 4.2 Sidebar

```
Sidebar width: 260px (default Filament)
Sidebar background: var(--surface) | dark: var(--surface)
Nav item active: background var(--accent-soft), border-left 3px var(--accent)
Nav item hover: background var(--tbtn)
```

### 4.3 Navbar Panel (Top Bar)

Ikuti pola **floating pill** dari kedua referensi:

```css
/* Top bar Filament dikustomisasi menjadi floating pill */
.fi-topbar {
    position: sticky;
    top: 12px;
    margin: 12px 1rem 0;
    border-radius: 999px;
    background: var(--pill);
    backdrop-filter: blur(20px);
    border: 1px solid var(--line);
    box-shadow: var(--shadow);
}
```

### 4.4 Card / Widget Grid

```
Dashboard grid: 3 kolom di desktop, 1 kolom mobile
Card: background var(--surface), border 1.5px solid var(--line), border-radius 22px, padding 22-24px
Card hover: transform translate(-2px, -2px), box-shadow 5px 5px 0 var(--accent)  ← signature re-daily hover
```

---

## 5. Component Patterns

### 5.1 Status Badge

Ikuti pola re-daily `.eyebrow` + semantic color:

```css
.badge-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 999px;
    border: 1px solid currentColor;
}

.badge-aktif   { color: var(--status-aktif);   background: rgba(45,122,110,0.10); }
.badge-lulus   { color: var(--status-lulus);   background: rgba(74,124,63,0.10); }
.badge-berhenti{ color: var(--status-berhenti);background: rgba(192,57,43,0.10); }
.badge-cuti    { color: var(--status-cuti);    background: rgba(184,134,11,0.10); }
```

### 5.2 Tabel Row

```
Tabel header: font 0.78rem, uppercase, letter-spacing 0.08em, color var(--mut)
Row hover: background var(--tbtn)
Row "berhenti": background rgba(192,57,43,0.04) — subtle warm red tint
Row "lulus": background rgba(74,124,63,0.04) — subtle green tint
Kolom default visible: ID, Nama, Area, Status, Tahun Ajaran terakhir
Kolom toggle-able: Jenis Kelamin, No KK (masked), Tanggal Daftar
```

### 5.3 Button

Ikuti komponen button re-daily:

```css
/* Primary */
.btn-primary {
    background: var(--ink);
    color: var(--bg);
    border: 1.5px solid var(--ink);
    border-radius: 999px;
    padding: 10px 22px;
    font-weight: 600;
    font-size: 0.92rem;
    transition: 0.25s;
}
.btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: var(--shadow);
}

/* Secondary */
.btn-secondary {
    background: transparent;
    color: var(--ink);
    border: 1.5px solid var(--ink);
    border-radius: 999px;
}
```

### 5.4 Form

```
Input: border 1.5px solid var(--line), border-radius 12px, background var(--surface)
Input focus: border-color var(--accent), box-shadow 0 0 0 3px var(--accent-soft)
Label: font-size 0.86rem, font-weight 600, color var(--sec)
Hint text: font-size 0.78rem, color var(--mut)
Error state: border-color var(--status-berhenti), background rgba(192,57,43,0.05)
```

### 5.5 Section Header (Ikuti Re-Daily `.sh`)

```css
.section-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    margin-bottom: 26px;
    flex-wrap: wrap;
    border-bottom: 1px dashed var(--line);
    padding-bottom: 14px;
}

.section-header h2 {
    font-family: var(--font-serif);  /* Fraunces */
    font-size: clamp(1.6rem, 4vw, 2.2rem);
    line-height: 1.1;
}
```

### 5.6 Navigation Sidebar Item

```css
.fi-sidebar-item-active {
    background: var(--accent-soft);
    border-left: 3px solid var(--accent);
    color: var(--accent);
}

.fi-sidebar-item:hover {
    background: var(--tbtn);
}
```

---

## 6. ProfilAnak — Layout Redesign

Saat ini: flat list 5 section. Target: **hero card + tab-based sections**.

```
┌─────────────────────────────────────────────────────┐
│  [Avatar/Inisial]  AA-00001                         │
│  Nama Lengkap Anak            [Status Badge: AKTIF] │
│  Area: Wilayah Barat  ·  SD Kelas 4  ·  TA 2025/26 │
│  [Tombol Edit]  [Export PDF]                        │
└─────────────────────────────────────────────────────┘

[Tab: Identitas] [Riwayat Pendidikan] [Kegiatan] [Dokumen] [Audit]

--- konten tab ---
```

**Hero card styling:**
```css
.profil-hero {
    background: var(--surface);
    border: 1.5px solid var(--ink);
    border-radius: 26px;
    padding: clamp(22px, 4vw, 40px);
    display: grid;
    grid-template-columns: auto 1fr;
    gap: 24px;
    align-items: center;
}

.profil-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: var(--accent);
    color: #fff;
    font-family: var(--font-serif);
    font-size: 2rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
}
```

---

## 7. Dashboard Layout

```
┌──────────────────────────────────────────────────────────┐
│  Filter: TahunAjaran [dropdown] Area [dropdown]  [Reset] │
├──────────────┬──────────────┬────────────────────────────┤
│  Total Anak  │  Aktif       │  Lulus / Berhenti           │
│  stat card   │  stat card   │  stat card                  │
├──────────────┴──────────────┤                            │
│  Chart: Status Program      │  Chart: Distribusi Tingkat │
│  (donut/pie)                │  (bar)                     │
├─────────────────────────────┴────────────────────────────┤
│  Kegiatan Terbaru (list, 5 items, dengan avatar inisial) │
└──────────────────────────────────────────────────────────┘
```

**Stat card styling** (ikuti re-daily `.box`):
```css
.stat-card {
    background: var(--surface);
    border: 1.5px solid var(--ink);
    border-radius: 22px;
    padding: 24px;
    transition: transform 0.3s cubic-bezier(0.2,0,0,1), box-shadow 0.3s;
}
.stat-card:hover {
    transform: translate(-3px, -3px);
    box-shadow: 6px 6px 0 var(--accent);
}

.stat-number {
    font-family: var(--font-serif);  /* Fraunces */
    font-size: 3rem;
    font-weight: 800;
    line-height: 1;
    color: var(--ink);
}

.stat-label {
    font-size: 0.82rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--mut);
    margin-top: 6px;
}
```

---

## 8. Dark/Light Mode Strategy

Implementasi: **attribute-based** (`data-theme="dark"` di `<html>`) — sama persis dengan re-daily.

```html
<!-- Di view Blade Filament (layout override) -->
<html lang="id" data-theme="light">

<script>
  try {
    document.documentElement.dataset.theme =
      localStorage.getItem('siaa_theme') || 'light';
  } catch(e) {}
</script>
```

```js
// Theme toggle button
function toggleTheme() {
  const root = document.documentElement;
  const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
  root.dataset.theme = next;
  try { localStorage.setItem('siaa_theme', next); } catch(e) {}
}
```

Filament panel dikonfigurasi `->darkMode(true)` — tapi kita override warna via CSS variables supaya konsisten dengan palette kita (tidak pakai dark mode Filament default yang abu-abu flat).

---

## 9. Motion & Animation

Ikuti **Material 3 motion** dari portfolio:

```css
:root {
    --m3-standard:   cubic-bezier(0.2, 0, 0, 1);
    --m3-decelerate: cubic-bezier(0, 0, 0, 1);
    --m3-short:  150ms;
    --m3-medium: 250ms;
    --m3-long:   400ms;
}

/* Page load — fade in */
.fi-main { animation: pageLoad 0.4s var(--m3-decelerate) both; }
@keyframes pageLoad { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

/* Button active press */
button:active, .fi-btn:active { transform: scale(0.97); }

/* Ripple pada primary action */
/* ... (sama dengan portfolio ripple implementation) */
```

---

## 10. Filament Custom Theme — Implementation Steps

### Step 1: Buat Filament Theme

```bash
php artisan make:filament-theme
```

Ini generate `resources/css/filament/admin/theme.css`.

### Step 2: Override CSS Variables

Tambahkan ke `resources/css/filament/admin/theme.css`:

```css
@import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,600;9..144,800&display=swap');

:root {
    /* ... paste semua token dari §2.1 ... */
}

/* Override Filament defaults */
.fi-sidebar {
    background-color: var(--surface) !important;
    border-right: 1px solid var(--line) !important;
}

.fi-topbar {
    background-color: var(--surface) !important;
    border-bottom: 1px solid var(--line) !important;
}
```

### Step 3: Register Theme di Panel Provider

```php
// AdminPanelProvider.php
->viteTheme('resources/css/filament/admin/theme.css')
->colors([
    'primary' => Color::hex('#2d7a6e'),
    'danger'  => Color::hex('#c0392b'),
    'success' => Color::hex('#4a7c3f'),
    'warning' => Color::hex('#b8860b'),
])
->font('Plus Jakarta Sans', provider: GoogleFontProvider::class)
->darkMode(true)
->brandName('SIAA')
->brandLogo(asset('images/logo.svg'))
->favicon(asset('images/favicon.png'))
```

### Step 4: Custom Blade Views (Priority Order)

1. `views/filament/panels/sidebar.blade.php` — logo + nav pill style
2. `views/filament/pages/dashboard.blade.php` — filter persistent + layout
3. `views/filament/pages/profil-anak.blade.php` — hero card + tabs
4. `views/filament/components/badge.blade.php` — status badge colored

---

## 11. Referensi CSS Class Mapping

| Re-Daily / Portfolio | SIAA Filament Equivalent |
|---|---|
| `.nav` (floating pill) | `.fi-topbar` override |
| `.card` (border + hover shadow shift) | Filament card widget override |
| `.eyebrow` (label uppercase pill) | Status badge custom component |
| `.sh h2` (Fraunces section heading) | Section title di resource + ProfilAnak |
| `.btn.p` (filled pill button) | `.fi-btn-primary` override |
| `.box` (info card grid) | Stat widget card |
| `var(--accent)` / `var(--ink)` | Mapped ke Filament `primary` / `gray` |
| `.marq` (marquee) | Tidak dipakai di SIAA (admin tool) |

---

## 12. Responsive Breakpoints

```css
/* Ikuti re-daily breakpoints */
@media (max-width: 1000px) {
    .fi-dashboard-widgets { grid-template-columns: repeat(2, 1fr); }
}

@media (max-width: 768px) {
    .fi-sidebar { display: none; }  /* Pakai Filament mobile drawer default */
    .fi-topbar  { border-radius: 0; top: 0; margin: 0; }
}

@media (max-width: 480px) {
    .fi-dashboard-widgets { grid-template-columns: 1fr; }
}
```

---

## 13. Checklist Implementasi

- [x] `php artisan make:filament-theme` — generate base CSS
- [x] Daftarkan Google Fonts: Plus Jakarta Sans + Fraunces
- [x] Paste color tokens (§2.1) ke `theme.css`
- [x] Set `->colors()` di AdminPanelProvider (§10, Step 3)
- [x] Buat custom badge component untuk status program
- [x] Buat ProfilAnak hero card + roster card grid dengan foto & bio + pagination 6/halaman
- [x] Override stat card dashboard styling (§7)
- [x] Dark mode toggle (`->darkMode(true)`) + SPA mode (`->spa()`)
- [x] Favicon SVG + brand name `SIAA`
- [x] Floating pill topbar (`48px`) + floating vertical sidebar (`border-radius: 24px`)
- [x] Styling komponen detail: `.siaa-control`, Laravel/Filament pagination pill, `.fi-modal-window`, `.fi-dropdown-panel`, `.fi-tabs`, `.fi-badge`, compact table (`0.8rem`)
- [ ] Test manual di mobile viewport 375px dan 768px
- [ ] Audit contrast ratio dark mode secara manual di browser (WCAG AA: min 4.5:1)
