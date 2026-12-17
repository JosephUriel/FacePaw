<?php $visible = !empty($perfil['publicada']); ?>
<section class="form-card clinic-profile">
    <h2><?= h(tr('Mi veterinaria en el mapa')) ?></h2>
    <p class="sub"><?= h(tr('El pin será público en la web y en Android. Marca la entrada de tu local.')) ?></p>
    <p class="sub"><?= h(tr('WhatsApp público de la veterinaria')) ?> <strong>+<?= h($clinic['whatsapp']) ?></strong></p>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
        <input type="hidden" name="accion" value="perfil">
        <div class="clinic-grid">
            <div class="clinic-fields">
                <div class="clinic-upload">
                    <img id="clinic-preview" src="<?= h(url($perfil['logo'] ?? 'assets/paw-placeholder.svg')) ?>" alt="">
                    <div class="field">
                        <label for="clinic-logo"><?= h(tr('Logo de la veterinaria')) ?></label>
                        <input type="file" id="clinic-logo" name="logo" accept="image/jpeg,image/png,image/webp">
                        <small>JPG, PNG, WebP · 2 MB máx.</small>
                    </div>
                </div>
                <?php if (!empty($perfil['logo'])): ?>
                    <label><input type="checkbox" name="quitar_logo" value="1"> <?= h(tr('Quitar logo')) ?></label>
                <?php endif; ?>
                <div class="field"><label for="clinic-district"><?= h(tr('Distrito')) ?></label>
                    <input type="text" id="clinic-district" name="distrito" maxlength="100" value="<?= h($perfil['distrito'] ?? '') ?>"></div>
                <div class="field"><label for="clinic-address"><?= h(tr('Dirección o referencia')) ?></label>
                    <input type="text" id="clinic-address" name="direccion" maxlength="180" value="<?= h($perfil['direccion'] ?? '') ?>"></div>
                <label><input type="checkbox" name="publicada" value="1" <?= $visible ? 'checked' : '' ?>> <?= h(tr('Mostrar mi veterinaria en el mapa')) ?></label>
            </div>
            <div>
                <input type="hidden" name="latitud" value="<?= h($perfil['latitud'] ?? '') ?>">
                <input type="hidden" name="longitud" value="<?= h($perfil['longitud'] ?? '') ?>">
                <div id="clinic-map" class="petlocate-map" aria-label="<?= h(tr('Ubicación de la veterinaria')) ?>"></div>
                <div class="adoption-actions">
                    <button id="clinic-gps" class="ui-button ui-button-outline" type="button"><?= h(tr('Usar mi ubicación')) ?></button>
                    <span role="status" id="clinic-status" data-denied="<?= h(tr('No se pudo ubicar el dispositivo. Marca el punto en el mapa.')) ?>"><?= h(tr('Toca el mapa o arrastra el pin.')) ?></span>
                </div>
            </div>
        </div>
        <div class="adoption-actions">
            <button type="submit" class="ui-button ui-button-primary"><?= h(tr('Guardar perfil')) ?></button>
            <?php if ($visible && !$perfilError): ?>
                <a class="ui-button ui-button-outline" href="<?= h(url('mapa.php?mostrar=veterinarias&clinica=' . (int)$perfil['id'])) ?>"><?= h(tr('Ver mi pin')) ?></a>
            <?php endif; ?>
        </div>
    </form>
</section>
<?php include __DIR__ . '/mapa-scripts.php'; ?>
<script src="<?= h(url('assets/pages/perfil-veterinaria.js?v=1')) ?>"></script>
