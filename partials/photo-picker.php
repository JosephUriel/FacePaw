<?php
$photoInputId = $photoPicker['id'];
$photoLimit = $photoPicker['limit'] ?? 1;
$photoAllowsGif = $photoPicker['gif'] ?? true;
$photoFormats = $photoAllowsGif ? 'JPG, PNG, WEBP o GIF' : 'JPG, PNG o WEBP';
?>
<div class="photo-field" data-photo-picker data-photo-limit="<?= (int) $photoLimit ?>"
    data-limit-message="<?= h(tr('Puedes elegir hasta {n} fotos.')) ?>"
    data-invalid-message="<?= h(tr('Revisa el formato. Cada imagen debe pesar como máximo 8 MB.')) ?>"
    data-count-message="<?= h(tr('{n} fotos seleccionadas')) ?>"
    data-first-preview="<?= h(tr('Vista previa de la primera foto')) ?>"
    data-selected-preview="<?= h(tr('Vista previa de la imagen seleccionada')) ?>">
    <label class="photo-field-picker" for="<?= h($photoInputId) ?>">
        <span class="photo-field-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 7h4l2-3h4l2 3h4a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13" r="3.5"/></svg></span>
        <img class="photo-field-preview" alt="" width="48" height="48" hidden>
        <span class="photo-field-copy">
            <strong id="<?= h($photoInputId) ?>-label" data-change-label="<?= h(tr($photoPicker['changeLabel'] ?? 'Cambiar foto')) ?>"><?= h(tr($photoPicker['label'] ?? 'Elegir foto')) ?></strong>
            <small id="<?= h($photoInputId) ?>-format"><?= h(tr($photoFormats)) ?> · <?= h($photoLimit > 1 ? sprintf(tr('hasta %d fotos de 8 MB'), $photoLimit) : tr('máximo 8 MB')) ?></small>
            <small class="photo-field-filename" hidden></small>
        </span>
        <span class="photo-field-arrow" aria-hidden="true">↗</span>
        <input class="visually-hidden-file" type="file" name="<?= h($photoPicker['name']) ?>" id="<?= h($photoInputId) ?>"
            accept="image/jpeg,image/png,image/webp<?= $photoAllowsGif ? ',image/gif' : '' ?>"
            aria-labelledby="<?= h($photoInputId) ?>-label" aria-describedby="<?= h($photoInputId) ?>-format <?= h($photoInputId) ?>-status"
            <?= $photoLimit > 1 ? 'multiple' : '' ?> <?= ($photoPicker['required'] ?? true) ? 'required' : '' ?>>
    </label>
    <p class="photo-field-status" id="<?= h($photoInputId) ?>-status" role="status"></p>
</div>
