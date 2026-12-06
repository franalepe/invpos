function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

function postAction(url, fields) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    form.style.display = 'none';

    var csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = 'csrf_token';
    csrfInput.value = getCsrfToken();
    form.appendChild(csrfInput);

    if (fields && typeof fields === 'object') {
        Object.keys(fields).forEach(function (key) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = key;
            input.value = fields[key];
            form.appendChild(input);
        });
    }

    document.body.appendChild(form);
    form.submit();
}

function confirmModal(options) {
    return new Promise(function (resolve) {
        var modalEl = document.getElementById('globalConfirmModal');
        if (!modalEl || typeof bootstrap === 'undefined') {
            resolve(options && options.inputRequired ? null : false);
            return;
        }

        var opts = options || {};
        var titleEl = document.getElementById('globalConfirmTitle');
        var msgEl = document.getElementById('globalConfirmMessage');
        var inputGroup = document.getElementById('globalConfirmInputGroup');
        var inputLabel = document.getElementById('globalConfirmInputLabel');
        var inputField = document.getElementById('globalConfirmInput');
        var inputError = document.getElementById('globalConfirmInputError');
        var confirmBtn = document.getElementById('globalConfirmAcceptBtn');

        titleEl.textContent = opts.title || 'Confirmar acción';
        msgEl.textContent = opts.message || '¿Está seguro de continuar?';
        confirmBtn.textContent = opts.confirmText || 'Confirmar';
        confirmBtn.className = 'btn ' + (opts.confirmClass || 'btn-danger');

        var needsInput = Boolean(opts.inputRequired);
        if (needsInput) {
            inputGroup.style.display = 'block';
            inputLabel.textContent = opts.inputLabel || 'Motivo *';
            inputField.placeholder = opts.inputPlaceholder || '';
            inputField.value = '';
            inputError.style.display = 'none';
        } else {
            inputGroup.style.display = 'none';
            inputField.value = '';
            inputError.style.display = 'none';
        }

        var modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        var settled = false;

        function cleanup() {
            confirmBtn.removeEventListener('click', onConfirm);
            modalEl.removeEventListener('hidden.bs.modal', onHidden);
        }

        function onConfirm() {
            if (needsInput) {
                var val = inputField.value.trim();
                if (!val) {
                    inputError.style.display = 'block';
                    inputField.focus();
                    return;
                }
                settled = true;
                cleanup();
                modalInstance.hide();
                resolve(val);
            } else {
                settled = true;
                cleanup();
                modalInstance.hide();
                resolve(true);
            }
        }

        function onHidden() {
            cleanup();
            if (!settled) {
                resolve(needsInput ? null : false);
            }
        }

        confirmBtn.addEventListener('click', onConfirm);
        modalEl.addEventListener('hidden.bs.modal', onHidden);
        modalInstance.show();

        if (needsInput) {
            setTimeout(function () {
                inputField.focus();
            }, 250);
        }
    });
}

(function () {
    if (typeof $ !== 'undefined') {
        $.ajaxSetup({
            beforeSend: function (xhr, settings) {
                var method = (settings.type || 'GET').toUpperCase();
                if (method !== 'GET' && method !== 'HEAD' && method !== 'OPTIONS') {
                    var token = getCsrfToken();
                    if (token) {
                        xhr.setRequestHeader('X-CSRF-Token', token);
                    }
                }
            }
        });
    }

    var themeToggle = document.getElementById('themeToggle');
    var html = document.documentElement;
    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            if (html.getAttribute('data-theme') === 'dark') {
                html.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
            } else {
                html.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
            }
        });
    }

    var sidebarToggle = document.getElementById('sidebarToggle');
    var sidebar = document.getElementById('sidebar');
    var overlay = document.getElementById('sidebarOverlay');
    if (sidebarToggle && sidebar && overlay) {
        sidebarToggle.addEventListener('click', function () {
            sidebar.classList.toggle('active');
            overlay.classList.toggle('active');
        });

        overlay.addEventListener('click', function () {
            sidebar.classList.remove('active');
            overlay.classList.remove('active');
        });

        sidebar.querySelectorAll('.sidebar-menu a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 768) {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                }
            });
        });
    }

    document.addEventListener('click', function (e) {
        var icon = e.target.closest('.help-icon');
        document.querySelectorAll('.help-icon.active').forEach(function (el) {
            if (el !== icon) el.classList.remove('active');
        });
        if (icon) {
            e.stopPropagation();
            icon.classList.toggle('active');
        }
    });

    var INACTIVITY_TIMEOUT = 5 * 60 * 1000;
    var COUNTDOWN_SECONDS = 30;
    var inactivityTimer = null;
    var countdownTimer = null;
    var countdownValue = COUNTDOWN_SECONDS;
    var sessionModal = null;
    var modalElement = document.getElementById('sessionTimeoutModal');

    function doLogout() {
        var logoutForm = document.getElementById('logoutForm');
        if (logoutForm) {
            logoutForm.submit();
            return;
        }
        var logoutUrl = window.location.pathname.includes('/view/')
            ? '../controller/users.php?action=logout'
            : 'controller/users.php?action=logout';
        postAction(logoutUrl, {});
    }

    function resetInactivityTimer() {
        if (inactivityTimer) clearTimeout(inactivityTimer);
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

        countdownTimer = setInterval(function () {
            countdownValue--;
            var ctr = document.getElementById('timeoutCounter');
            if (ctr) ctr.textContent = countdownValue;

            if (countdownValue <= 0) {
                clearInterval(countdownTimer);
                countdownTimer = null;
                doLogout();
            }
        }, 1000);
    }

    if (modalElement && typeof bootstrap !== 'undefined') {
        sessionModal = new bootstrap.Modal(modalElement);
        resetInactivityTimer();

        ['mousedown', 'mousemove', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (eventType) {
            document.addEventListener(eventType, function () {
                if (!modalElement.classList.contains('show')) {
                    resetInactivityTimer();
                }
            }, { passive: true });
        });

        var btnKeep = document.getElementById('btnKeepSession');
        if (btnKeep) {
            btnKeep.addEventListener('click', function () {
                clearInterval(countdownTimer);
                countdownTimer = null;
                sessionModal.hide();

                fetch('../controller/users.php?action=keepAlive', {
                    method: 'GET',
                    credentials: 'same-origin'
                })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            resetInactivityTimer();
                        } else {
                            doLogout();
                        }
                    })
                    .catch(function () {
                        resetInactivityTimer();
                    });
            });
        }

        var btnLogout = document.getElementById('btnLogoutNow');
        if (btnLogout) {
            btnLogout.addEventListener('click', doLogout);
        }
    }

    if (typeof $ !== 'undefined' && document.getElementById('modalAuditLog')) {
        $(function () {
            $('#searchAuditLog').on('keyup', function () {
                var query = $(this).val().toLowerCase();
                $('#tableAuditLog tbody tr').each(function () {
                    if ($(this).find('td').length === 1) return;
                    var text = $(this).text().toLowerCase();
                    $(this).toggle(text.indexOf(query) > -1);
                });
            });

            $('#exportAuditLog').on('click', function () {
                var csv = ['\uFEFF'];

                $('#tableAuditLog tr:visible').each(function () {
                    var row = [];
                    $(this).find('th, td').each(function () {
                        var text = $(this).text().trim();
                        if (/^[=+\-@]/.test(text)) {
                            text = "'" + text;
                        }
                        row.push('"' + text.replace(/"/g, '""') + '"');
                    });
                    csv.push(row.join(','));
                });

                var csvFile = new Blob([csv.join('\n')], { type: 'text/csv;charset=utf-8;' });
                var downloadLink = document.createElement('a');
                downloadLink.download = 'Audit_Log_' + new Date().toISOString().split('T')[0] + '.csv';
                downloadLink.href = window.URL.createObjectURL(csvFile);
                downloadLink.style.display = 'none';
                document.body.appendChild(downloadLink);
                downloadLink.click();
                document.body.removeChild(downloadLink);
            });

            $('#btnShowClearAudit').on('click', function () {
                $('#clearAuditPanel').slideDown();
            });

            $('#btnCancelClearAudit').on('click', function () {
                $('#clearAuditPanel').slideUp();
                $('#clearAuditPassword').val('');
            });

            $('#btnConfirmClearAudit').on('click', function () {
                var type = $('#clearAuditType').val();
                var password = $('#clearAuditPassword').val();

                if (!password) {
                    showFlashToast('Por favor ingresa tu contraseña de administrador', 'warning');
                    return;
                }

                $.post('../controller/audit.php?action=clearLogs', {
                    type: type,
                    adminPassword: password
                }, function (response) {
                    if (response.success) {
                        $('#clearAuditPanel').slideUp();
                        $('#clearAuditPassword').val('');
                        $('#modalAuditLog').trigger('show.bs.modal');
                        showFlashToast('Registro de auditoría limpiado correctamente', 'success');
                    } else {
                        showFlashToast(response.message || 'Error al limpiar el registro', 'danger');
                    }
                });
            });

            $('#modalAuditLog').on('show.bs.modal', function () {
                var tbody = $('#tableAuditLog tbody');
                tbody.html('<tr><td colspan="6" class="text-center"><div class="spinner-border text-primary" role="status"></div></td></tr>');
                $('#clearAuditPanel').hide();
                $('#clearAuditPassword').val('');

                $.get('../controller/audit.php?action=getLogs&limit=200', function (response) {
                    if (response.success && response.logs && response.logs.length > 0) {
                        var htmlRows = '';
                        response.logs.forEach(function (log) {
                            var date = log.created_at ? new Date(log.created_at).toLocaleString('es-VE') : '-';
                            var actionBadge = '';
                            switch (log.action) {
                                case 'LOGIN':
                                case 'LOGIN_2FA':
                                    actionBadge = '<span class="badge bg-success">' + escapeHtml(log.action) + '</span>';
                                    break;
                                case 'LOGIN_FAILED':
                                case 'LOGIN_2FA_FAILED':
                                case 'RECOVERY_FAILED':
                                    actionBadge = '<span class="badge bg-danger">' + escapeHtml(log.action) + '</span>';
                                    break;
                                case 'LOGOUT':
                                    actionBadge = '<span class="badge bg-secondary">LOGOUT</span>';
                                    break;
                                case 'CREATE':
                                case 'SALE':
                                    actionBadge = '<span class="badge bg-primary">' + escapeHtml(log.action) + '</span>';
                                    break;
                                case 'UPDATE':
                                case 'STOCK_UP':
                                case 'STOCK_DOWN':
                                    actionBadge = '<span class="badge bg-warning text-dark">' + escapeHtml(log.action) + '</span>';
                                    break;
                                case 'DELETE':
                                case 'CANCEL_SALE':
                                case 'DISABLE':
                                case 'CLEAR_LOGS':
                                    actionBadge = '<span class="badge bg-danger">' + escapeHtml(log.action) + '</span>';
                                    break;
                                case 'PASSWORD_CHANGE':
                                case 'PASSWORD_RESET':
                                    actionBadge = '<span class="badge bg-info text-dark">' + escapeHtml(log.action) + '</span>';
                                    break;
                                default:
                                    actionBadge = '<span class="badge bg-dark">' + escapeHtml(log.action) + '</span>';
                            }

                            var uaFull = log.user_agent || '';
                            var uaShort = uaFull ? uaFull.substring(0, 30) + '...' : '-';

                            htmlRows += '<tr>'
                                + '<td><small>' + escapeHtml(date) + '</small></td>'
                                + '<td>' + escapeHtml(log.user_name || '-') + '</td>'
                                + '<td>' + actionBadge + '</td>'
                                + '<td>' + escapeHtml(log.description || '-') + '</td>'
                                + '<td><small>' + escapeHtml(log.ip_address || '-') + '</small></td>'
                                + '<td><small title="' + escapeHtml(uaFull) + '">' + escapeHtml(uaShort) + '</small></td>'
                                + '</tr>';
                        });
                        tbody.html(htmlRows);
                    } else {
                        tbody.html('<tr><td colspan="6" class="text-center text-muted">No hay registros de auditoría</td></tr>');
                    }
                }).fail(function () {
                    tbody.html('<tr><td colspan="6" class="text-center text-danger">Error al cargar los registros</td></tr>');
                });
            });
        });
    }
})();
