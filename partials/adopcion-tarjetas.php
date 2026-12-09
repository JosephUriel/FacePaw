<?php if ($adopcionesError): ?>
    <p class="alert error" role="status"><?= h(tr('Las adopciones no están disponibles por el momento.')) ?></p>
<?php elseif (!$adopciones): ?>
    <p class="adoption-empty"><?= h(tr('Por ahora no hay mascotas disponibles en adopción.')) ?></p>
<?php else: ?>
    <div class="adoption-grid<?= empty($adoptionCarouselId) ? '' : ' home-carousel' ?>"
        <?php if (!empty($adoptionCarouselId)): ?>
            id="<?= h($adoptionCarouselId) ?>" data-carousel tabindex="0" role="region" aria-label="<?= h(tr('Mascotas disponibles en adopción')) ?>"
        <?php endif; ?>
    >
        <?php foreach ($adopciones as $adopcion): ?>
            <?php
                $caracteristicas = [tr($adopcion['especie']), tr($adopcion['sexo'])];
                if ($adopcion['edad'] !== '') {
                    $caracteristicas[] = $adopcion['edad'];
                }
                $mensaje = 'Hola, me interesa la adopción de ' . $adopcion['nombre'] . ' en FacePaw.';
                $contacto = 'https://wa.me/' . $adopcion['whatsapp'] . '?text=' . rawurlencode($mensaje);
            ?>
            <article class="adoption-card">
                <img src="<?= h(url($adopcion['foto'])) ?>" alt="<?= h(tr('Foto de')) ?> <?= h($adopcion['nombre']) ?>" width="600" height="400" loading="lazy">
                <div class="adoption-card-body">
                    <p class="adoption-meta"><?= h(implode(' · ', $caracteristicas)) ?></p>
                    <h3><?= h($adopcion['nombre']) ?></h3>
                    <p class="adoption-description"><?= h($adopcion['descripcion']) ?></p>
                    <p class="adoption-clinic"><?= h($adopcion['veterinaria']) ?></p>
                    <a class="ui-button ui-button-outline" href="<?= h($contacto) ?>" aria-label="<?= h(tr('Consultar por WhatsApp sobre') . ' ' . $adopcion['nombre']) ?>"><?= h(tr('Consultar por WhatsApp')) ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if (!empty($adoptionCarouselId)): ?>
        <?php $carouselId = $adoptionCarouselId; include __DIR__ . '/carousel-controls.php'; ?>
    <?php endif; ?>
<?php endif; ?>
