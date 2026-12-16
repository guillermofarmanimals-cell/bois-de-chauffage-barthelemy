<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion administration</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('media/favicon/default/favicon.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('media/favicon/default/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}">
    <style>
        body { font-family: Poppins, sans-serif; background: #f6f1ea; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        form { background: #fff; padding: 24px; border-radius: 12px; width: min(420px, calc(100% - 32px)); }
        input { width: 100%; padding: 10px; margin: 6px 0 12px; box-sizing: border-box; }
        button { background: #472200; color: #fff; border: 0; border-radius: 8px; padding: 10px 14px; }
        .error { color: #8a1f11; }
    </style>
</head>
<body>
    <form method="post" action="{{ route('admin.login') }}">
        @csrf
        <h1>Administration</h1>
        <p>Compte : admin@boutique-biomasse.fr</p>
        <label for="email">E-mail</label>
        <input id="email" type="email" name="email" required value="{{ old('email') }}">
        <label for="password">Mot de passe</label>
        <input id="password" type="password" name="password" required>
        @foreach ($errors->all() as $error)
            <p class="error">{{ $error }}</p>
        @endforeach
        <button type="submit">Se connecter</button>
    </form>
</body>
</html>
