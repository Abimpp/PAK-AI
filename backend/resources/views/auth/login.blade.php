<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · PAK-AI</title>
<style>
:root{color-scheme:light;--bad:#DC2626;--accent:#0F766E;--border:#E2E8F0;--surface:#FFFFFF;--canvas:#F8FAFC;--text:#0F172A;--muted:#475569}
*{box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center;padding:16px;line-height:1.5;background:var(--canvas);color:var(--text)}
.card{width:100%;max-width:400px;border:1px solid var(--border);border-radius:14px;padding:24px;background:var(--surface);box-shadow:0 4px 12px rgba(15,23,42,.05)}
h1{margin:0 0 4px;font-size:1.35rem;color:var(--accent)}
small{color:var(--muted);display:block;margin-bottom:14px}
label{display:block;font-size:.9rem;margin-top:10px}
input[type="email"],input[type="password"],input[type="text"]{width:100%;padding:9px 10px;margin-top:4px;font:inherit;border:1px solid var(--border);border-radius:6px;background:transparent}
button{width:100%;padding:10px;margin-top:14px;font:inherit;font-weight:600;border-radius:6px;border:1px solid var(--accent);background:var(--accent);color:#fff;cursor:pointer}
.bad{color:var(--bad);font-size:.9rem;margin:6px 0}
.foot{margin-top:14px;font-size:.9rem;text-align:center}
</style>
</head>
<body>
<div class="card">
  <h1>Masuk ke PAK-AI</h1>
  <small>Platform Kasir POS &amp; Asisten AI UMKM Restoran</small>

  @foreach($errors->all() as $e)<p class="bad">{{ $e }}</p>@endforeach

  <form method="post" action="{{ url('/login') }}">@csrf
    <label>Email
      <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
    </label>
    <label>Password
      <input type="password" name="password" placeholder="Masukkan password" required>
    </label>
    <label style="display:flex;align-items:center;gap:6px;margin-top:10px;font-size:.88rem">
      <input type="checkbox" name="remember" value="1"> Ingat saya
    </label>
    <button type="submit">Masuk</button>
  </form>

  <div class="foot">
    Belum punya akun? <a href="{{ url('/register') }}">Daftar di sini</a>
  </div>
</div>
</body>
</html>
