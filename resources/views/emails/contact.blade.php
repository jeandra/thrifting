<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pesan kontak: {{ $subjectLine }}</title>
</head>
<body style="font-family: sans-serif; color: #111; line-height: 1.6;">
    <p>Pesan baru dari halaman kontak.</p>

    <p>
        <strong>Nama:</strong> {{ $senderName }}<br>
        <strong>Email:</strong> {{ $senderEmail }}<br>
        <strong>Subjek:</strong> {{ $subjectLine }}
    </p>

    <p style="white-space: pre-line;">{{ $bodyText }}</p>
</body>
</html>
