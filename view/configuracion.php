<?php
require_once __DIR__ . '/../helpers/session_helper.php';
require_once __DIR__ . '/../helpers/bcv_rate.php';
require_once __DIR__ . '/../model/Configuracion.php';
requireLogin();

if (!isAdmin()) {
    flash('login', 'No tiene permisos para acceder a esta sección', 'alert alert-danger');
    redirect('dashboard.php');
}

$configModel = new Configuracion();
$empresaConfig = $configModel->getEmpresaConfig();
$stockMinimo = $configModel->getConfig('stock_minimo_alerta', 5);
$bcvSettings = BCVRate::getSettings();
$bcvCurrentRate = BCVRate::refreshAndStoreInSession();
$apiUsage = BCVRate::getApiUsage();

$pageTitle = 'Configuración del Sistema';
$pageScript = 'configuracion.js';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-gear"></i> Configuración
        <span class="help-icon">?
            <span class="help-tooltip">Aquí puede configurar los datos de su empresa, el porcentaje de IVA, la tasa del dólar BCV y las alertas de stock.</span>
        </span>
    </h1>
    <p class="text-muted">Ajustes generales del sistema</p>
</div>

<?php flash('config'); ?>
<?php flash('bcv_api_key'); ?>

<div class="row">
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> Datos de la Empresa</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="../controller/configuracion.php">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="form_type" value="empresa">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre de la Empresa *</label>
                            <input type="text" class="form-control" name="empresa_nombre" maxlength="255" required
                                value="<?php echo htmlspecialchars($empresaConfig['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">RIF</label>
                            <?php $tipoRifActual = $empresaConfig['tipo_rif'] ?? 'J'; ?>
                            <div class="input-group">
                                <select class="form-select" name="empresa_tipo_rif" style="max-width: 75px;">
                                    <?php foreach (['J', 'G', 'V', 'E', 'P'] as $tipo): ?>
                                        <option value="<?php echo $tipo; ?>" <?php echo $tipoRifActual === $tipo ? 'selected' : ''; ?>><?php echo $tipo; ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" class="form-control" name="empresa_rif" placeholder="00000000-0"
                                    value="<?php echo htmlspecialchars($empresaConfig['rif'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                    inputmode="numeric" pattern="[0-9\-]*" maxlength="12" oninput="this.value = this.value.replace(/[^0-9\-]/g, '')">
                            </div>
                            <small class="text-muted">J=Jurídico, G=Gobierno, V/E=Firma Personal</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="tel" class="form-control" name="empresa_telefono"
                                value="<?php echo htmlspecialchars($empresaConfig['telefono'], ENT_QUOTES, 'UTF-8'); ?>"
                                inputmode="numeric" pattern="[0-9+\-\s()]*" maxlength="20" oninput="this.value = this.value.replace(/[^0-9+\-\s()]/g, '')">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="empresa_email" maxlength="100"
                                value="<?php echo htmlspecialchars($empresaConfig['email'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="empresa_direccion" maxlength="500"
                            rows="2"><?php echo htmlspecialchars($empresaConfig['direccion'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">IVA (%)</label>
                            <input type="number" class="form-control" name="impuesto_iva" min="0" max="100" step="0.01" required
                                value="<?php echo htmlspecialchars((string)$empresaConfig['impuesto_iva'], ENT_QUOTES, 'UTF-8'); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Mínimo Alerta</label>
                            <input type="number" class="form-control" name="stock_minimo_alerta" min="0" max="9999" required
                                value="<?php echo htmlspecialchars((string)$stockMinimo, ENT_QUOTES, 'UTF-8'); ?>" oninput="if (this.value !== '') this.value = Math.abs(parseInt(this.value, 10) || 0)">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-save"></i> Guardar Empresa
                    </button>
                </form>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-currency-dollar"></i> Tasa del Dólar BCV
                    <span class="help-icon">?
                        <span class="help-tooltip">Configure cómo obtener la tasa del dólar: automática por internet o manual. Se usa para calcular precios en Bolívares.</span>
                    </span>
                </h5>
            </div>
            <div class="card-body">
                <form method="POST" action="../controller/configuracion.php">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="form_type" value="bcv">

                    <div class="alert alert-permanent <?php echo $bcvCurrentRate['success'] ? 'alert-success' : 'alert-warning'; ?> mb-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <i class="bi bi-<?php echo $bcvCurrentRate['success'] ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                                <strong>Tasas actuales:</strong><br>
                                <?php if ($bcvCurrentRate['success']): ?>
                                    <i class="bi bi-currency-dollar"></i> 1 USD = <?php echo number_format($bcvCurrentRate['rate'], 2, ',', '.'); ?> Bs
                                    <?php if (!empty($bcvCurrentRate['euro']) && $bcvCurrentRate['euro'] > 0): ?>
                                    <br><i class="bi bi-currency-euro"></i> 1 EUR = <?php echo number_format($bcvCurrentRate['euro'], 2, ',', '.'); ?> Bs
                                    <?php endif; ?>
                                <?php else: ?>
                                    No disponible
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($bcvCurrentRate['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php if ($bcvCurrentRate['success']): ?>
                                    <br><small class="text-muted">Actualizado: <?php echo htmlspecialchars($bcvCurrentRate['fecha'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="bcv_internet_enabled"
                               name="bcv_internet_enabled" <?php echo $bcvSettings['internet_enabled'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="bcv_internet_enabled">
                            <strong>Buscar tasa del BCV por internet automáticamente</strong>
                        </label>
                        <br><small class="text-muted">Obtiene la tasa oficial del día desde el Banco Central de Venezuela</small>
                    </div>

                    <div class="mb-3" id="manualRateSection" style="<?php echo $bcvSettings['internet_enabled'] ? 'display:none;' : ''; ?>">
                        <label class="form-label">Tasa Manual (Bs por cada USD)</label>
                        <div class="input-group" style="max-width: 300px;">
                            <span class="input-group-text">1 USD =</span>
                            <input type="number" class="form-control" name="bcv_manual_rate"
                                   step="0.01" min="0"
                                   value="<?php echo number_format($bcvSettings['manual_rate'], 2, '.', ''); ?>">
                            <span class="input-group-text">Bs</span>
                        </div>
                        <small class="text-muted">Ingrese la tasa manualmente cuando la opción de internet esté deshabilitada</small>
                    </div>

                    <hr>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="bcv_show_ticker"
                               name="bcv_show_ticker" <?php echo $bcvSettings['show_ticker'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="bcv_show_ticker">
                            <strong>Mostrar barra de tasa BCV en el sistema</strong>
                        </label>
                        <br><small class="text-muted">Muestra la tasa del dólar en la parte superior de todas las páginas</small>
                    </div>

                    <div class="alert alert-success alert-permanent mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><i class="bi bi-star-fill"></i> API Principal (Recomendada)</strong><br>
                                <small>dolarvzla.com - Consulta automática de tasa oficial</small>
                            </div>
                            <span class="badge bg-success">Activa</span>
                        </div>
                        <?php if (!empty($bcvCurrentRate['euro']) && $bcvCurrentRate['euro'] > 0): ?>
                        <div class="mt-2 pt-2 border-top">
                            <small class="text-muted">Tasa EUR: <strong>1 EUR = <?php echo number_format($bcvCurrentRate['euro'], 2, ',', '.'); ?> Bs</strong></small>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="card mb-3">
                        <div class="card-body py-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="bcv_use_backup"
                                       name="bcv_use_backup" <?php echo $bcvSettings['use_backup_api'] ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="bcv_use_backup">
                                    <strong>Usar API de respaldo (bcvapi.tech)</strong>
                                </label>
                            </div>
                            <small class="text-muted">Si la API principal falla, usar bcvapi.tech como respaldo.</small>
                            <div class="mt-2">
                                <small class="text-muted">
                                    Consultas backup: <?php echo (int)$apiUsage['usadas']; ?>/<?php echo (int)$apiUsage['limite']; ?>
                                    (<?php echo (int)$apiUsage['restantes']; ?> restantes - mes <?php echo htmlspecialchars($apiUsage['mes'], ENT_QUOTES, 'UTF-8'); ?>)
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-gradient">
                            <i class="bi bi-save"></i> Guardar Configuración
                        </button>
                        <button type="button" class="btn btn-outline-warning" id="btnRefreshBcv">
                            <i class="bi bi-arrow-clockwise"></i> Actualizar Tasa
                        </button>
                    </div>
                </form>

                <hr class="my-4">
                <h6><i class="bi bi-graph-up"></i> Registro Histórico de Tasas</h6>
                <small class="text-muted d-block mb-3">Últimos 30 días de tasas oficiales BCV</small>

                <div id="historialTasas" class="table-responsive" style="max-height: 300px; overflow-y: auto;">
                    <table class="table table-sm table-striped">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha</th>
                                <th>USD</th>
                                <th>EUR</th>
                            </tr>
                        </thead>
                        <tbody id="historialBody">
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    <i class="bi bi-hourglass-split"></i> Cargando historial...
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Información del Sistema</h5>
            </div>
            <div class="card-body">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td class="text-muted">Versión:</td>
                        <td><strong>1.0.0</strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Moneda:</td>
                        <td><strong>USD / Bs</strong></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bank"></i> Acerca de la Tasa BCV</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    La tasa BCV corresponde al tipo de cambio oficial publicado por el Banco Central de Venezuela.
                </p>
                <p class="small text-muted mb-0">
                    <i class="bi bi-wifi"></i> Si no hay conexión a internet, se emplea la última tasa registrada o la tasa manual configurada.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/templates/footer.php'; ?>
