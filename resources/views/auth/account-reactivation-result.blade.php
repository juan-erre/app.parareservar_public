<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f3f4f6;
            font-family: Arial, Helvetica, sans-serif;
            color: #1f2937;
        }

        .container {
            width: 100%;
            max-width: 480px;
            padding: 40px 32px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.07);
            text-align: center;
        }

        .icon {
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
            border-radius: 50%;
            font-size: 32px;
            font-weight: bold;
        }

        .success .icon {
            background: #dcfce7;
            color: #15803d;
        }

        .error .icon {
            background: #fee2e2;
            color: #b91c1c;
        }

        h1 {
            margin: 0 0 16px;
            font-size: 25px;
        }

        p {
            margin: 0;
            color: #6b7280;
            font-size: 16px;
            line-height: 1.6;
        }

        .login-button {
            display: inline-block;
            margin-top: 28px;
            padding: 13px 24px;
            border-radius: 8px;
            background: #2563eb;
            color: #ffffff;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s ease;
        }

        .login-button:hover {
            background: #1d4ed8;
        }

        .login-button:focus-visible {
            outline: 3px solid #93c5fd;
            outline-offset: 3px;
        }
    </style>
</head>
<body>
    <main class="container {{ $success ? 'success' : 'error' }}">
        <div class="icon" aria-hidden="true">
            {{ $success ? '✓' : '!' }}
        </div>

        <h1>{{ $title }}</h1>

        <p>{{ $message }}</p>

        <a
            href="{{ url('/') }}"
            class="login-button"
        >
            Volver al inicio de sesión
        </a>
    </main>
</body>
</html>
