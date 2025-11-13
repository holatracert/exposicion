<?php
/**
 * Footer del panel de administración
 */

if (!defined('ADMIN_AREA')) {
    die('Acceso denegado');
}
?>
    </div>
    <!-- /.content-wrapper -->
    
    <footer class="main-footer">
        <div class="float-left">
            <img src="<?= APP_URL ?>/assets/images/logo.svg" alt="Tracert System" style="height: 20px; vertical-align: middle; margin-right: 10px;">
            <strong>Copyright &copy; <?= date('Y') ?> <a href="<?= APP_URL ?>">Tracert System EAS</a>.</strong>
            Todos los derechos reservados.
        </div>
        <div class="float-right d-none d-sm-inline-block">
            <b>Versión</b> <?= APP_VERSION ?>
        </div>
    </footer>

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<!-- Bootstrap 4 -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- AdminLTE App -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<!-- Select2 -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
    // Configuración global
    const APP_URL = '<?= APP_URL ?>';
    const SYNC_INTERVAL = <?= SYNC_INTERVAL_SECONDS * 1000 ?>;
    
    // Inicializar Select2
    $(document).ready(function() {
        $('.select2').select2({
            theme: 'bootstrap4',
            width: '100%'
        });
    });
    
    // Cargar notificaciones
    function cargarNotificaciones() {
        $.get(APP_URL + '/admin/ajax/notificaciones.php', function(response) {
            if (response.success) {
                $('#notif-count').text(response.count);
                if (response.count > 0) {
                    let html = '';
                    response.notificaciones.forEach(function(notif) {
                        html += `
                            <a href="${notif.link || '#'}" class="dropdown-item">
                                <i class="fas fa-${notif.icono || 'info-circle'} mr-2"></i> ${notif.titulo}
                                <span class="float-right text-muted text-sm">${notif.tiempo}</span>
                            </a>
                            <div class="dropdown-divider"></div>
                        `;
                    });
                    html += `
                        <a href="${APP_URL}/admin/notificaciones.php" class="dropdown-item dropdown-footer">
                            Ver todas las notificaciones
                        </a>
                    `;
                    $('#notif-list').html(html);
                }
            }
        });
    }
    
    // Cargar notificaciones cada minuto
    cargarNotificaciones();
    setInterval(cargarNotificaciones, 60000);
    
    // Helper para mostrar toasts
    function showToast(tipo, mensaje) {
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
        
        Toast.fire({
            icon: tipo, // success, error, warning, info
            title: mensaje
        });
    }
    
    // Helper para confirmar eliminación
    function confirmarEliminacion(callback) {
        Swal.fire({
            title: '¿Está seguro?',
            text: "Esta acción no se puede deshacer",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Sí, eliminar',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                callback();
            }
        });
    }
    
    // Inicializar DataTables con configuración en español
    $.extend(true, $.fn.dataTable.defaults, {
        language: {
            url: APP_URL + '/assets/dataTables/i18n/es-ES.php'
        },
        responsive: true,
        pageLength: 25,
        lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]]
    });
</script>

<?php if (isset($extra_js)): ?>
    <?= $extra_js ?>
<?php endif; ?>

</body>
</html>

