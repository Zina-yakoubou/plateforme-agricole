<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hors connexion</title>
</head>
<body style="font-family:sans-serif;text-align:center;padding:40px;">
    <h1>Pas de connexion</h1>
    <p>Reconnectez-vous pour accéder à {{ $appNom ?? config('app.name', 'SIRA') }}.</p>
    <button type="button" onclick="location.reload()">Réessayer</button>
</body>
</html>
