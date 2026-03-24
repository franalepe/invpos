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
    </script>
</body>
</html>