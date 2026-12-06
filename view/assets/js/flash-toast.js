function dismissFlashToast(id) {
    var toast = document.getElementById(id);
    if (toast && !toast.classList.contains('dismissing')) {
        toast.classList.add('dismissing');
        setTimeout(function () {
            toast.remove();
            repositionFlashToasts();
        }, 350);
    }
}

function repositionFlashToasts() {
    var toasts = document.querySelectorAll('.flash-toast:not(.dismissing)');
    var topOffset = 20;
    toasts.forEach(function (toast) {
        toast.style.top = topOffset + 'px';
        topOffset += toast.offsetHeight + 12;
    });
}

function showFlashToast(message, type) {
    var variant = type || 'primary';
    var iconMap = {
        success: 'bi-check-circle-fill',
        danger: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-circle-fill',
        info: 'bi-info-circle-fill',
        primary: 'bi-info-circle-fill'
    };
    var icon = iconMap[variant] || iconMap.primary;
    var id = 'flash-js-' + Date.now() + '-' + Math.floor(Math.random() * 1000);

    var toast = document.createElement('div');
    toast.id = id;
    toast.className = 'flash-toast alert alert-' + variant;
    toast.setAttribute('role', 'alert');

    var body = document.createElement('div');
    body.className = 'flash-toast-body';

    var iconEl = document.createElement('i');
    iconEl.className = 'bi ' + icon + ' flash-toast-icon';

    var span = document.createElement('span');
    span.textContent = message;

    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close btn-close-sm';
    closeBtn.setAttribute('aria-label', 'Cerrar');
    closeBtn.addEventListener('click', function () {
        dismissFlashToast(id);
    });

    body.appendChild(iconEl);
    body.appendChild(span);
    body.appendChild(closeBtn);

    var progress = document.createElement('div');
    progress.className = 'flash-toast-progress';
    var bar = document.createElement('div');
    bar.className = 'flash-toast-progress-bar';
    progress.appendChild(bar);

    toast.appendChild(body);
    toast.appendChild(progress);
    document.body.appendChild(toast);

    repositionFlashToasts();
    setTimeout(function () {
        dismissFlashToast(id);
    }, 5000);
}

(function () {
    function initFlashToasts() {
        var toasts = document.querySelectorAll('.flash-toast');
        if (toasts.length > 0) {
            repositionFlashToasts();
            toasts.forEach(function (toast) {
                setTimeout(function () {
                    dismissFlashToast(toast.id);
                }, 5000);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initFlashToasts);
    } else {
        initFlashToasts();
    }
})();
