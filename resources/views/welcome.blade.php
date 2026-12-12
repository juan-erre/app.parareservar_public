
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#153F2D">

    <title>ParaReservar.es | Reservas online</title>

    <meta name="description"
          content="ParaReservar.es. Plataforma de reservas online de entradas, espacios y servicios.">

    <link rel="icon" href="{{ Storage::url('imagenes/favicon/favicon.ico') }}">

    <style>
        :root {
            --green: #153F2D;
            --green-light: #24543D;
            --gold: #C6A052;
            --gold-light: #E0C58C;
            --ivory: #F8F7F2;
            --white: #FFFFFF;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: var(--ivory);
            font-family: Arial, Helvetica, sans-serif;
        }

        .welcome {
            position: relative;
            z-index: 2;
            width: 100%;
            padding: 30px 20px;
            text-align: center;
            animation: appear 1.2s cubic-bezier(.16, 1, .3, 1) both;
        }

        .logo {
            width: 150px;
            height: 150px;
            object-fit: contain;
            margin-bottom: 30px;
        }

        .brand {
            color: var(--green);
            font-size: clamp(2.8rem, 8vw, 5.5rem);
            font-weight: 700;
            letter-spacing: -3px;
        }

        .brand span {
            color: var(--gold);
        }

        .separator {
            width: 100px;
            height: 2px;
            margin: 35px auto 25px;
            background: var(--gold);
        }

        .tagline {
            color: var(--green-light);
            font-size: clamp(.8rem, 2vw, 1.1rem);
            letter-spacing: 4px;
            line-height: 1.8;
            text-transform: uppercase;
        }

        /* Acceso a entidades */
        .access-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            margin-top: 38px;
            padding: 16px 34px;
            border: 1px solid var(--gold);
            border-radius: 6px;
            background: var(--green);
            color: var(--white);
            font-size: .9rem;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-decoration: none;
            text-transform: uppercase;
            transition: all .3s ease;
        }

        .access-button:hover {
            background: var(--green-light);
            border-color: var(--gold-light);
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(21, 63, 45, .15);
        }

        .access-button svg {
            width: 18px;
            height: 18px;
            stroke: var(--gold-light);
        }

        .decoration {
            position: fixed;
            width: 400px;
            height: 400px;
            border: 1px solid rgba(198, 160, 82, .15);
            border-radius: 50%;
            pointer-events: none;
        }

        .decoration.top {
            top: -280px;
            right: -120px;
        }

        .decoration.bottom {
            bottom: -300px;
            left: -150px;
        }

        footer {
            position: fixed;
            bottom: 25px;
            width: 100%;
            text-align: center;
            color: #8A8B80;
            font-size: .75rem;
            letter-spacing: 2px;
        }

        @keyframes appear {
            0% {
                opacity: 0;
                transform: translateY(25px);
            }

            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 600px) {
            .logo {
                width: 120px;
                height: 120px;
            }

            .brand {
                letter-spacing: -2px;
            }

            .tagline {
                letter-spacing: 2px;
            }

            .access-button {
                padding: 15px 25px;
                font-size: .8rem;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .welcome {
                animation: none;
            }

            .access-button {
                transition: none;
            }
        }
    </style>
</head>

<body>

    <div class="decoration top"></div>
    <div class="decoration bottom"></div>

    <main class="welcome">

        <img
            src="{{ Storage::url('imagenes/favicon/favicon.ico') }}"
            alt="Logotipo ParaReservar.es"
            class="logo"
        >

        <h1 class="brand">
            ParaReservar<span>.es</span>
        </h1>

        <div class="separator"></div>

        <p class="tagline">
            Reservas online de entradas, espacios y servicios
        </p>

        <a
            href="https://app.parareservar.es/entidad"
            class="access-button"
            aria-label="Acceder al espacio de entidades"
        >
            Acceso para entidades

            <svg
                xmlns="http://www.w3.org/2000/svg"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="1.8"
                stroke="currentColor"
                aria-hidden="true"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M7 17 17 7M7 7h10v10"
                />
            </svg>
        </a>

    </main>

    <footer>
        © {{ date('Y') }} ParaReservar.es
    </footer>

</body>
</html>
