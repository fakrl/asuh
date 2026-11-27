<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 — Halaman Tidak Ditemukan | SIAA</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --bg:#f5f5f0; --surface:#fff; --ink:#1a1a18; --sec:#5a5a52; --accent:#2d7a6e; --line:rgba(26,26,24,.12); }
        @media (prefers-color-scheme: dark) { :root { --bg:#111210; --surface:#1c1c1a; --ink:#f0f0ea; --sec:#a8a89e; --accent:#4db8a8; --line:rgba(240,240,234,.12); } }
        * { box-sizing:border-box; margin:0; padding:0; }
        body { min-height:100vh; display:grid; place-items:center; padding:24px; background:var(--bg); color:var(--ink); font-family:'Plus Jakarta Sans',system-ui,sans-serif; }
        .card { max-width:460px; width:100%; background:var(--surface); border:1.5px solid var(--ink); border-radius:26px; padding:36px; box-shadow:8px 8px 0 var(--accent); }
        .code { font-family:'Fraunces',Georgia,serif; font-size:3.5rem; font-weight:700; line-height:1; color:var(--accent); }
        h1 { font-family:'Fraunces',Georgia,serif; font-size:1.5rem; margin:12px 0 8px; }
        p { color:var(--sec); font-size:0.95rem; line-height:1.6; margin-bottom:24px; }
        .btn { display:inline-flex; align-items:center; gap:8px; padding:10px 22px; border-radius:999px; background:var(--ink); color:var(--bg); text-decoration:none; font-weight:600; font-size:0.9rem; border:1.5px solid var(--ink); }
    </style>
</head>
<body>
    <main class="card">
        <div class="code">404</div>
        <h1>Halaman Tidak Ditemukan</h1>
        <p>Halaman yang Anda cari tidak tersedia atau telah dipindahkan.</p>
        <a class="btn" href="{{ url('/admin') }}">Kembali ke Dashboard</a>
    </main>
</body>
</html>
