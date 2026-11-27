# PetLocate · En colaboración con Tupoint

Aplicación PHP/MySQL para registrar mascotas perdidas o encontradas, buscar coincidencias por foto y revisar reportes en un mapa Leaflet. El análisis visual opcional usa FastAPI + CLIP con Python. PetLocate es el nombre de la plataforma; Tupoint participa como colaborador.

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

## Instalación PHP

1. Crea la base de datos en phpMyAdmin y ejecuta `database/schema.sql`. Para datos ficticios, ejecuta también `database/seed-demo.sql`.
2. Copia `app/config.example.php` a `config.php` en la raíz local y completa las credenciales MySQL. En cPanel, coloca la configuración fuera del document root y define `TUPOINT_MASCOTAS_CONFIG` con su ruta completa.
3. Asegúrate de que `uploads/mascotas` permita escritura por PHP. Los archivos aceptados se validan por tipo y tamaño.
4. Para XAMPP, la URL inicial es `http://localhost/tupoint-mascotas/`. Ajusta `base_url` si la aplicación usa otra ruta.

## Adopciones

1. Para una base existente, ejecuta `database/migrate-adopciones.sql` en la base de PetLocate. Las instalaciones nuevas ya incluyen esas tablas.
2. En **Mi cuenta → Panel administrador → Clínicas**, crea el acceso con correo y contraseña inicial. También puedes vincular una cuenta activa de usuario dejando la contraseña vacía. Configura el nombre público y el WhatsApp con código de país, por ejemplo `51` para Perú.
3. La veterinaria usa **Acceso para veterinarias** en el inicio de sesión para entrar al panel con su correo y contraseña. Puede cambiar la contraseña desde **Mi cuenta**. Las mascotas disponibles aparecen en portada y en el catálogo.
4. El **Panel administrador** abre en **Estadísticas**. Desde **Mascotas** y **Adopciones** puedes moderar publicaciones y filtrarlas por clínica.

## Activar el acceso con Google

1. En Google Auth Platform, crea un cliente OAuth de tipo aplicación web y registra el retorno `http://localhost/tupoint-mascotas/google-callback.php` para XAMPP.
2. Descarga el JSON del cliente OAuth. Con la configuración local de ejemplo, guarda el archivo como `C:/xampp/petlocate-google-client.json`, fuera de `htdocs`. En otras instalaciones, define `google_credentials_file` con la ruta privada y `google_redirect_uri` con la URL exacta del retorno. En un dominio público usa HTTPS.
3. En una base existente, selecciona la base de PetLocate y ejecuta `database/migrate-google-login.sql` una vez. Las instalaciones nuevas ya incluyen estos campos en sus esquemas.
4. Abre `ingresar.php` y prueba **Continuar con Google**. Quienes ya tengan una cuenta con el mismo correo deben entrar con su contraseña y usar **Vincular Google** en **Mi cuenta**.

## Activar análisis Python

En Windows, instala Python 3.10–3.12 y ejecuta `ia-service/instalar-ia.bat` una vez. El instalador crea un entorno virtual dentro de `ia-service/.venv` y descarga PyTorch, Transformers y CLIP. Luego inicia `ia-service/iniciar-ia.bat` y déjalo abierto mientras uses la aplicación. La primera carga descarga el modelo CLIP y puede tardar; requiere conexión a internet y varios GB libres.

La configuración de ejemplo conecta PHP a `http://127.0.0.1:8000`. El servicio solo escucha en loopback; no lo expongas directamente a internet. En un servidor remoto instala el servicio en un host privado y configura `ai_url` y `ai_api_key` en el archivo de configuración.

El botón de análisis sugiere especie, color, patrón, tipo de pelo y orejas. CLIP es una aproximación visual, no una identificación garantizada. La búsqueda compara embeddings de 512 dimensiones cuando están disponibles; los reportes viejos o sin embedding pueden usar una similitud local aproximada si GD está activa.

## Seguridad y límites

- No publiques `config.php`, `database/`, `ia-service/` ni el entorno `.venv`.
- Para cPanel compartido, sube solo los directorios necesarios al document root y mantén el código de configuración fuera de él.
- CLIP necesita recursos de memoria y una descarga inicial grande. Si no puede iniciarse, el formulario permite completar los atributos manualmente.
- Las fotos y la ubicación son información sensible. Publica una referencia cercana y revisa la política de privacidad antes de usar el sistema en producción.
