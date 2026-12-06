        </div>
    </div>

    <div class="modal fade" id="globalConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="globalConfirmTitle">Confirmar acción</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p id="globalConfirmMessage" class="mb-2"></p>
                    <div id="globalConfirmInputGroup" class="mt-3" style="display: none;">
                        <label class="form-label" id="globalConfirmInputLabel" for="globalConfirmInput">Motivo *</label>
                        <input type="text" class="form-control" id="globalConfirmInput" maxlength="255">
                        <div id="globalConfirmInputError" class="text-danger small mt-1" style="display: none;">
                            Por favor complete este campo para continuar.
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" id="globalConfirmAcceptBtn">Confirmar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="sessionTimeoutModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border: 2px solid var(--primary);">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-clock-history"></i> Sesión por Expirar</h5>
                </div>
                <div class="modal-body text-center">
                    <i class="bi bi-hourglass-split" style="font-size: 50px; color: var(--primary);"></i>
                    <p class="mt-3 mb-2">Tu sesión está a punto de cerrarse por inactividad.</p>
                    <p class="text-muted">¿Deseas mantener la sesión activa?</p>
                    <p class="mb-0"><strong>Tiempo restante: <span id="timeoutCounter">30</span> segundos</strong></p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-secondary" id="btnLogoutNow">Cerrar Sesión</button>
                    <button type="button" class="btn btn-gradient" id="btnKeepSession">Mantener Sesión</button>
                </div>
            </div>
        </div>
    </div>

    <?php if (isAdmin()): ?>
    <div class="modal fade" id="modalAuditLog" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header text-white">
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
                            <thead>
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
    <script src="assets/js/app.js"></script>
    <?php if (!empty($pageScript)): ?>
    <script src="assets/js/<?php echo htmlspecialchars($pageScript, ENT_QUOTES, 'UTF-8'); ?>"></script>
    <?php endif; ?>
</body>
</html>
