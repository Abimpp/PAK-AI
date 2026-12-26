<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar · PAK-AI</title>
<style>
:root{color-scheme:light;--bad:#DC2626;--accent:#0F766E;--border:#E2E8F0;--surface:#FFFFFF;--canvas:#F8FAFC;--text:#0F172A;--muted:#475569}
*{box-sizing:border-box}
body{font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;margin:0;min-height:100vh;display:grid;place-items:center;padding:16px;line-height:1.5;background:var(--canvas);color:var(--text)}
.card{width:100%;max-width:400px;border:1px solid var(--border);border-radius:14px;padding:24px;background:var(--surface);box-shadow:0 4px 12px rgba(15,23,42,.05)}
h1{margin:0 0 4px;font-size:1.35rem;color:var(--accent)}
small{color:var(--muted);display:block;margin-bottom:14px}
label{display:block;font-size:.9rem;margin-top:10px}
input{width:100%;padding:9px 10px;margin-top:4px;font:inherit;border:1px solid var(--border);border-radius:6px;background:transparent}
button{width:100%;padding:10px;margin-top:14px;font:inherit;font-weight:600;border-radius:6px;border:1px solid var(--accent);background:var(--accent);color:#fff;cursor:pointer}
.bad{color:var(--bad);font-size:.9rem;margin:6px 0}
.foot{margin-top:14px;font-size:.9rem;text-align:center}
</style>
</head>
<body>
<div class="card">
  <h1>Daftar Akun PAK-AI</h1>
  <small>Buat akun pemilik dan profil restoran UMKM Anda</small>

  @foreach($errors->all() as $e)<p class="bad">{{ $e }}</p>@endforeach

  <form method="post" action="{{ url('/register') }}">@csrf
    <label>Nama Lengkap Pemilik
      <input type="text" name="name" value="{{ old('name') }}" placeholder="Contoh: Beni" required autofocus>
    </label>
    <label>Nama Restoran
      <input type="text" name="restaurant_name" value="{{ old('restaurant_name') }}" placeholder="Contoh: Ayam Geprek Mas Beni">
    </label>
    <label>Email
      <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@restoran.id" required>
    </label>
    <label>Kata Sandi (min. 8 karakter)
      <input type="password" name="password" placeholder="Minimal 8 karakter" required>
    </label>
    <label>Ulangi Password
      <input type="password" name="password_confirmation" placeholder="Ulangi password" required>
    </label>
    <button type="submit">Daftar &amp; Masuk</button>
  </form>

  <div class="foot">
    Sudah punya akun? <a href="{{ url('/login') }}">Masuk di sini</a>
  </div>
</div>
</body>
</html>
