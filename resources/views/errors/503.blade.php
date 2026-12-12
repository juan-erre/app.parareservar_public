<!DOCTYPE html>
<html lang="es">

<head>

  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex,follow">
  <title>En mantenimiento | parareservar.es</title>
  <link rel="icon" type="image/png" sizes="76x76" href="{{ Storage::url('imagenes/favicon/favicon.ico') }}">  
 
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: Arial, Helvetica, sans-serif;
    }

    body {
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #1e3c72, #2a5298);
      color: #ffffff;
      text-align: center;
    }

    .container {
      max-width: 600px;
      padding: 40px;
      background: rgba(0, 0, 0, 0.25);
      border-radius: 16px;
      box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
    }

    h1 {
      font-size: 2.5rem;
      margin-bottom: 16px;
    }

    p {
      font-size: 1.1rem;
      margin-bottom: 24px;
      opacity: 0.9;
    }

    a{
      color: whitesmoke;
    }

    .loader {
      width: 64px;
      height: 64px;
      border: 6px solid rgba(255, 255, 255, 0.3);
      border-top: 6px solid #ffffff;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      margin: 0 auto 24px;
    }

    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }

    .footer {
      margin-top: 16px;
      font-size: 0.9rem;
      opacity: 0.8;
    }
  </style>

</head>

<body>

  <div class="container">
    <div class="loader"></div>
    <h1>Sitio en mantenimiento</h1>
    <p>Estamos trabajando para ofrecerte algo increíble.<br />Vuelve pronto.</p>
    <div class="footer">© {{ date('Y') }} parareservar.es</div>
  </div>

</body>

</html>