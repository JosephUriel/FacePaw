<link rel="stylesheet" href="<?= h(url('assets/footer.css?v=20261123-tupoint-verde')) ?>">
<footer class="site-footer" id="footer">
    <div class="site-footer-inner">
        <div class="site-footer-main">
            <div class="site-footer-intro">
                <a class="site-footer-identity" href="<?= h(url('index.php')) ?>">
                    <?php include __DIR__ . '/facepaw-logo.php'; ?>
                </a>
                <img class="site-footer-illustration" src="<?= h(url('assets/footer-petlocate.webp')) ?>" alt="" width="640" height="427" loading="lazy" decoding="async">
                <p><?= h(tr('Ayudamos a las mascotas a volver con sus familias, en colaboración con Tupoint.')) ?></p>
                <span class="site-footer-place"><?= h(tr('Cusco, Perú')) ?></span>
                <img class="site-footer-partner" src="<?= h(url('assets/tupoint-logo.png?v=2')) ?>" alt="Tupoint" width="521" height="478" loading="lazy" decoding="async">
            </div>

            <div class="site-footer-resources">
                <nav class="site-footer-nav" aria-label="<?= h(tr('Enlaces del pie de página')) ?>">
                    <div>
                        <h2><?= h(tr('Explora')) ?></h2>
                        <ul>
                            <li><a href="<?= h(url('mapa.php')) ?>"><?= h(tr('Mapa de reportes')) ?></a></li>
                            <li><a href="<?= h(url('buscar.php')) ?>"><?= h(tr('Buscar por foto')) ?></a></li>
                            <li><a href="<?= h(url('adopciones.php')) ?>"><?= h(tr('Mascotas en adopción')) ?></a></li>
                            <li><a href="<?= h(url('reportar.php?tipo=perdida')) ?>"><?= h(tr('Reportar pérdida')) ?></a></li>
                            <li><a href="<?= h(url('reportar.php?tipo=encontrada')) ?>"><?= h(tr('Reportar hallazgo')) ?></a></li>
                        </ul>
                    </div>
                    <div>
                        <h2><?= h(tr('Tu cuenta')) ?></h2>
                        <ul>
                            <li><a href="<?= h(url('mis-reportes.php')) ?>"><?= h(tr('Mis reportes')) ?></a></li>
                            <li><a href="<?= h(url('mi-cuenta.php')) ?>"><?= h(tr('Mi cuenta')) ?></a></li>
                            <li><a href="<?= h(url('privacidad.php')) ?>"><?= h(tr('Privacidad y seguridad')) ?></a></li>
                        </ul>
                        <div class="site-footer-store">
                            <img src="<?= h(url('assets/google-play.ico')) ?>" alt="" width="32" height="32" loading="lazy">
                            <span>
                                <strong>Google Play</strong>
                                <small><?= h(tr('Próximamente')) ?></small>
                            </span>
                        </div>
                    </div>
                </nav>
                <img class="site-footer-paw-trail" src="<?= h(url('assets/footer-paw-trail.webp')) ?>" alt="" width="1024" height="572" loading="lazy" decoding="async">
            </div>
        </div>

        <div class="site-footer-meta">
            <small class="site-footer-credits">© <?= date('Y') ?> FacePaw · <?= h(tr('Desarrollado por')) ?> <strong>Juan Raphael Girondas Quipo</strong> y <strong>Joseph Uriel Alvarez Pillco</strong></small>
            <a class="site-footer-top" href="#top"><?= h(tr('Volver arriba')) ?> <span aria-hidden="true">↑</span></a>
        </div>
    </div>
</footer>
