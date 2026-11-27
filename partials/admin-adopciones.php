    <section class="admin-section" id="adopciones" aria-label="Publicaciones de adopción">

        <?php if (!$adoptionRows): ?>
            <p>No hay publicaciones de adopción para esta selección.</p>
        <?php else: ?>
            <div class="table-wrap" tabindex="0" role="region" aria-label="Publicaciones de adopción">
                <table class="table">
                    <thead><tr><th>Mascota</th><th>Veterinaria</th><th>Publicación</th><th>Estado</th></tr></thead>
                    <tbody>
                        <?php foreach ($adoptionRows as $record): ?>
                            <tr>
                                <td>
                                    <img class="admin-pet-photo" src="<?= h(url($record['foto'])) ?>" alt="Foto de <?= h($record['nombre']) ?>" width="72" height="54" loading="lazy">
                                    <strong><?= h($record['nombre']) ?></strong>
                                    <small class="admin-pet-meta"><?= h(implode(' · ', array_filter([$record['especie'], $record['sexo'], $record['edad']], static fn ($value) => $value !== ''))) ?></small>
                                </td>
                                <td><a href="<?= h(url('veterinarias.php?id=' . (int) $record['usuario_id'] . '#acceso')) ?>"><?= h($record['veterinaria']) ?></a></td>
                                <td>
                                    <small><?= h($record['creado_en']) ?></small>
                                    <details class="admin-description"><summary>Ver descripción</summary><p><?= h($record['descripcion']) ?></p></details>
                                </td>
                                <td>
                                    <form method="post" class="admin-actions">
                                        <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                        <input type="hidden" name="tipo" value="adopcion">
                                        <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                        <select name="estado" aria-label="<?= h('Estado de adopción de ' . $record['nombre']) ?>">
                                            <?php foreach ($adoptionStates as $value => $label): ?>
                                                <option value="<?= h($value) ?>"<?= $record['estado'] === $value ? ' selected' : '' ?>><?= h($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button class="btn-small" type="submit">Guardar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php if ($page > 1 || $hasNextPage): ?>
            <nav class="admin-actions admin-pagination" aria-label="Páginas de adopciones">
                <?php if ($page > 1): ?><a href="<?= h($adminLink($page - 1)) ?>">Anterior</a><?php endif; ?>
                <span>Página <?= $page ?></span>
                <?php if ($hasNextPage): ?><a href="<?= h($adminLink($page + 1)) ?>">Siguiente</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
