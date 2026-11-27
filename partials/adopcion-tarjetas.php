<?php if ($adopcionesError): ?>
    <p class="alert error" role="status">Las adopciones no están disponibles por el momento.</p>
<?php elseif (!$adopciones): ?>
    <p class="adoption-empty">Por ahora no hay mascotas disponibles en adopción.</p>
<?php else: ?>
    <div class="adoption-grid">
        <?php foreach ($adopciones as $adopcion): ?>
            <?php
                $caracteristicas = [$adopcion['especie'], $adopcion['sexo']];
                if ($adopcion['edad'] !== '') {
                    $caracteristicas[] = $adopcion['edad'];
                }
                $mensaje = 'Hola, me interesa la adopción de ' . $adopcion['nombre'] . ' en PetLocate.';
                $contacto = 'https://wa.me/' . $adopcion['whatsapp'] . '?text=' . rawurlencode($mensaje);
            ?>
            <article class="adoption-card">
                <img src="<?= h(url($adopcion['foto'])) ?>" alt="Foto de <?= h($adopcion['nombre']) ?>" width="600" height="400" loading="lazy">
                <div class="adoption-card-body">
                    <p class="adoption-meta"><?= h(implode(' · ', $caracteristicas)) ?></p>
                    <h3><?= h($adopcion['nombre']) ?></h3>
                    <p class="adoption-description"><?= h($adopcion['descripcion']) ?></p>
                    <p class="adoption-clinic"><?= h($adopcion['veterinaria']) ?></p>
                    <a class="ui-button ui-button-outline" href="<?= h($contacto) ?>" aria-label="<?= h('Consultar por WhatsApp sobre ' . $adopcion['nombre']) ?>">Consultar por WhatsApp</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
