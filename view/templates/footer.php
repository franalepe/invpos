        </div>
    </div>

    <!-- Modal de Timeout de Sesión -->
    <div class="modal fade" id="sessionTimeoutModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="background: var(--card-bg); border: 2px solid var(--primary);">
                <div class="modal-header" style="background: var(--primary-gradient); color: white; border: none;">
                    <h5 class="modal-title"><i class="bi bi-clock-history"></i> Sesión por Expirar</h5>
                </div>
                <div class="modal-body text-center" style="color: var(--text-color);">
                    <i class="bi bi-hourglass-split" style="font-size: 50px; color: var(--primary);"></i>
                    <p class="mt-3 mb-2">Tu sesión está a punto de cerrarse por inactividad.</p>
                    <p class="text-muted">¿Deseas mantener la sesión activa?</p>
                    <p class="mb-0"><strong>Tiempo restante: <span id="timeoutCounter">30</span> segundos</strong></p>
                </div>
                <div class="modal-footer justify-content-center" style="border-color: var(--border-color);">
                    <button type="button" class="btn btn-secondary" id="btnLogoutNow">Cerrar Sesión</button>
                    <button type="button" class="btn btn-gradient" id="btnKeepSession">Mantener Sesión</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Audit Log (Solo Admin) -->
    <?php if (isset($_SESSION['isAdmin']) && $_SESSION['isAdmin'] == 1): ?>
    <div class="modal fade" id="modalAuditLog" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-lock"></i> Registro de Auditoría Avanzado</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-5">
                            <input type="text" class="form-control form-control-sm" id="searchAuditLog" placeholder="Buscar por fecha, usuario, acción o descripción...">
                        </div>
                        <div class="col-md-7 text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger me-2" id="btnShowClearAudit">
                                <i class="bi bi-trash"></i> Limpiar Log
                            </button>
                            <button type="button" class="btn btn-sm btn-success" id="exportAuditLog">
                                <i class="bi bi-file-earmark-excel"></i> Exportar a CSV
                            </button>
                        </div>
                    </div>
                    
                    <!-- Panel de confirmación para limpiar -->
                    <div id="clearAuditPanel" class="alert alert-danger" style="display: none;">
                        <h6><i class="bi bi-exclamation-triangle-fill"></i> Limpiar Registro de Auditoría</h6>
                        <p class="mb-2 small">Esta acción no se puede deshacer. Por favor ingresa tu contraseña de administrador para confirmar.</p>
                        <div class="row align-items-center">
                            <div class="col-md-4">
                                <select id="clearAuditType" class="form-select form-select-sm">
                                    <option value="old">Más de 30 días de antigüedad</option>
                                    <option value="all">Limpieza total (Todo)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="password" id="clearAuditPassword" class="form-control form-control-sm" placeholder="Contraseña de Admin">
                            </div>
                            <div class="col-md-4 text-end">
                                <button type="button" class="btn btn-sm btn-secondary" id="btnCancelClearAudit">Cancelar</button>
                                <button type="button" class="btn btn-sm btn-danger" id="btnConfirmClearAudit">Confirmar</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover table-bordered" id="tableAuditLog">
                            <thead class="table-dark">
                                <tr>
                                    <th>Fecha y Hora</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Descripción</th>
                                    <th>IP</th>
                                    <th>Navegador</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"></div></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle Modo Oscuro
        const themeToggle = document.getElementById('themeToggle');
        const html = document.documentElement;

        if (themeToggle) {
            themeToggle.addEventListener('click', () => {
                if (html.getAttribute('data-theme') === 'dark') {
                    html.removeAttribute('data-theme');
                    localStorage.setItem('theme', 'light');
                } else {
                    html.setAttribute('data-theme', 'dark');
                    localStorage.setItem('theme', 'dark');
                }
            });
        }

        // ========== TIMEOUT DE SESIÓN ==========
        (function() {
            const INACTIVITY_TIMEOUT = 5 * 60 * 1000; // 5 minutos
            const COUNTDOWN_SECONDS = 30;

            let inactivityTimer = null;
            let countdownTimer = null;
            let countdownValue = COUNTDOWN_SECONDS;
            let sessionModal = null;
            let modalElement = null;

            // Inicializar cuando el DOM esté listo
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }

            function init() {
                modalElement = document.getElementById('sessionTimeoutModal');
                if (!modalElement) return;
                
                sessionModal = new bootstrap.Modal(modalElement);
                resetInactivityTimer();
                
                // Eventos de actividad del usuario
                ['mousedown', 'mousemove', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function(eventType) {
                    document.addEventListener(eventType, function() {
                        if (!modalElement.classList.contains('show')) {
                            resetInactivityTimer();
                        }
                    }, { passive: true });
                });

                // Botón mantener sesión
                var btnKeep = document.getElementById('btnKeepSession');
                if (btnKeep) {
                    btnKeep.addEventListener('click', function() {
                        clearInterval(countdownTimer);
                        countdownTimer = null;
                        sessionModal.hide();
                        
                        // Hacer ping al servidor
                        fetch('../controller/users.php?action=keepAlive', { 
                            method: 'GET',
                            credentials: 'same-origin'
                        })
                        .then(function(response) { return response.json(); })
                        .then(function(data) {
                            if (data.success) {
                                resetInactivityTimer();
                            } else {
                                doLogout();
                            }
                        })
                        .catch(function() {
                            resetInactivityTimer();
                        });
                    });
                }

                // Botón cerrar sesión
                var btnLogout = document.getElementById('btnLogoutNow');
                if (btnLogout) {
                    btnLogout.addEventListener('click', doLogout);
                }
            }

            function resetInactivityTimer() {
                if (inactivityTimer) {
                    clearTimeout(inactivityTimer);
                }
                if (countdownTimer) {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                }
                inactivityTimer = setTimeout(showTimeoutModal, INACTIVITY_TIMEOUT);
            }

            function showTimeoutModal() {
                if (!sessionModal) return;
                
                countdownValue = COUNTDOWN_SECONDS;
                var counter = document.getElementById('timeoutCounter');
                if (counter) counter.textContent = countdownValue;
                
                sessionModal.show();
                
                countdownTimer = setInterval(function() {
                    countdownValue--;
                    var counter = document.getElementById('timeoutCounter');
                    if (counter) counter.textContent = countdownValue;
                    
                    if (countdownValue <= 0) {
                        clearInterval(countdownTimer);
                        countdownTimer = null;
                        doLogout();
                    }
                }, 1000);
            }

            function doLogout() {
                // Usar formulario para asegurar la redirección
                var logoutUrl = window.location.pathname.includes('/view/') 
                    ? '../controller/users.php?action=logout'
                    : 'controller/users.php?action=logout';
                window.location.replace(logoutUrl);
            }
        })();

        // Help tooltips: toggle on tap for mobile
        (function() {
            document.addEventListener('click', function(e) {
                var icon = e.target.closest('.help-icon');
                // Close all other tooltips
                document.querySelectorAll('.help-icon.active').forEach(function(el) {
                    if (el !== icon) el.classList.remove('active');
                });
                // Toggle clicked tooltip
                if (icon) {
                    e.stopPropagation();
                    icon.classList.toggle('active');
                }
            });
        })();

        // Cargar Audit Log global
        if (typeof $ !== 'undefined') {
            $(document).ready(function() {
                $('#searchAuditLog').on('keyup', function() {
                    let query = $(this).val().toLowerCase();
                    $('#tableAuditLog tbody tr').each(function() {
                        if ($(this).find('td').length === 1) return; // ignorar fila vacía/cargando
                        let text = $(this).text().toLowerCase();
                        $(this).toggle(text.indexOf(query) > -1);
                    });
                });

                $('#exportAuditLog').on('click', function() {
                    let csv = [];
                    // Asegurar soporte BOM para Excel y tildes
                    csv.push("\uFEFF");
                    
                    // Solo filas visibles
                    $('#tableAuditLog tr:visible').each(function() {
                        let row = [];
                        $(this).find('th, td').each(function() {
                            let text = $(this).text().replace(/"/g, '""');
                            row.push('"' + text + '"');
                        });
                        csv.push(row.join(","));
                    });

                    let csvFile = new Blob([csv.join("\n")], {type: "text/csv;charset=utf-8;"});
                    let downloadLink = document.createElement("a");
                    downloadLink.download = "Audit_Log_" + new Date().toISOString().split('T')[0] + ".csv";
                    downloadLink.href = window.URL.createObjectURL(csvFile);
                    downloadLink.style.display = "none";
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    document.body.removeChild(downloadLink);
                });

                $('#btnShowClearAudit').on('click', function() {
                    $('#clearAuditPanel').slideDown();
                });

                $('#btnCancelClearAudit').on('click', function() {
                    $('#clearAuditPanel').slideUp();
                    $('#clearAuditPassword').val('');
                });

                $('#btnConfirmClearAudit').on('click', function() {
                    let type = $('#clearAuditType').val();
                    let password = $('#clearAuditPassword').val();
                    
                    if (!password) {
                        $('.temp-alert').remove();
                        $('#clearAuditPanel').append('<div class="alert alert-warning mt-2 temp-alert py-1"><small>Por favor ingresa tu contraseña.</small></div>');
                        setTimeout(() => $('.temp-alert').fadeOut(function(){ $(this).remove() }), 3000);
                        return;
                    }
                    
                    $.post('../controller/audit.php?action=clearLogs', {
                        type: type,
                        adminPassword: password
                    }, function(response) {
                        $('.temp-alert').remove();
                        if (response.success) {
                            $('#clearAuditPanel').slideUp();
                            $('#clearAuditPassword').val('');
                            // Recargar logs
                            $('#modalAuditLog').trigger('show.bs.modal');
                            $('#tableAuditLog').before('<div class="alert alert-success mt-3 mb-0 temp-alert py-2"><i class="bi bi-check-circle"></i> Registro de auditoría limpiado correctamente.</div>');
                            setTimeout(() => $('.temp-alert').fadeOut(function(){ $(this).remove() }), 3000);
                        } else {
                            $('#clearAuditPanel').append('<div class="alert alert-danger mt-2 temp-alert py-1"><small>' + (response.message || 'Error al limpiar el registro.') + '</small></div>');
                            setTimeout(() => $('.temp-alert').fadeOut(function(){ $(this).remove() }), 3000);
                        }
                    });
                });

                $('#modalAuditLog').on('show.bs.modal', function () {
                    let tbody = $('#tableAuditLog tbody');
                    tbody.html('<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>');
                    $('#clearAuditPanel').hide();
                    $('#clearAuditPassword').val('');
                    
                    $.get('../controller/audit.php?action=getLogs&limit=200', function(response) {
                        if (response.success && response.logs && response.logs.length > 0) {
                            let html = '';
                            response.logs.forEach(function(log) {
                                let date = new Date(log.created_at).toLocaleString('es-VE');
                                let actionBadge = '';
                                switch(log.action) {
                                    case 'LOGIN': actionBadge = '<span class="badge bg-success">LOGIN</span>'; break;
                                    case 'LOGIN_FAILED': actionBadge = '<span class="badge bg-danger">LOGIN FAIL</span>'; break;
                                    case 'LOGOUT': actionBadge = '<span class="badge bg-secondary">LOGOUT</span>'; break;
                                    case 'CREATE': actionBadge = '<span class="badge bg-primary">CREATE</span>'; break;
                                    case 'UPDATE': actionBadge = '<span class="badge bg-warning text-dark">UPDATE</span>'; break;
                                    case 'DELETE': actionBadge = '<span class="badge bg-danger">DELETE</span>'; break;
                                    case 'PASSWORD_CHANGE': actionBadge = '<span class="badge bg-info text-dark">PWD CHANGE</span>'; break;
                                    default: actionBadge = `<span class="badge bg-dark">${log.action}</span>`;
                                }
                                
                                html += `<tr>
                                    <td><small>${date}</small></td>
                                    <td>${log.user_name || '-'}</td>
                                    <td>${actionBadge}</td>
                                    <td>${log.description || '-'}</td>
                                    <td><small>${log.ip_address || '-'}</small></td>
                                    <td><small title="${log.user_agent}">${log.user_agent ? log.user_agent.substring(0, 30) + '...' : '-'}</small></td>
                                </tr>`;
                            });
                            tbody.html(html);
                        } else {
                            tbody.html('<tr><td colspan="6" class="text-center text-muted">No hay registros de auditoría</td></tr>');
                        }
                    }).fail(function() {
                        tbody.html('<tr><td colspan="6" class="text-center text-danger">Error al cargar los registros</td></tr>');
                    });
                });
            });
        }
    </script>
</body>
</html>