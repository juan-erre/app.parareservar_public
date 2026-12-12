# SaaS de gestión de actividades, reservas y venta de entradas

Plataforma SaaS desarrollada con Laravel para gestionar actividades, sesiones, reservas y venta de entradas. Su arquitectura multi-tenant permite que diferentes entidades trabajen de forma independiente dentro de una misma aplicación, con usuarios, permisos y datos aislados por entidad.

## Características principales

### Arquitectura multi-tenant
- Gestión de múltiples entidades desde una única instalación.
- Contexto de entidad activa para limitar el acceso a los datos.
- Usuarios con posibilidad de pertenecer a distintas entidades.
- Membresías, invitaciones y gestión de participantes.
- Roles y permisos independientes por entidad.
- Separación entre administración de plataforma y administración de cada entidad.

### Administración de la plataforma
- Panel centralizado de administración.
- Gestión de entidades.
- Gestión de planes y suscripciones.
- Administración de usuarios y recursos globales.
- Supervisión de la plataforma.

### Gestión de entidades
- Panel independiente para cada entidad.
- Configuración y administración de la entidad.
- Gestión de miembros, invitaciones y permisos.
- Administración de actividades, sesiones y recursos asociados.

### Actividades y sesiones
- Creación y gestión de actividades.
- Organización de sesiones.
- Configuración de tipos de entradas.
- Asociación de tipos de entradas a sesiones.
- Gestión de espacios, secciones y asientos.
- Configuración de tarifas y comisiones.

### Reservas y venta de entradas
- Gestión de reservas y pedidos.
- Gestión de pagos y reembolsos.
- Generación y administración de entradas.
- Validación de entradas.
- Dispositivos de validación.
- Solicitudes de reembolso.
- Gestión de transferencias y eventos de pago.

### Suscripciones
- Gestión de planes.
- Características asociadas a los planes.
- Asignación de suscripciones a entidades.
- Seguimiento de suscripciones y pagos.

> **Estado de suscripciones:** la versión 1.0 contempla el plan Free, asignado por un administrador de plataforma. No se debe asumir que la facturación automática de suscripciones esté activa.

### Seguridad y control
- Autenticación mediante Laravel Sanctum.
- Control de acceso mediante roles y permisos.
- Auditoría de acciones.
- Middleware de cuenta activa.
- Comprobación de pertenencia a entidades.
- Políticas de autorización.
- Protección de operaciones mediante contexto multi-tenant.

## Arquitectura

La aplicación está organizada por responsabilidades, separando modelos, controladores, servicios, middleware, políticas y paneles administrativos.

Estructura principal:

```text
app/
├── Contracts/
├── Enums/
├── Filament/
├── Http/
│   ├── Controllers/
│   ├── Middleware/
│   ├── Requests/
│   └── Resources/
├── Models/
├── Policies/
├── Services/
└── Tenancy/

database/
├── factories/
├── migrations/
└── seeders/

routes/
├── api.php
├── console.php
└── web.php
```

La estructura representa las áreas principales del proyecto; pueden existir directorios y clases adicionales.

## Paneles de administración

La aplicación dispone de dos paneles diferenciados:

| Panel | Ruta | Función |
|---|---|---|
| Plataforma | `/plataforma` | Administración central del SaaS |
| Entidad | `/entidad` | Gestión de la entidad activa |

El panel de plataforma permite gestionar los recursos globales. El panel de entidad trabaja dentro del contexto de la entidad correspondiente y aplica sus permisos y restricciones de acceso.

## API REST

La API está organizada bajo el prefijo:

```text
/api/v1
```

Utiliza Laravel Sanctum para proteger las operaciones que requieren autenticación.

### Autenticación

Entre las operaciones de autenticación contempladas se encuentran:

- Inicio de sesión.
- Activación de cuenta.
- Consulta del usuario autenticado.
- Cambio de contraseña.
- Cierre de sesión.

### Módulos de API

La API contempla operaciones para los siguientes ámbitos:

- Configuración de entidades.
- Miembros e invitaciones.
- Actividades y sesiones.
- Tipos de entradas.
- Entradas y asientos de sesiones.
- Tipos de tarifas.
- Dispositivos de validación.
- Validación de entradas.
- Solicitudes de reembolso.

Las rutas de gestión están protegidas mediante autenticación, comprobación de cuenta activa y contexto de entidad. También se utilizan rutas anidadas y vinculaciones de modelos para limitar el acceso a los recursos correspondientes.

### Webhooks de pago

La aplicación dispone de una entrada de webhooks:

```http
POST /api/v1/webhooks/{provider}
```

La integración está desacoplada mediante contratos y registros de proveedores, lo que permite incorporar distintos sistemas de pago.

La existencia de esta arquitectura no implica que todos los proveedores estén implementados o configurados en producción.

## Tecnologías

### Backend

| Tecnología | Versión declarada |
|---|---|
| PHP | `^8.3` |
| Laravel Framework | `^13.17` |
| Filament | `^5.0` |
| Laravel Sanctum | `^4.0` |
| Laravel Tinker | `^3.0` |
| Laravel Auditing | `^14.0` |
| Spatie Laravel Permission | `^8.0` |

### Herramientas de desarrollo y testing

| Dependencia | Versión declarada |
|---|---|
| FakerPHP Faker | `^1.23` |
| Laravel Pail | `^1.2.5` |
| Laravel Pint | `^1.27` |
| Laravel Sail | `^1.68` |
| Mockery | `^1.6` |
| Collision | `^8.6` |
| PHPUnit | `^12.5.12` |

### Frontend y compilación de recursos

| Dependencia | Versión declarada | Versión en lockfile |
|---|---:|---:|
| Tailwind CSS | `^4.3.3` | `4.3.5` |
| `@tailwindcss/vite` | `^4.3.3` | `4.3.5` |
| Vite | `^8.0.0` | `8.4.2` |
| Laravel Vite Plugin | `^3.1` | `3.2.1` |
| Concurrently | `^10.0.3` | `10.1.0` |

Las versiones declaradas corresponden a los rangos de `composer.json` y `package.json`. Las versiones instaladas se han tomado de los archivos de bloqueo disponibles.

## Seguridad

La arquitectura incorpora diferentes mecanismos de protección:

- Autenticación mediante Sanctum.
- Comprobación del estado de las cuentas.
- Validación del acceso a cada entidad.
- Contexto multi-tenant aplicado mediante middleware.
- Roles y permisos con Spatie Laravel Permission.
- Políticas de autorización.
- Restricción de consultas a los recursos de la entidad activa.
- Limitación de intentos de inicio de sesión.
- Verificación de webhooks de pago.
- Auditoría de acciones mediante Laravel Auditing.

La separación entre los paneles de plataforma y entidad evita tratar los permisos globales como permisos automáticos de gestión sobre los datos de cualquier entidad.

## Tareas programadas

La aplicación incorpora un comando para caducar reservas:

```bash
php artisan reservations:expire
```

La tarea está programada para ejecutarse cada minuto mediante el Scheduler de Laravel y utiliza `withoutOverlapping()` para evitar ejecuciones simultáneas.

En producción debe configurarse el cron del planificador de Laravel:

```cron
* * * * * cd /ruta/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

## Instalación

### Requisitos

- PHP 8.3 o superior.
- Composer.
- Node.js y npm.
- Una base de datos compatible con la configuración de Laravel.
- Extensiones PHP requeridas por Laravel y sus dependencias.

El archivo de dependencias de frontend incluye herramientas que requieren versiones modernas de Node.js. Conviene utilizar Node.js 22 o superior para el entorno de desarrollo.

### 1. Clonar el repositorio

```bash
git clone URL_DEL_REPOSITORIO
cd NOMBRE_DEL_PROYECTO
```

### 2. Instalar dependencias PHP

```bash
composer install
```

### 3. Configurar el entorno

```bash
cp .env.example .env
```

Configurar en `.env` los parámetros de conexión a la base de datos y el resto de variables necesarias para el entorno.

### 4. Generar la clave de aplicación

```bash
php artisan key:generate
```

### 5. Ejecutar migraciones

```bash
php artisan migrate
```

### 6. Instalar dependencias frontend

```bash
npm install
```

### 7. Compilar recursos

```bash
npm run build
```

### 8. Iniciar el entorno de desarrollo

```bash
composer run dev
```

Los comandos disponibles dependen de la configuración del proyecto y del entorno donde se despliegue.

## Testing

Para ejecutar las pruebas automatizadas:

```bash
php artisan test
```

También está disponible el script:

```bash
composer test
```

## Configuración de producción

Antes de desplegar la aplicación:

- Configurar las variables de entorno de producción.
- Utilizar una clave de aplicación propia.
- Configurar la base de datos.
- Ejecutar las migraciones.
- Compilar los recursos frontend.
- Configurar el cron del Scheduler.
- Configurar los proveedores de pago que realmente se vayan a utilizar.
- Revisar los permisos de almacenamiento y archivos.
- Mantener las credenciales y secretos fuera del repositorio.
- Configurar HTTPS y las medidas de seguridad del servidor.

No se deben subir al repositorio archivos `.env`, claves privadas ni credenciales de proveedores externos.

## Estado del proyecto

La aplicación cuenta con una arquitectura multi-tenant, dos paneles administrativos, gestión de entidades y usuarios, módulos de actividades, sesiones, reservas y entradas, además de una API versionada.

La arquitectura de pagos y reembolsos está preparada para trabajar mediante proveedores desacoplados. La disponibilidad de cada proveedor depende de su implementación y configuración.

En la versión 1.0, el plan Free es el contemplado para las entidades y su asignación corresponde al administrador de plataforma.

## Licencia

Este proyecto declara licencia MIT en su archivo `composer.json`. La licencia definitiva del repositorio debe mantenerse alineada con la decisión de distribución del proyecto.