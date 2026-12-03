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

## Publicar en hosting cPanel

El proyecto requiere PHP 8.2 o superior, MySQL/MariaDB y Composer. En cPanel selecciona PHP 8.2+ y habilita `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `xml`, `ctype` y `curl`.

1. Crea una base MySQL y un usuario desde **Bases de datos MySQL** en cPanel; asígnale todos los permisos sobre esa base.
2. Mantén el código de Laravel fuera de `public_html` cuando sea posible y configura el directorio público del dominio a la carpeta `public` del proyecto. Si el hosting no permite cambiar el directorio público, consulta con soporte antes de subirlo: no expongas `app`, `vendor`, `storage`, `bootstrap` ni `.env` en una carpeta web pública.
3. Configura el `.env` del servidor con `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` con el dominio HTTPS, `APP_TIMEZONE=America/Bogota` y los datos MySQL del hosting. No subas el `.env` local ni publiques credenciales.
4. Desde Terminal/SSH, instala dependencias con `composer install --no-dev --optimize-autoloader`. Genera `APP_KEY` una sola vez con `php artisan key:generate`.
5. Sobre la base nueva, ejecuta `php artisan migrate --seed --force` para crear las tablas y cargar los servicios. Luego abre `/setup` para crear la primera cuenta administradora.
6. Asegúrate de que `storage` y `bootstrap/cache` tengan permisos de escritura para PHP, activa SSL y comprueba la página antes de compartir el dominio.

Si tu plan no ofrece Terminal/SSH o Composer, confirma con el hosting el procedimiento compatible para Laravel antes de subir los archivos. No importes `legacy/schema.sql` en la base nueva: Laravel crea el esquema con sus migraciones.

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
