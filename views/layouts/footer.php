</div>
<!-- /.content-wrapper -->

<!-- Main Footer -->
<footer class="main-footer">
    <!-- To the right -->
    <div class="float-right d-none d-sm-inline">
        <div class="text-muted">
            <small>
                <i class="fas fa-tag"></i> Versión <?= $APP_VERSION; ?>
            </small>
        </div>
    </div>
    <div class="footer-content">
        <img src="<?= $URL; ?>public/img/brand/simbolo.svg" alt="" width="14" height="14" class="mr-1" style="vertical-align: -2px;">
        <strong>Copyright &copy; <?= date('Y'); ?>
            <a href="#" class="text-decoration-none"><?= $APP_NAME; ?></a>
        </strong>
        - Sistema de Gestión
    </div>
</footer>
</div>
<!-- ./wrapper -->

<!-- REQUIRED SCRIPTS -->

<!-- Bootstrap 4 -->
<script src="<?= $URL; ?>public/js/lib/bootstrap/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="<?= $URL; ?>public/js/lib/adminlte/adminlte.min.js"></script>
<?php if ($cargar_select2 ?? !(isset($skip_select2) && $skip_select2 === true)): ?>
    <!-- Select2 -->
    <script src="<?= $URL; ?>public/js/plugins/select2/select2.min.js"></script>
<?php endif; ?>
<?php
// $skip_datatables: opt-out para vistas sin tabla (evita cargar ~2.8MB de
// DataTables + pdfmake/vfs_fonts/jszip que no usan). Por defecto se cargan,
// para no romper ninguna vista existente que no declare la variable.
$cargar_datatables = !(isset($skip_datatables) && $skip_datatables === true);
?>
<?php if ($cargar_datatables): ?>
    <!-- DataTables y sus extensiones -->
    <script src="<?= $URL; ?>public/js/plugins/datatables/jquery.dataTables.min.js"></script>
    <script src="<?= $URL; ?>public/js/plugins/datatables/dataTables.bootstrap4.min.js"></script>
    <script src="<?= $URL; ?>public/js/plugins/datatables/dataTables.responsive.min.js"></script>
    <script src="<?= $URL; ?>public/js/plugins/datatables/responsive.bootstrap4.min.js"></script>
    <script src="<?= $URL; ?>public/js/plugins/datatables/dataTables.buttons.min.js"></script>
    <script src="<?= $URL; ?>public/js/plugins/datatables/buttons.bootstrap4.min.js"></script>
    <!-- Utilidades para DataTables -->
    <script src="<?php echo $URL; ?>public/js/plugins/utils/jszip.min.js"></script>
    <script src="<?php echo $URL; ?>public/js/plugins/utils/pdfmake.min.js"></script>
    <script src="<?php echo $URL; ?>public/js/plugins/utils/vfs_fonts.js"></script>
    <script src="<?php echo $URL; ?>public/js/plugins/datatables/buttons.html5.min.js"></script>
    <script src="<?php echo $URL; ?>public/js/plugins/datatables/buttons.print.min.js"></script>
    <script src="<?php echo $URL; ?>public/js/plugins/datatables/buttons.colVis.min.js"></script>
    <?php $__core_datatable_utils = __DIR__ . '/../../public/js/core/datatable-utils.js'; ?>
    <script src="<?php echo $URL; ?>public/js/core/datatable-utils.js?v=<?= @filemtime($__core_datatable_utils) ?: ($APP_VERSION ?? '1'); ?>"></script>
<?php endif; ?>
<!-- Scripts principales de la aplicación -->
<?php $__core_common_utils = __DIR__ . '/../../public/js/core/common-utils.js'; ?>
<script src="<?php echo $URL; ?>public/js/core/common-utils.js?v=<?= @filemtime($__core_common_utils) ?: ($APP_VERSION ?? '1'); ?>"></script>
<?php $__core_estado_activo = __DIR__ . '/../../public/js/core/estado-activo.js'; ?>
<script src="<?php echo $URL; ?>public/js/core/estado-activo.js?v=<?= @filemtime($__core_estado_activo) ?: ($APP_VERSION ?? '1'); ?>"></script>
<!-- Scripts específicos por módulo -->
<?php if (isset($module_scripts) && is_array($module_scripts)): ?>
    <?php foreach ($module_scripts as $script): ?>
        <?php $__script_path = __DIR__ . '/../../public/js/modules/' . $script . '.js'; ?>
        <script src="<?= $URL; ?>public/js/modules/<?= $script; ?>.js?v=<?= @filemtime($__script_path) ?: ($APP_VERSION ?? '1'); ?>"></script>
    <?php endforeach; ?>
<?php endif; ?>

</body>

</html>