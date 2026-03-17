/**
 * INVPOS - Flash Toast Notification System
 * Global JS - Included automatically by flash()
 */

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

// Auto-dismiss and position flash toasts on page load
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
