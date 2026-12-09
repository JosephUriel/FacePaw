<?php
$currentPage = defined('PAGINA_ACTUAL') ? PAGINA_ACTUAL : basename($_SERVER['SCRIPT_NAME'] ?? '');
$user = logged_user();

require __DIR__ . '/nav-icons.php';

$navLink = static function (string $path, string $label, string $icon, string $class, ?string $shortLabel = null, bool $translate = true) use ($currentPage, $navIcon): void {
    $destination = strtok($path, '?');
    if ($translate) $label = tr($label);
    if ($shortLabel !== null) $shortLabel = tr($shortLabel);
    $isCurrent = $currentPage === $destination;
    if ($destination === 'reportar.php') {
        $type = $_GET['tipo'] ?? 'perdida';
        $isCurrent = $isCurrent && $path === 'reportar.php?tipo=' . ($type === 'encontrada' ? 'encontrada' : 'perdida');
    }
    ?>
    <a class="<?= h($class) ?>" href="<?= h(url($path)) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?><?= $shortLabel !== null ? ' aria-label="' . h($label) . '"' : '' ?>>
        <?php $navIcon($icon); ?>
        <?php if ($shortLabel !== ''): ?>
            <span><?= h($shortLabel ?? $label) ?></span>
        <?php endif; ?>
    </a>
    <?php
};

$accountCurrent = in_array($currentPage, ['ingresar.php', 'registro.php', 'mis-reportes.php', 'mi-cuenta.php', 'alertas.php', 'panel-adopciones.php', 'veterinarias.php'], true);
?>
<script>
    try {
        if (localStorage.getItem('petl-menu-theme') === 'light') {
            document.documentElement.dataset.menuTheme = 'light';
        }
    } catch {}
</script>
<link rel="stylesheet" href="<?= h(url('assets/nav.css?v=20261207-idiomas')) ?>">
<link rel="stylesheet" href="<?= h(url('assets/facepaw.css?v=20261205-pin-ampliado')) ?>">
<link rel="stylesheet" href="<?= h(url('assets/mobile-ui.css?v=20261118-2')) ?>">
<?php if (!isset($petLocateMapScripts)): ?>
    <?php include __DIR__ . '/mapa-precarga.php'; ?>
<?php endif; ?>
<header class="topbar">
    <div class="nav wrap">
        <a class="nav-brand" href="<?= h(url('index.php')) ?>" aria-label="<?= h(tr('FacePaw, inicio')) ?>">
            <?php include __DIR__ . '/facepaw-logo.php'; ?>
        </a>

        <nav class="nav-desktop" aria-label="<?= h(tr('Navegación principal')) ?>">
            <?php $navLink('index.php', 'Inicio', 'home', 'nav-desktop-link'); ?>
            <?php $navLink('reportar.php?tipo=perdida', 'Reportar pérdida', 'lost', 'nav-desktop-link'); ?>
            <?php $navLink('reportar.php?tipo=encontrada', 'Reportar hallazgo', 'found', 'nav-desktop-link'); ?>
            <?php $navLink('buscar.php', 'Buscar por foto', 'search', 'nav-desktop-link'); ?>
            <?php $navLink('mapa.php', 'Mapa', 'map', 'nav-desktop-link'); ?>
            <?php $navLink('mis-reportes.php', 'Mis reportes', 'reports', 'nav-desktop-link'); ?>
        </nav>

        <div class="nav-account">
            <?php include __DIR__ . '/selector-idioma.php'; ?>
            <button type="button" class="nav-control nav-theme" aria-label="<?= h(tr('Modo noche del menú')) ?>" aria-pressed="true" hidden>
                <span class="nav-theme-night"><?php $navIcon('moon'); ?></span>
                <span class="nav-theme-day"><?php $navIcon('sun'); ?></span>
            </button>
            <?php if ($user): ?>
                <?php $navLink('mi-cuenta.php', $user['nombre'], 'account', 'nav-account-link nav-account-name', null, false); ?>
                <?php $navLink('salir.php', 'Salir', 'sign-out', 'nav-account-link nav-control', ''); ?>
            <?php else: ?>
                <?php $navLink('ingresar.php', 'Ingresar', 'account', 'nav-account-link'); ?>
            <?php endif; ?>
        </div>
    </div>
</header>

<nav class="nav-dock" aria-label="<?= h(tr('Navegación principal')) ?>">
    <div class="nav-dock-items">
        <?php $navLink('index.php', 'Inicio', 'home', 'nav-dock-item'); ?>
        <?php $navLink('mapa.php', 'Mapa', 'map', 'nav-dock-item'); ?>
        <details class="nav-dock-group" name="nav-dock">
            <summary class="nav-dock-item<?= $currentPage === 'reportar.php' ? ' is-current' : '' ?>">
                <?php $navIcon('report'); ?>
                <span><?= h(tr('Reportar')) ?></span>
            </summary>
            <div class="nav-dock-panel">
                <?php $navLink('reportar.php?tipo=perdida', 'Reportar pérdida', 'lost', 'nav-dock-link'); ?>
                <?php $navLink('reportar.php?tipo=encontrada', 'Reportar hallazgo', 'found', 'nav-dock-link'); ?>
            </div>
        </details>
        <?php $navLink('buscar.php', 'Buscar por foto', 'search', 'nav-dock-item', 'Buscar'); ?>
        <details class="nav-dock-group" name="nav-dock">
            <summary class="nav-dock-item<?= $accountCurrent ? ' is-current' : '' ?>">
                <?php $navIcon('account'); ?>
                <span><?= h(tr('Cuenta')) ?></span>
            </summary>
            <div class="nav-dock-panel">
                <?php if ($user): ?>
                    <div class="nav-dock-user">
                        <strong><?= h($user['nombre']) ?></strong>
                        <small><?= h($user['correo'] ?? '') ?></small>
                    </div>
                    <?php $navLink('mi-cuenta.php', 'Mi cuenta', 'account', 'nav-dock-link'); ?>
                    <?php $navLink('alertas.php', 'Alertas por ubicación', 'map', 'nav-dock-link'); ?>
                    <?php $navLink('mis-reportes.php', 'Mis reportes', 'reports', 'nav-dock-link'); ?>
                    <?php $navLink('salir.php', 'Cerrar sesión', 'sign-out', 'nav-dock-link'); ?>
                <?php else: ?>
                    <?php $navLink('ingresar.php', 'Iniciar sesión', 'sign-in', 'nav-dock-link'); ?>
                    <?php $navLink('registro.php', 'Crear cuenta', 'account', 'nav-dock-link'); ?>
                <?php endif; ?>
            </div>
        </details>
    </div>
</nav>
<script src="<?= h(url('assets/app.js?v=20261125-petl')) ?>" defer></script>
<script src="<?= h(url('assets/mobile-ui.js?v=20261118-2')) ?>" defer></script>

