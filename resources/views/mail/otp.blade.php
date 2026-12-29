<!doctype html><html lang="id"><body style="font-family:Arial,Helvetica,sans-serif;background:#101923;color:#e4edf7;padding:32px;margin:0">
<div style="max-width:480px;margin:auto;background:#192533;border:1px solid #324255;border-radius:9px;padding:28px">
<h1 style="font-size:18px;color:#e4edf7;margin:0 0 8px">{{ $purpose === 'reset' ? 'Reset kata sandi Sertika' : 'Login Sertika' }}</h1>
<p style="color:#a6b6c9;font-size:13px;line-height:1.6">Gunakan kode berikut pada halaman {{ $purpose === 'reset' ? 'atur ulang kata sandi' : 'login' }}. Kode berlaku 5 menit dan tidak boleh dibagikan kepada siapa pun.</p>
<div style="font-size:32px;letter-spacing:8px;font-weight:700;color:#b59a63;padding:12px 0">{{ $code }}</div>
<p style="color:#a6b6c9;font-size:11px;margin-top:20px">Jika Anda tidak meminta kode ini, abaikan email ini.</p>
</div>
</body></html>
