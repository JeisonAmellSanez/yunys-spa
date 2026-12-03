# YUNYS SPA

Aplicación para gestionar servicios, reservas, agenda y registros de trabajo de YUNYS SPA. La aplicación está organizada con Laravel MVC: controladores en `app/Http/Controllers`, modelos en `app/Models` y vistas Blade en `resources/views`.

## Requisitos

- XAMPP con PHP 8.2 o superior y MySQL/MariaDB.
- Composer.
- Apache con `mod_rewrite` habilitado.

## Iniciar en XAMPP

1. Inicia Apache y MySQL desde el panel de XAMPP.
2. Usa la base de datos `yunys_spa` existente o crea una nueva con ese nombre.
3. Si no existe `.env`, créalo a partir de la plantilla:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Configura `.env` con el host, puerto, base de datos y usuario MySQL de tu instalación. En una instalación nueva genera la clave una sola vez; no la regeneres sobre una instalación existente:

   ```powershell
   C:\xampp\php\php.exe artisan key:generate
   ```

   No compartas `.env`: contiene la clave de la aplicación y la configuración local de la base de datos.
5. Si la carpeta `vendor` no está disponible, instala las dependencias desde la raíz:

   ```powershell
   composer install
   ```

6. Haz una copia de seguridad de la base de datos antes de aplicar cambios. La migración de Laravel adopta las tablas existentes, agrega lo que falte y el seeder incorpora únicamente servicios que todavía no estén registrados:

   ```powershell
   C:\xampp\php\php.exe artisan migrate --seed
   ```

   No vuelvas a importar `schema.sql` sobre una base de datos con información; el esquema histórico está conservado en `legacy/`.
7. Abre `http://localhost/yunys-spa/`. La raíz redirige al punto de entrada de Laravel en `public/`.

Si es una instalación nueva, la ruta `/setup` permite crear la primera cuenta administradora. En una base existente se conservan las cuentas y contraseñas actuales.

## Desplegar en Vercel

El proyecto usa un contenedor con FrankenPHP para servir Laravel; no debe desplegarse como un sitio Vite estático. El `Dockerfile`, `Caddyfile` y `vercel.json` del repositorio configuran el contenedor y construyen los recursos de Vite.

1. Importa el repositorio privado `JeisonAmellSanez/yunys-spa` en Vercel desde la rama `main` y usa la raíz `./`. Si el proyecto ya fue detectado como Vite, cambia el Framework Preset a **Container** en la configuración de Build and Deployment. Deja vacío el directorio de salida estático.
2. Crea un proyecto Supabase y, en **Connect**, copia las credenciales de la conexión del pooler de sesión. Configura en Vercel `APP_KEY`, `APP_URL`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=America/Bogota`, `DB_CONNECTION=pgsql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=postgres`, `DB_USERNAME`, `DB_PASSWORD` y `DB_SSLMODE=require`. No copies el `.env` local ni compartas la contraseña de Supabase.
3. La aplicación necesita el esquema Laravel en Supabase antes de usarse. Ejecuta las migraciones (`php artisan migrate --force`) apuntando a la base Supabase. Si necesitas conservar datos de MySQL/XAMPP, primero hay que migrarlos; no se transfieren automáticamente ni se debe importar `schema.sql` directamente.

El contenedor incluye `pdo_mysql` para XAMPP y `pdo_pgsql` para Supabase. Las sesiones y la caché usan tablas PostgreSQL porque el almacenamiento local del contenedor no es persistente ni compartido entre instancias. Configura `SESSION_DRIVER=database` y `CACHE_STORE=database`; las migraciones crean las tablas que requieren. Supabase es PostgreSQL, no MySQL: sus credenciales y el puerto vienen del panel **Connect**.

## Funcionalidades

- Acceso por roles de administrador y trabajador.
- Catálogo de servicios y asignación de especialidades.
- Reservas públicas en intervalos de 30 minutos, con horarios regulares y solicitudes especiales.
- Agenda y calendario filtrados por trabajador; el administrador puede consultar el conjunto.
- Registro de trabajos realizados, reportes por periodo e impresión.
- Revisión de solicitudes de cita y administración de usuarios/servicios.
- Registro de auditoría conservado al archivar actividades.

## Pruebas

Ejecuta la suite con SQLite en memoria; no utiliza ni modifica la base de datos configurada para XAMPP:

```powershell
C:\xampp\php\php.exe artisan test
```

La aplicación anterior y sus archivos SQL permanecen en `legacy/` como respaldo local y no se incluyen en el repositorio de publicación.
