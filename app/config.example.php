<?php
return [
    'db_host' => 'localhost',
    'db_name' => 'tupoint_mascotas',
    'db_user' => 'root',
    'db_pass' => '',

    // Ruta local: http://localhost/tupoint-mascotas/
    'base_url' => '/tupoint-mascotas',
    // URL completa y accesible para compartir reportes y escanear sus QR.
    'public_base_url' => '',
    'google_credentials_file' => dirname(__DIR__, 3) . '/petlocate-google-client.json',
    'google_redirect_uri' => 'http://localhost/tupoint-mascotas/google-callback.php',

    'upload_dir' => __DIR__ . '/../uploads/mascotas',
    'upload_url' => 'uploads/mascotas',

    // Servicio FastAPI local (iniciar con ia-service\iniciar-ia.bat)
    'ai_url' => 'http://127.0.0.1:8000',
    'ai_api_key' => '',

    'max_reports_per_day' => 5,
    'demo_mode' => true,
];
