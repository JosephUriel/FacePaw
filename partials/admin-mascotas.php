    <section class="admin-section" id="reportes" aria-label="Reportes y denuncias">
        <?php if (!$rows): ?><p>No hay reportes para esta selección.</p><?php else: ?>
        <div class="table-wrap" tabindex="0" role="region" aria-label="Reportes de mascotas">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Reporte</th>
                        <th>Usuario</th>
                        <th>Zona</th>
                        <th>Denuncias</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= (int) $r['id'] ?></td>
                            <td>
                                <a href="<?= h(url('detalle.php?id=' . (int) $r['id'] . '&vista=admin')) ?>">
                                    <?= h($r['nombre'] ?: 'Sin nombre') ?> (<?= h($r['tipo']) ?>)
                                </a>
                            </td>
                            <td><?= h($r['veterinaria'] ?: $r['correo']) ?></td>
                            <td><?= h($r['direccion_referencia']) ?></td>
                            <td><strong><?= (int) $r['denuncias'] ?></strong></td>
                            <td><?= h($r['estado']) ?></td>
                            <td>
                                <form method="post" class="admin-actions">
                                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <select name="estado" aria-label="Estado del reporte">
                                        <option <?= $r['estado'] === 'activo' ? 'selected' : '' ?>>activo</option>
                                        <option <?= $r['estado'] === 'oculto' ? 'selected' : '' ?>>oculto</option>
                                        <option <?= $r['estado'] === 'cerrado' ? 'selected' : '' ?>>cerrado</option>
                                        <option <?= $r['estado'] === 'recuperada' ? 'selected' : '' ?>>recuperada</option>
                                    </select>
                                    <button class="btn-small">Guardar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
        <?php if ($page > 1 || $hasNextPage): ?>
            <nav class="admin-actions admin-pagination" aria-label="Páginas de reportes">
                <?php if ($page > 1): ?><a href="<?= h($adminLink($page - 1)) ?>">Anterior</a><?php endif; ?>
                <span>Página <?= $page ?></span>
                <?php if ($hasNextPage): ?><a href="<?= h($adminLink($page + 1)) ?>">Siguiente</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
