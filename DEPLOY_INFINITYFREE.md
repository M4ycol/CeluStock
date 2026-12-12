# Publicar CeluStock en InfinityFree

CeluStock usa PHP y MySQL. El flujo de abajo instala una copia nueva con datos de demostración. Si ya tienes inventario real en tu MySQL local, usa la sección **Si ya tienes datos reales**.

## 1. Crear la cuenta y la base

1. Crea un sitio en InfinityFree y anota el dominio asignado.
2. En el panel del hosting, abre **MySQL Databases** y crea una base de datos.
3. Anota el hostname SQL, el nombre completo de la base, el usuario y la contraseña. InfinityFree muestra el hostname SQL en ese panel; no uses `localhost`.

## 2. Configurar la conexión

En `config.php`, edita las cuatro constantes para poner tus datos. Conserva las comillas simples alrededor de cada valor y cambia la creación automática de base a `false`:

```php
define('DB_HOST', 'sqlXXX.infinityfree.com');
define('DB_NAME', 'if0_XXXXXXXX_celustock');
define('DB_USER', 'if0_XXXXXXXX');
define('DB_PASS', 'CONTRASEÑA_DEL_PANEL');
define('DB_CREATE_DATABASE', false);
```

Usa exactamente los valores que te da tu panel. No compartas ni publiques `DB_PASS`.

## 3. Subir los archivos

Con FileZilla o el administrador de archivos, sube el contenido de esta carpeta dentro de `htdocs` (incluye `assets`, `database` e `includes`). No subas la carpeta contenedora `CeluStock` como subcarpeta, salvo que quieras que el sitio quede en una ruta como `/CeluStock/`.

## 4. Instalar

1. Abre `https://TU-DOMINIO/setup.php` en el navegador.
2. Si termina sin error, inicia sesión con `admin` / `admin123`.
3. Cambia esa contraseña y cualquier contraseña de demostración desde **Usuarios**.
4. Borra `setup.php` del servidor después de instalar.

El instalador crea las tablas y carga productos, accesorios y usuarios de demostración. Puedes sustituir o borrar esos datos desde la aplicación.

## Si ya tienes datos reales

1. Exporta la base local `celustock` con phpMyAdmin antes de tocarla.
2. Selecciona la base nueva de InfinityFree y usa **Import** en phpMyAdmin.
3. Si el archivo exportado incluye `CREATE DATABASE` o `USE celustock`, quita esas líneas para que la importación use la base seleccionada.
4. Sube los archivos, configura `config.php` y **no abras `setup.php`**; este caso no necesita datos de demostración.

## Después de publicar

- Usa el dominio con `https://`. Los subdominios gratuitos de InfinityFree tienen HTTPS automático; algunas variantes con `www` no están cubiertas.
- Prueba iniciar sesión, abrir catálogo, registrar una venta y cargar una imagen. Si la carga falla, comprueba que `assets/img/phones` exista y tenga permisos de escritura para PHP; no uses permisos `777`.
- CeluStock puede consultar Gemini desde PHP con cURL. Las conexiones salientes gratuitas tienen restricciones; verifica esas funciones en el sitio publicado. Las llamadas automáticas de terceros hacia páginas/API del sitio pueden quedar bloqueadas por la verificación anti-bots de InfinityFree.
- Guarda tus propias copias de seguridad de la base y los archivos; InfinityFree no las conserva por ti.
