
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>Aceptar invitación</title>

    <style>
        :root {
            color-scheme: light;
            font-family: system-ui, -apple-system, BlinkMacSystemFont,
                "Segoe UI", sans-serif;
            color: #172033;
            background: #f3f5f9;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
        }

        main {
            width: 100%;
            max-width: 480px;
            background: white;
            border: 1px solid #e1e6ef;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 12px 36px rgb(20 35 60 / 8%);
        }

        h1 { margin-top: 0; font-size: 1.6rem; }
        p { line-height: 1.6; }
        label { display: block; margin-top: 16px; font-weight: 600; }

        input {
            width: 100%;
            padding: 12px;
            margin-top: 6px;
            border: 1px solid #cbd3e0;
            border-radius: 8px;
            font: inherit;
        }

        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px 16px;
            border: 0;
            border-radius: 8px;
            background: #2459c4;
            color: white;
            font: inherit;
            font-weight: 600;
            cursor: pointer;
        }

        button:disabled { opacity: .6; cursor: wait; }

        .message {
            margin-top: 18px;
            padding: 12px;
            border-radius: 8px;
            background: #f0f3f8;
            overflow-wrap: anywhere;
        }

        .error {
            color: #922b21;
            background: #fff0ee;
        }

        .success {
            color: #17633a;
            background: #eaf8ef;
        }

        [hidden] { display: none !important; }
    </style>
</head>
<body>
<main>
    <h1>Aceptar invitación</h1>

    <p id="status" role="status" aria-live="polite">
        Consultando la invitación…
    </p>

    <section id="invitation" hidden>
        <p>Has recibido una invitación para unirte a:</p>
        <p><strong id="entity-name"></strong></p>
        <p>Rol propuesto: <strong id="role-name"></strong></p>
        <p>Caduca: <strong id="expires-at"></strong></p>

        <form id="login-form">
            <p>Inicia sesión con la cuenta cuyo correo recibió la invitación.</p>

            <label for="email">Correo electrónico</label>
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                required
                maxlength="255"
            >

            <label for="password">Contraseña</label>
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
                maxlength="255"
            >

            <button id="login-button" type="submit">
                Iniciar sesión
            </button>
        </form>

        <button id="show-register-button" type="button">
            ¿No tienes cuenta? Crear cuenta
        </button>

        <section id="register-section" hidden>
            <h2>Crear cuenta</h2>

            <p>
                Regístrate con el mismo correo electrónico que recibió
                la invitación. Después tendrás que verificar tu cuenta.
            </p>

            <form id="register-form">
                <label for="register-first-name">Nombre</label>
                <input
                    id="register-first-name"
                    name="first_name"
                    type="text"
                    autocomplete="given-name"
                    maxlength="100"
                    required
                >

                <label for="register-last-name">Apellidos</label>
                <input
                    id="register-last-name"
                    name="last_name"
                    type="text"
                    autocomplete="family-name"
                    maxlength="150"
                    required
                >

                <label for="register-email">Correo electrónico</label>
                <input
                    id="register-email"
                    name="email"
                    type="email"
                    autocomplete="email"
                    maxlength="255"
                    required
                >

                <label for="register-password">Contraseña</label>
                <input
                    id="register-password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="255"
                    required
                >

                <label for="register-password-confirmation">
                    Confirmar contraseña
                </label>
                <input
                    id="register-password-confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    minlength="8"
                    maxlength="255"
                    required
                >

                <button id="register-button" type="submit">
                    Crear cuenta
                </button>
            </form>

            <button id="show-login-button" type="button">
                Ya tengo una cuenta
            </button>
        </section>

        <section id="acceptance-section" hidden>
            <p id="authenticated-message">
                Has iniciado sesión. Revisa la invitación antes de aceptarla.
            </p>

            <button id="accept-button" type="button">
                Aceptar invitación
            </button>
        </section>
    </section>

    <p id="feedback" class="message" role="alert" hidden></p>
</main>

<script>

(() => {
    'use strict';

    const statusElement = document.getElementById('status');
    const invitationElement = document.getElementById('invitation');
    const feedbackElement = document.getElementById('feedback');
    const form = document.getElementById('login-form');
    const loginButton = document.getElementById('login-button');
    const acceptButton = document.getElementById('accept-button');
    const acceptanceSection = document.getElementById('acceptance-section');

    const registerSection = document.getElementById('register-section');
    const showRegisterButton = document.getElementById('show-register-button');
    const showLoginButton = document.getElementById('show-login-button');
    const registerForm = document.getElementById('register-form');
    const registerButton = document.getElementById('register-button');

    const params = new URLSearchParams(window.location.hash.slice(1));
    const invitationToken = params.get('token');



    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );

    let invitationLoaded = false;
    let accessToken = null;
    let acceptanceInProgress = false;

    function showFeedback(message, type = 'error') {
        feedbackElement.textContent = message;
        feedbackElement.className = 'message ' + type;
        feedbackElement.hidden = false;
    }

    showRegisterButton.addEventListener('click', () => {
        form.hidden = true;
        showRegisterButton.hidden = true;
        registerSection.hidden = false;
        feedbackElement.hidden = true;
    });

    showLoginButton.addEventListener('click', () => {
        registerSection.hidden = true;
        form.hidden = false;
        showRegisterButton.hidden = false;
        feedbackElement.hidden = true;
    });

    registerForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!invitationLoaded) {
            return;
        }

        registerButton.disabled = true;
        feedbackElement.hidden = true;

        try {
            const email = document
                .getElementById('register-email')
                .value
                .trim()
                .toLowerCase();

            const password = document.getElementById('register-password').value;
            const passwordConfirmation = document.getElementById(
                'register-password-confirmation'
            ).value;

            if (password !== passwordConfirmation) {
                throw new Error('Las contraseñas no coinciden.');
            }

            const response = await postJson('/api/v1/auth/register', {
                first_name: document.getElementById('register-first-name').value.trim(),
                last_name: document.getElementById('register-last-name').value.trim(),
                email,
                password,
                password_confirmation: passwordConfirmation
            });

            const data = await readJson(response);

            if (!response.ok) {
                throw new Error(
                    apiMessage(data, 'No se pudo crear la cuenta.')
                );
            }

            registerForm.hidden = true;
            showRegisterButton.hidden = true;
            showLoginButton.hidden = true;

            statusElement.textContent = 'Cuenta creada';

            showFeedback(
                'Tu cuenta se ha creado. Revisa el correo de activación y confirma tu dirección. Después, vuelve a abrir el enlace original de invitación, inicia sesión y pulsa «Aceptar invitación». Recuerda utilizar el mismo correo al que se envió la invitación.',
                'success'
            );
        } catch (error) {
            showFeedback(
                error instanceof Error
                    ? error.message
                    : 'Se produjo un error al crear la cuenta.'
            );
        } finally {
            registerButton.disabled = false;
            document.getElementById('register-password').value = '';
            document.getElementById('register-password-confirmation').value = '';
        }
    });

    async function readJson(response) {
        try {
            return await response.json();
        } catch {
            return {};
        }
    }

    function apiMessage(data, fallback) {
        if (typeof data.message === 'string') {
            return data.message;
        }

        if (data.errors && typeof data.errors === 'object') {
            const first = Object.values(data.errors).flat()[0];

            if (typeof first === 'string') {
                return first;
            }
        }

        return fallback;
    }

    async function postJson(url, body, token = null) {
        const headers = {
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };

        if (token) {
            headers.Authorization = 'Bearer ' + token;
        }

        return fetch(url, {
            method: 'POST',
            headers,
            credentials: 'same-origin',
            cache: 'no-store',
            referrerPolicy: 'no-referrer',
            body: JSON.stringify(body)
        });
    }

    async function loadInvitation() {
        if (
            !invitationToken ||
            !/^[A-Za-z0-9]{64}$/.test(invitationToken)
        ) {
            statusElement.textContent =
                'El enlace de invitación no es válido.';
            return;
        }

        try {
            const response = await postJson(
                '/api/v1/invitations/lookup',
                { token: invitationToken }
            );

            const data = await readJson(response);

            if (!response.ok) {
                statusElement.textContent =
                    response.status === 404
                        ? 'La invitación no existe, ha caducado, fue revocada o la entidad no está disponible.'
                        : 'No se pudo consultar la invitación. Inténtalo de nuevo más tarde.';
                return;
            }

            const details = data.data;

            if (!details?.entity?.name || !details.role) {
                statusElement.textContent =
                    'El servidor devolvió información incompleta sobre la invitación.';
                return;
            }

            document.getElementById('entity-name').textContent =
                details.entity.name;

            document.getElementById('role-name').textContent =
                details.role;

            const expiry = new Date(details.expires_at);

            document.getElementById('expires-at').textContent =
                Number.isNaN(expiry.getTime())
                    ? details.expires_at
                    : expiry.toLocaleString('es-ES');

            statusElement.textContent =
                'Revisa los datos de la invitación antes de continuar.';

            invitationElement.hidden = false;
            invitationLoaded = true;
        } catch {
            statusElement.textContent =
                'No se pudo conectar con el servidor. Comprueba tu conexión e inténtalo de nuevo.';
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (!invitationLoaded || accessToken) {
            return;
        }

        loginButton.disabled = true;
        feedbackElement.hidden = true;

        try {
            const email =
                document.getElementById('email').value.trim();

            const password =
                document.getElementById('password').value;

            const response = await postJson('/api/v1/auth/login', {
                email,
                password,
                device_name: 'invitation-acceptance'
            });

            const data = await readJson(response);

            if (!response.ok) {
                throw new Error(
                    apiMessage(data, 'No se pudo iniciar sesión.')
                );
            }

            const token = data.data?.token;

            if (typeof token !== 'string' || token.length === 0) {
                throw new Error(
                    'El servidor no devolvió una credencial válida.'
                );
            }

            accessToken = token;

            form.hidden = true;
            acceptanceSection.hidden = false;

            statusElement.textContent =
                'Sesión iniciada. La invitación todavía no se ha aceptado.';

            showFeedback(
                'Comprueba la entidad y el rol. Pulsa «Aceptar invitación» únicamente si deseas incorporarte.',
                'success'
            );
        } catch (error) {
            showFeedback(
                error instanceof Error
                    ? error.message
                    : 'Se produjo un error al iniciar sesión.'
            );
        } finally {
            loginButton.disabled = false;
            document.getElementById('password').value = '';
        }
    });

    acceptButton.addEventListener('click', async () => {
        if (
            !invitationLoaded ||
            !accessToken ||
            acceptanceInProgress
        ) {
            return;
        }

        acceptanceInProgress = true;
        acceptButton.disabled = true;
        feedbackElement.hidden = true;

        try {
            const response = await postJson(
                '/api/v1/invitations/accept',
                { token: invitationToken },
                accessToken
            );

            const data = await readJson(response);

            if (!response.ok) {
                throw new Error(
                    apiMessage(data, 'No se pudo aceptar la invitación.')
                );
            }

            const entityName =
                document.getElementById('entity-name').textContent;

            acceptanceSection.hidden = true;
            statusElement.textContent =
                'La invitación se ha aceptado correctamente.';

            showFeedback(
                'Ya perteneces a ' + entityName + '.',
                'success'
            );
        } catch (error) {
            showFeedback(
                error instanceof Error
                    ? error.message
                    : 'Se produjo un error al aceptar la invitación.'
            );
        } finally {
            if (accessToken) {
                try {
                    await postJson(
                        '/api/v1/auth/logout',
                        {},
                        accessToken
                    );
                } catch {
                    // No ocultar el resultado de la aceptación.
                }

                accessToken = null;
            }

            acceptanceInProgress = false;
            acceptButton.disabled = false;
        }
    });

    loadInvitation();
})();

</script>
</body>
</html>
