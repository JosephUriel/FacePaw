<fieldset class="campaign-venue" data-venue>
    <legend>Sede <span data-venue-number><?= is_int($indice) ? $indice + 1 : '' ?></span></legend>
    <div class="campaign-form-grid">
        <label>Distrito<input name="sedes[<?= $indice ?>][distrito]" maxlength="100" value="<?= h($sede['distrito']) ?>" required></label>
        <label>Sector o barrio<input name="sedes[<?= $indice ?>][sector]" maxlength="100" value="<?= h($sede['sector']) ?>" required></label>
        <label class="campaign-wide">Lugar o referencia<input name="sedes[<?= $indice ?>][lugar]" maxlength="180" value="<?= h($sede['lugar']) ?>" required></label>
        <label>Inicio<input type="datetime-local" name="sedes[<?= $indice ?>][inicio]" value="<?= h($sede['inicio']) ?>" required></label>
        <label>Fin<input type="datetime-local" name="sedes[<?= $indice ?>][fin]" value="<?= h($sede['fin']) ?>" required></label>
    </div>
    <input type="hidden" name="sedes[<?= $indice ?>][latitud]" value="<?= h($sede['latitud']) ?>" data-venue-lat>
    <input type="hidden" name="sedes[<?= $indice ?>][longitud]" value="<?= h($sede['longitud']) ?>" data-venue-lng>
    <div class="campaign-venue-actions">
        <button class="admin-button admin-button-outline" type="button" data-select-venue>Marcar en el mapa</button>
        <button class="admin-button admin-button-outline" type="button" data-remove-venue>Quitar sede</button>
        <span data-venue-coordinates aria-live="polite"></span>
    </div>
</fieldset>
