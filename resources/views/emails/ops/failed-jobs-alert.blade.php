<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Failed queue job terdeteksi</title>
</head>
<body>
    <p>{{ $failedJobCount }} failed queue job baru terdeteksi pada {{ $detectedAt }}.</p>
    <p>Periksa daftar kegagalan dengan <code>php artisan queue:failed</code>, lalu ulangi dengan <code>php artisan queue:retry all</code> setelah penyebabnya diperbaiki.</p>
    <p>Detail payload dan exception sengaja tidak dimasukkan ke email ini.</p>
</body>
</html>
