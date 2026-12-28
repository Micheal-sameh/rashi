function showToast(message, type = 'success', duration = 3000) {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toastId = 'toast-' + Date.now();
    const toastEl = document.createElement('div');
    toastEl.id = toastId;
    toastEl.className = `toast border-0 shadow-lg rounded-3`;
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');

    const bgClass = type === 'success' ? 'bg-success' :
        type === 'danger' ? 'bg-danger' :
        type === 'warning' ? 'bg-warning' : 'bg-info';

    toastEl.innerHTML = `
        <div class="toast-header border-0 text-white ${bgClass} rounded-top-3">
            <strong class="me-auto">
                <i class="fa fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'times-circle' : 'info-circle'} me-2"></i>
                ${type === 'success' ? pageData.success : type === 'danger' ? pageData.error : pageData.warning}
            </strong>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="${pageData.close}"></button>
        </div>
        <div class="toast-body bg-white">
            ${message}
        </div>
    `;

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, {
        delay: duration
    });
    toast.show();

    toastEl.addEventListener('hidden.bs.toast', () => {
        toastEl.remove();
    });
}
