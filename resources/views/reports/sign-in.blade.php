<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Opening reports · {{ config('vcc.name') }}</title>
    <style>body{font-family:system-ui,-apple-system,'Segoe UI',sans-serif;color:#334155;display:grid;place-items:center;min-height:100vh;margin:0;background:#f8fafc}main{text-align:center;padding:2rem}a,button{color:#0369a1}</style>
</head>
<body>
<main>
    @if (! $configured)
        <p>Reporting is not set up on this server yet. Please contact support.</p>
    @elseif ($password === '')
        <p>Your portal password can't be passed to Pentaho automatically.</p>
        <p><a href="{{ $loginUrl }}">Sign in to Pentaho</a> with your portal username and password.</p>
    @else
        <form id="pentaho-sign-in" method="POST" action="{{ $action }}">
            <input type="hidden" name="j_username" value="{{ $username }}">
            <input type="hidden" name="j_password" value="{{ $password }}">
            <input type="hidden" name="locale" value="en_US">
            <p>Opening reports…</p>
            <noscript><button type="submit">Continue to reports</button></noscript>
        </form>
        <script>document.getElementById('pentaho-sign-in').submit();</script>
    @endif
</main>
</body>
</html>
