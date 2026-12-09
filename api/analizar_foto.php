<?php
require_once __DIR__ . '/_base.php';
usuario_actual($pdo);
header('Cache-Control: no-store');
require __DIR__ . '/../analizar.php';
