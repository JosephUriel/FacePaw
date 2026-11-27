<?php
return [
    'db_host' => 'localhost',
    'db_name' => 'USUARIOCPANEL_petlocate',
    'db_user' => 'USUARIOCPANEL_dbuser',
    'db_pass' => 'CAMBIA_ESTA_CLAVE',

    // Vacío si el dominio apunta directamente a public_html.
    'base_url' => '',
    'google_credentials_file' => __DIR__ . '/petlocate-google-client.json',
    'google_redirect_uri' => 'https://TU-DOMINIO/google-callback.php',

    // Cambia USUARIOCPANEL por el usuario real de cPanel.
    'upload_dir' => '/home/USUARIOCPANEL/public_html/uploads/mascotas',
    'upload_url' => 'uploads/mascotas',

    // Dominio y ruta asignados a Python en cPanel, sin barra final.
    'ai_url' => 'https://tu-point.com/ia',
    'ai_api_key' => 'USA_LA_MISMA_CLAVE_CONFIGURADA_EN_PYTHON',

    'max_reports_per_day' => 5,
    'demo_mode' => false,
];
