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
$bcvCurrentRate = BCVRate::getRate();

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $formType = $_POST['form_type'] ?? 'empresa';
    
    if ($formType === 'empresa') {
        $configModel->setConfig('empresa_nombre', trim($_POST['empresa_nombre']), 'Nombre de la empresa');
        $configModel->setConfig('empresa_tipo_rif', trim($_POST['empresa_tipo_rif']), 'Tipo de RIF');
        $configModel->setConfig('empresa_rif', trim($_POST['empresa_rif']), 'Número de RIF');
        $configModel->setConfig('empresa_direccion', trim($_POST['empresa_direccion']), 'Dirección de la empresa');
        $configModel->setConfig('empresa_telefono', trim($_POST['empresa_telefono']), 'Teléfono de la empresa');
        $configModel->setConfig('empresa_email', trim($_POST['empresa_email']), 'Email de la empresa');
        $configModel->setConfig('impuesto_iva', trim($_POST['impuesto_iva']), 'Porcentaje de IVA');
        $configModel->setConfig('stock_minimo_alerta', trim($_POST['stock_minimo_alerta']), 'Stock mínimo para alertas');
        flash('config', 'Configuración de empresa guardada correctamente', 'alert alert-success');
    } elseif ($formType === 'bcv') {
        $internetEnabled = isset($_POST['bcv_internet_enabled']);
        $manualRate = floatval($_POST['bcv_manual_rate'] ?? 0);
        $showTicker = isset($_POST['bcv_show_ticker']);
        BCVRate::saveManualRate($manualRate, $internetEnabled, $showTicker);
        flash('config', 'Configuración de tasa BCV guardada correctamente', 'alert alert-success');
    }
    
    header('Location: configuracion.php');
    exit();
}

$pageTitle = 'Configuración del Sistema';
include __DIR__ . '/templates/header.php';
?>

<div class="page-header">
    <h1><i class="bi bi-gear"></i> Configuración</h1>
    <p class="text-muted">Ajustes generales del sistema</p>
</div>

<?php flash('config'); ?>

<div class="row">
    <!-- Columna Principal -->
    <div class="col-md-8">
        <!-- Datos de la Empresa -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-building"></i> Datos de la Empresa</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="form_type" value="empresa">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nombre de la Empresa</label>
                            <input type="text" class="form-control" name="empresa_nombre"
                                value="<?php echo htmlspecialchars($empresaConfig['nombre']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">RIF</label>
                            <div class="input-group">
                                <select class="form-select" name="empresa_tipo_rif" style="max-width: 70px;">
                                    <option value="J" <?php echo ($empresaConfig['tipo_rif'] ?? 'J') == 'J' ? 'selected' : ''; ?>>J</option>
                                    <option value="G" <?php echo ($empresaConfig['tipo_rif'] ?? 'J') == 'G' ? 'selected' : ''; ?>>G</option>
                                </select>
                                <input type="text" class="form-control" name="empresa_rif" placeholder="00000000-0"
                                    value="<?php echo htmlspecialchars($empresaConfig['rif'] ?? ''); ?>">
                            </div>
                            <small class="text-muted">J=Persona Jurídica (empresa), G=Gobierno (comuna/ente público)</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Teléfono</label>
                            <input type="text" class="form-control" name="empresa_telefono"
                                value="<?php echo htmlspecialchars($empresaConfig['telefono']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="empresa_email"
                                value="<?php echo htmlspecialchars($empresaConfig['email']); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Dirección</label>
                        <textarea class="form-control" name="empresa_direccion"
                            rows="2"><?php echo htmlspecialchars($empresaConfig['direccion']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">IVA (%)</label>
                            <input type="number" class="form-control" name="impuesto_iva" min="0" max="100" step="0.01"
                                value="<?php echo htmlspecialchars($empresaConfig['impuesto_iva']); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Stock Mínimo Alerta</label>
                            <input type="number" class="form-control" name="stock_minimo_alerta" min="0"
                                value="<?php echo htmlspecialchars($stockMinimo); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gradient">
                        <i class="bi bi-save"></i> Guardar Empresa
                    </button>
                </form>
            </div>
        </div>

        <!-- Configuración Tasa BCV -->
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-currency-dollar"></i> Tasa del Dólar BCV</h5>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="form_type" value="bcv">
                    
                    <!-- Estado Actual -->
                    <div class="alert alert-permanent <?php echo $bcvCurrentRate['success'] ? 'alert-success' : 'alert-warning'; ?> mb-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <i class="bi bi-<?php echo $bcvCurrentRate['success'] ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                                <strong>Tasa actual:</strong>
                                <?php if ($bcvCurrentRate['success']): ?>
                                    1 USD = <?php echo number_format($bcvCurrentRate['rate'], 2, ',', '.'); ?> Bs
                                <?php else: ?>
                                    No disponible
                                <?php endif; ?>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-secondary"><?php echo $bcvCurrentRate['message']; ?></span>
                                <?php if ($bcvCurrentRate['success']): ?>
                                    <br><small class="text-muted">Actualizado: <?php echo $bcvCurrentRate['fecha']; ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Toggle Internet -->
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="bcv_internet_enabled" 
                               name="bcv_internet_enabled" <?php echo $bcvSettings['internet_enabled'] ? 'checked' : ''; ?>
                               onchange="toggleManualRate()">
                        <label class="form-check-label" for="bcv_internet_enabled">
                            <strong>Buscar tasa del BCV por internet automáticamente</strong>
                        </label>
                        <br><small class="text-muted">Obtiene la tasa oficial del día desde el Banco Central de Venezuela</small>
                    </div>

                    <!-- Tasa Manual -->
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

                    <!-- Mostrar Ticker -->
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" id="bcv_show_ticker" 
                               name="bcv_show_ticker" <?php echo $bcvSettings['show_ticker'] ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="bcv_show_ticker">
                            <strong>Mostrar barra de tasa BCV en el sistema</strong>
                        </label>
                        <br><small class="text-muted">Muestra la tasa del dólar en la parte superior de todas las páginas</small>
                    </div>

                    <!-- Uso de API -->
                    <?php $apiUsage = BCVRate::getApiUsage(); ?>
                    <div class="alert alert-info mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <strong><i class="bi bi-cloud-arrow-down"></i> Uso de API (bcvapi.tech)</strong><br>
                                <small class="text-muted">Consultas: <?php echo $apiUsage['usadas']; ?>/<?php echo $apiUsage['limite']; ?> (mes <?php echo $apiUsage['mes']; ?>)</small>
                            </div>
                            <div>
                                <span class="badge bg-primary fs-6"><?php echo $apiUsage['restantes']; ?> restantes</span>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-gradient">
                            <i class="bi bi-save"></i> Guardar Tasa BCV
                        </button>
                        <button type="button" class="btn btn-outline-warning" onclick="forzarActualizacion()">
                            <i class="bi bi-arrow-clockwise"></i> Forzar Actualización
                        </button>
                    </div>

                    <script>
                    function forzarActualizacion() {
                        if (confirm('Esto consumirá 1 consulta de la API (tienes <?php echo $apiUsage['restantes']; ?> restantes). ¿Continuar?')) {
                            window.location.href = '../controller/bcv.php?action=refresh';
                        }
                    }
                    </script>
                </form>
            </div>
        </div>
    </div>

    <!-- Panel Lateral -->
    <div class="col-md-4">
        <!-- Info del Sistema -->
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
                        <td class="text-muted">PHP:</td>
                        <td><strong><?php echo phpversion(); ?></strong></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Moneda:</td>
                        <td><strong>USD / Bs</strong></td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Info BCV -->
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bank"></i> Acerca de la Tasa BCV</h5>
            </div>
            <div class="card-body">
                <p class="small text-muted mb-2">
                    La tasa BCV es la tasa oficial del dólar publicada por el Banco Central de Venezuela.
                </p>
                <p class="small text-muted mb-2">
                    <i class="bi bi-clock"></i> La tasa se actualiza automáticamente cada hora.
                </p>
                <p class="small text-muted mb-0">
                    <i class="bi bi-wifi"></i> Si no hay conexión a internet, se usa la última tasa conocida o la tasa manual configurada.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleManualRate() {
        const internetEnabled = document.getElementById('bcv_internet_enabled').checked;
        document.getElementById('manualRateSection').style.display = internetEnabled ? 'none' : 'block';
    }
</script>

<?php include __DIR__ . '/templates/footer.php'; ?>
