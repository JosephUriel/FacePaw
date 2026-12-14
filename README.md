# FacePaw · En colaboración con Tupoint

Aplicación PHP/MySQL para registrar mascotas perdidas o encontradas, buscar coincidencias por foto y revisar reportes en un mapa Leaflet. El análisis visual opcional usa FastAPI + CLIP con Python. FacePaw cuenta con la colaboración de Tupoint.

## Estructura

```text
tupoint-mascotas/
├── api/                  # endpoints JSON
├── app/                  # bootstrap y configuración de ejemplo
├── assets/               # CSS, JavaScript e imágenes estáticas
├── database/             # esquema y datos de demostración
├── ia-service/           # API FastAPI + CLIP e iniciadores de Windows
├── partials/             # navegación y pie compartidos
├── uploads/mascotas/     # imágenes subidas
├── *.php                 # páginas de la aplicación
└── README.md
```

Las páginas y recursos que antes estaban dentro de `public/` ahora están en la raíz del proyecto. En XAMPP abre `http://localhost/tupoint-mascotas/`. En producción, sube las páginas, `api/`, `assets/`, `partials/` y `uploads/` al document root del sitio; guarda `app/`, `database/` e `ia-service/` fuera del document root.

## Publicar en facepaw.dev

Desde la rama `main`, revisa los cambios y añade solo los archivos que quieras publicar. Por ejemplo, para actualizar la portada usa estos comandos en la carpeta del proyecto.

```bash
git status --short
git add -- index.php
git diff --cached
git commit -m "Actualiza la portada"
git push origin main
```

El [flujo FacePaw](https://github.com/JosephUriel/FacePaw/actions/workflows/facepaw.yml) valida PHP, Python y las dependencias de Google. El VPS consulta `main` cada minuto y publica únicamente el último commit con una ejecución de push correcta. Las solicitudes de cambios se validan sin publicarse. El estado verde de Actions confirma las pruebas de GitHub. Para comprobar la publicación, consulta el enlace de versión y los registros en el VPS.

```bash
readlink -f /var/www/facepaw/current
systemctl list-timers facepaw-deploy.timer
journalctl -u facepaw-deploy.service -n 20 --no-pager
```

La web y la API usan versiones separadas de la configuración privada, las fotos y la base de datos. Los cambios en `ia-service/` actualizan el servicio Python con los modelos instalados. Los cambios de esquema SQL, modelos, infraestructura y APK requieren su propio despliegue. Los scripts de `deployment/vps/` documentan la instalación del servidor y no se reinstalan automáticamente desde Git.

Si falla la verificación posterior al cambio, el servidor restaura la versión anterior del código. Corrige el problema y envía un commit nuevo. Para revertir un cambio de aplicación publicado usa `git revert <commit>` y después `git push origin main`.

## Instalación PHP

1. Crea la base de datos en phpMyAdmin y ejecuta `database/schema.sql`. Para datos ficticios, ejecuta también `database/seed-demo.sql`.
2. Copia `app/config.example.php` a `config.php` en la raíz local y completa las credenciales MySQL. En cPanel, coloca la configuración fuera del document root y define `TUPOINT_MASCOTAS_CONFIG` con su ruta completa.
3. Asegúrate de que `uploads/mascotas` permita escritura por PHP. Los archivos aceptados se validan por tipo y tamaño.
4. Para XAMPP, la URL inicial es `http://localhost/tupoint-mascotas/`. Ajusta `base_url` si la aplicación usa otra ruta.

## Vista previa en Vercel

Importa el repositorio con el preset `Other` y la raíz del repositorio como `Root Directory`. Usa los comandos del archivo `vercel.json`. La vista previa incluye los logos, las portadas y los demás recursos gráficos de `assets/`. `.vercelignore` excluye `ia-service/` y las fotos subidas a `uploads/`.

La portada puede mostrarse sin una base de datos. Para conectar una base externa, configura `FACEPAW_DB_HOST`, `FACEPAW_DB_NAME`, `FACEPAW_DB_USER` y `FACEPAW_DB_PASSWORD` en Vercel. Puedes fijar la URL pública con `FACEPAW_PUBLIC_URL`. Antes de usar esta vista previa en producción quedan por configurar las sesiones persistentes, el almacenamiento de fotos y, si se habilita, el acceso con Google.

Para migrar un respaldo de FacePaw de phpMyAdmin a Supabase, ejecuta `python deployment/convertir-respaldo-supabase.py respaldo.sql facepaw-supabase.sql`. Importa el resultado con `psql -X -v ON_ERROR_STOP=1 -f facepaw-supabase.sql` conectado con el **Session pooler** del proyecto. El archivo crea un esquema privado `facepaw` en una sola transacción. El respaldo y el resultado contienen datos de usuarios y deben guardarse fuera de Git.

En Vercel configura `FACEPAW_DB_DRIVER=pgsql`, `FACEPAW_DB_PORT=5432` y los parámetros de conexión que muestra el Session pooler. La aplicación se conecta por TLS al esquema `facepaw`. El respaldo SQL recupera las referencias de las fotos. Los archivos de imagen se migran por separado.

Cuando FastAPI esté desplegado por separado, configura `FACEPAW_AI_URL` y `FACEPAW_AI_API_KEY` en Vercel. Consulta la sección de análisis Python para configurar el servicio.

## Adopciones

1. Para una base existente, ejecuta `database/migrate-adopciones.sql` en la base de FacePaw. Las instalaciones nuevas ya incluyen esas tablas.
2. En **Mi cuenta → Panel administrador → Clínicas**, crea el acceso con correo y contraseña inicial. También puedes vincular una cuenta activa de usuario dejando la contraseña vacía. Configura el nombre público y el WhatsApp con código de país, por ejemplo `51` para Perú.
3. La veterinaria usa **Acceso para veterinarias** en el inicio de sesión para entrar al panel con su correo y contraseña. Puede cambiar la contraseña desde **Mi cuenta**. Las mascotas disponibles aparecen en portada y en el catálogo.
4. El **Panel administrador** abre en **Estadísticas**. Desde **Mascotas** y **Adopciones** puedes moderar publicaciones y filtrarlas por clínica.

## Campañas veterinarias

En bases existentes, importa `database/migrate-campanas.sql`. Los esquemas de instalación nueva ya incluyen las tablas.

En **Panel administrador → Campañas**, registra la entidad organizadora, los servicios y el afiche opcional. Agrega cada sede con su distrito, sector, horario y punto en el mapa. Elige **Publicada en el mapa** cuando los datos estén confirmados. El filtro **Campañas** muestra las sedes publicadas hasta la hora local de cierre.

## Activar el acceso con Google

1. En Google Auth Platform, crea un cliente OAuth de tipo aplicación web y registra el retorno `http://localhost/tupoint-mascotas/google-callback.php` para XAMPP.
2. Descarga el JSON del cliente OAuth. Con la configuración local de ejemplo, guarda el archivo como `C:/xampp/petlocate-google-client.json`, fuera de `htdocs`. En otras instalaciones, define `google_credentials_file` con la ruta privada y `google_redirect_uri` con la URL exacta del retorno. En un dominio público usa HTTPS.
3. En una base existente, selecciona la base de FacePaw y ejecuta `database/migrate-google-login.sql` una vez. Las instalaciones nuevas ya incluyen estos campos en sus esquemas.
4. Abre `ingresar.php` y prueba **Continuar con Google**. Quienes ya tengan una cuenta con el mismo correo deben entrar con su contraseña y usar **Vincular Google** en **Mi cuenta**.

Desde otro dispositivo en la misma red, abre FacePaw con la IP de la PC de XAMPP y mantén `base_url` como ruta (`/tupoint-mascotas`). Para una prueba por Wi‑Fi, usa una cuenta de FacePaw con correo y contraseña. Google requiere que la dirección desde la que se abre FacePaw coincida con la del retorno registrado. Para usar Google desde varios dispositivos, configura un dominio HTTPS accesible desde ellos y registra su URL de retorno.

En Vercel, define `FACEPAW_GOOGLE_CLIENT_ID`, `FACEPAW_GOOGLE_CLIENT_SECRET` y `FACEPAW_GOOGLE_REDIRECT_URI`. El último valor debe coincidir con el retorno autorizado en Google y el dominio público. Antes de activar `FACEPAW_SESSION_DRIVER=pgsql`, aplica `database/migrate-sesiones-postgres.sql` en Supabase. El rol del Session pooler que usa Vercel necesita permisos de lectura y escritura y una política RLS para `facepaw.sesiones_web`. El retorno de Google y el resto de la web comparten esa sesión.

## Recuperación de contraseña

Aplica `database/migrate-recuperacion.sql` en MySQL o `database/migrate-recuperacion-postgres.sql` en Supabase. En Supabase concede al rol de la web permisos SELECT, INSERT, UPDATE y DELETE sobre `facepaw.recuperaciones` y `facepaw.recuperacion_cuotas`. Ambas tablas viven en el esquema privado de FacePaw.

Para probar en XAMPP para Windows, configura `recovery_local_key` con un valor aleatorio privado, `recovery_from` con un remitente de prueba y `recovery_base_url` con `http://localhost/tupoint-mascotas` en `config.php`. Inicia Mailpit en `127.0.0.1:1025` para SMTP y `127.0.0.1:8025` para la bandeja. Abre FacePaw desde esa misma PC y consulta los mensajes en la bandeja de Mailpit.

Verifica el dominio remitente en Resend y desactiva el seguimiento de clics para los correos de recuperación. En Vercel configura `FACEPAW_RESEND_API_KEY` como secreto, `FACEPAW_RECOVERY_FROM` como dirección remitente verificada y `FACEPAW_PUBLIC_URL` con la URL HTTPS completa de FacePaw. En instalaciones PHP se pueden usar las claves `resend_api_key`, `recovery_from` y `public_base_url` en el archivo privado de configuración. Los enlaces caducan en 15 minutos y se invalidan tras usarlos.

Para enviar desde Gmail, configura `FACEPAW_RECOVERY_FROM` con el Gmail remitente y guarda su contraseña de aplicación de Google en el secreto `FACEPAW_GMAIL_APP_PASSWORD`. Google pide que ese buzón tenga activa la verificación en dos pasos. Vercel usa Gmail cuando no hay una clave de Resend configurada.

## Activar análisis Python

En Windows, instala Python 3.10–3.12 y ejecuta `ia-service/instalar-ia.bat` una vez. El instalador crea un entorno virtual dentro de `ia-service/.venv` y descarga PyTorch, Transformers y CLIP. Luego inicia `ia-service/iniciar-ia.bat` y déjalo abierto mientras uses la aplicación. La primera carga descarga el modelo CLIP y puede tardar; requiere conexión a internet y varios GB libres.

La configuración de ejemplo conecta PHP a `http://127.0.0.1:8000`. Para XAMPP, mantén el servicio en loopback. Si la web y el servicio están en servidores distintos, conéctalos por HTTPS con una clave en `ai_url` y `ai_api_key`.

Para desplegar el servicio de IA por separado, usa `ia-service/` como raíz de un servicio Docker y `/health` como ruta de comprobación. El `Dockerfile` usa PyTorch para CPU y descarga los modelos CLIP y de identidad durante la compilación. Guardar `MASCOTAS_AI_KEY` como secreto es obligatorio para iniciar el contenedor. El servicio escucha en `PORT` o en `7860` si el proveedor no define ese valor.

En el proyecto web de Vercel, configura `FACEPAW_AI_URL` con la URL HTTPS del servicio y `FACEPAW_AI_API_KEY` con la misma clave. Verifica `/health` y prueba una búsqueda por foto después de volver a desplegar la web. Las fotos anteriores que solo tienen una ruta registrada en la base requieren su archivo original para reindexarlas.

Al elegir las fotos de un reporte, se analiza la primera para sugerir especie, color, patrón, tipo de pelo y orejas. La búsqueda comienza al elegir la foto y filtra por la especie si la detecta con suficiente confianza. Cuando la especie queda sin confirmar, exige un parecido visual mayor. Las tarjetas muestran el porcentaje de parecido y reservan el 100 % para archivos idénticos, que se reconocen aunque el reporte no tenga un embedding. Las coincidencias requieren confirmación humana.

El reconocimiento especializado de perros y gatos usa RF-DETR Nano para recortar la mascota y `pet-recognition-small` para compararla. Instala las dependencias de `ia-service/requirements.txt`, ejecuta `python ia-service/instalar-identidad.py` con ese mismo entorno de Python y reinicia la IA. En una base existente, importa `database/migrate-identidad-fotos.sql`.

Con la IA activa, ejecuta `php app/reindexar-fotos.php` para calcular los vectores pendientes de los reportes activos. En XAMPP puedes usar `C:\xampp\php\php.exe`. Las fotos que todavía no tengan un vector especializado se comparan con su vector CLIP.

## Evaluar la búsqueda por foto

Con la IA activa y la extensión PDO SQLite de PHP, ejecuta `php app/evaluar-busqueda.php conjunto.json`. Añade `--clip` para probar con CLIP solo. Usa IDs anónimos por mascota y rutas relativas al archivo JSON. El evaluador compara las consultas con la galería en memoria y devuelve los aciertos entre los primeros resultados, las búsquedas sin coincidencia que devolvieron resultados y el tiempo por consulta.

```json
{
  "galeria": [{"id": "perro-01", "especie": "Perro", "fotos": ["galeria/perro-01-frente.jpg"]}],
  "consultas": [
    {"foto": "consultas/perro-01-recorte.jpg", "tipo": "misma_imagen", "esperada": "perro-01"},
    {"foto": "consultas/perro-01-perfil.jpg", "tipo": "otra_foto", "esperada": "perro-01"},
    {"foto": "consultas/perro-02-frente.jpg", "tipo": "sin_coincidencia"}
  ]
}
```

Clasifica cada recorte o copia de una foto como `misma_imagen`. Reserva `otra_foto` para una toma diferente de la misma mascota. Conserva el conjunto y sus imágenes fuera del repositorio.

## Seguridad y límites


- No publiques `config.php`, `database/`, `ia-service/` ni el entorno `.venv`.
- Para cPanel compartido, sube solo los directorios necesarios al document root y mantén el código de configuración fuera de él.
- CLIP necesita recursos de memoria y una descarga inicial grande. Si no puede iniciarse, el formulario permite completar los atributos manualmente.
- Las fotos y la ubicación son información sensible. Publica una referencia cercana y revisa la política de privacidad antes de usar el sistema en producción.
