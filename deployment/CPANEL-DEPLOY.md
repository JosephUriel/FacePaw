# Publicar PetLocate en cPanel

## Antes de empezar

Confirma con el proveedor que el plan permite PHP 8.1+, PDO MySQL, GD, Fileinfo y cURL; además, una aplicación Python con Passenger, pip, suficiente espacio/RAM para PyTorch y acceso de salida a Hugging Face para descargar CLIP. La pantalla de Python confirma Passenger, pero no garantiza los recursos para el modelo.

No subas `.venv`, `__pycache__`, logs del servicio, fotos del directorio local `uploads/mascotas`, contraseñas ni claves privadas.

## 1. Crear la base de datos

1. En cPanel abre **Database Wizard / Asistente de bases de datos**.
2. Crea una base y un usuario, asigna todos los privilegios y guarda los nombres con el prefijo del usuario cPanel.
3. Desde phpMyAdmin selecciona la base creada e importa `deployment/schema-cpanel.sql`. No importes `seed-demo.sql` en producción; contiene cuentas y reportes ficticios.

## 2. Subir el sitio PHP

1. Extrae `petlocate-cpanel-web.zip` en el document root del dominio, normalmente `public_html`.
2. Crea `uploads/mascotas` si no existe y asegúrate de que PHP pueda escribir en esa carpeta.
3. Copia `config.cpanel.example.php` a `/home/USUARIOCPANEL/config.php` (un nivel por encima de `public_html`) y edita credenciales, URL de IA y ruta absoluta de `upload_dir`.
4. Si el dominio apunta a una subcarpeta, define `base_url` con esa ruta; si apunta directamente a `public_html`, déjalo vacío.

`app/bootstrap.php` busca automáticamente `/home/USUARIOCPANEL/config.php`. Nunca publiques ese archivo en el document root ni pongas sus claves en el chat.

## 3. Crear la aplicación Python

1. En **Setup Python App**, selecciona el dominio `tu-point.com` y escribe `ia` en el campo de ruta/URI de la aplicación. Así quedará disponible bajo `https://tu-point.com/ia` sin crear un subdominio. El dominio debe tener SSL activo. Elige una versión disponible que permita instalar las dependencias de `requirements.txt`. Crea la raíz privada `petlocate-ai` fuera de `public_html` si el panel lo permite.
2. Sube el contenido de `petlocate-cpanel-ai.zip` a esa raíz.
3. En la configuración indica el archivo de inicio `passenger_wsgi.py` y el punto de entrada `application`.
4. Instala las dependencias desde el entorno virtual que muestra cPanel: `pip install -r requirements.txt`.
5. Configura la variable de entorno `MASCOTAS_AI_KEY` con una clave larga y privada. Copia la misma clave al campo `ai_api_key` de `config.php`.
6. Reinicia la aplicación. Comprueba la ruta `/health` de la URL configurada en Python; debe devolver `"ok": true`.
7. Coloca la URL pública HTTPS de la aplicación en `ai_url` de `config.php` (con esta ruta: `https://tu-point.com/ia`). En cPanel no uses `localhost` ni `127.0.0.1`, porque apuntarían al propio servidor. Comprueba `https://tu-point.com/ia/health` y luego prueba el análisis de foto y la publicación de un reporte.

La entrada `passenger_wsgi.py` adapta FastAPI/ASGI al punto de entrada WSGI que espera Passenger. PyTorch/CLIP puede no instalarse o superar los límites de memoria/tiempo de un plan compartido. Si ocurre, mantén PHP en cPanel y aloja solo `ia-service` en un VPS/servicio Python; configura `ai_url` para ese servidor.

## Paquetes

- `petlocate-cpanel-web.zip`: páginas PHP y recursos públicos, sin fotos del equipo, base de datos ni servicio privado de IA.
- `petlocate-cpanel-ai.zip`: código de IA y entrada Passenger, sin entorno virtual ni modelo descargado.
- `schema-cpanel.sql`: esquema para importar en una base creada desde cPanel.
