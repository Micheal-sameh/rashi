document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = pageData.csrfToken;
    const labels = {
        error: pageData.errorOccurred,
        newOrder: pageData.newOrderCreated,
        order: pageData.order,
    };

    const cancelModalEl = document.getElementById('cancelOrderModal');
    const newOrderModalEl = document.getElementById('newOrderModal');
    const cancelModal = cancelModalEl ? new bootstrap.Modal(cancelModalEl) : null;
    const newOrderModal = newOrderModalEl ? new bootstrap.Modal(newOrderModalEl) : null;

    let orderToCancel = null;
    let cancelInFlight = false;

    document.querySelectorAll('.receive-order-form').forEach(form => {
        form.addEventListener('submit', function() {
            const btn = this.querySelector('button[type="submit"]');
            if (btn) btn.disabled = true;
        });
    });

    document.querySelectorAll('.cancel-order').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            orderToCancel = { id: this.dataset.id, url: this.dataset.url };
            cancelModal?.show();
        });
    });

    document.getElementById('confirmCancelOrder')?.addEventListener('click', function() {
        if (!orderToCancel || cancelInFlight) return;

        const current = orderToCancel;
        const confirmBtn = this;
        cancelInFlight = true;
        confirmBtn.disabled = true;

        fetch(current.url, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({})
            })
            .then(response => response.json().then(data => {
                if (!response.ok) throw new Error(data.message || labels.error);
                return data;
            }))
            .then(data => {
                if (!data.success) throw new Error(data.message || labels.error);

                document.querySelectorAll('.cancel-order').forEach(btn => {
                    if (btn.dataset.id !== current.id) return;
                    const container = btn.closest('tr, .card');
                    const badge = container?.querySelector('.order-status');
                    if (badge) {
                        badge.textContent = data.status;
                        badge.className = 'badge order-status bg-danger-subtle text-danger';
                    }
                    container?.querySelectorAll('.receive-order-form, .cancel-order')
                        .forEach(el => el.remove());
                });
                orderToCancel = null;
            })
            .catch(error => {
                alert(error.message || labels.error);
            })
            .finally(() => {
                cancelInFlight = false;
                confirmBtn.disabled = false;
                cancelModal?.hide();
            });
    });


    if (typeof Echo === 'undefined' || !Echo.private) return;

    const notificationSound = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuAze/aiTYIGGS44tyYSAoOVKzn77BdGAg+ltf0xnElBSl+zPLaiDcIF2W56t2XSAoPU6vl76tZFgo8lNT0wnMoCDqPzu7fjhwMOqPU8sxxJQUpfsvy2og3CBhlueuel0YLDBKq5fCtXhkHPJLZ88JxJQUsd8zz24k4CBZgtOrclkgKDlOr5e+rWRYKPJPU9MJxKAg5js/u3I0bCzug0fPMcSYFKX7L8tmJNwgXZLjp3JdICw0Sq+XwrF4ZBzyR2fPCcSUFLHfM89uJOAgVYLPq3JZICg5Tq+XvqlkWCjyS1PTBcSgINY7P7tyNGws7otDzzHEmBSl+zO/aiTcIF2S46dqYSAoNEqrl8KxeGQc8kdnzwnElBSx3zPPbiTgIFWCz6tyWSAoOU6rl76pZFgo8kdTzwXEoCDaOzu7cjhsLO6HP88txJgUpfsvy2YgyB');

    Echo.private('orders').listen('.order.created', (e) => {
        const order = e && e.order;
        if (!order) return;

        notificationSound.play().catch(() => {});

        if ('Notification' in window && Notification.permission === 'granted') {
            new Notification(labels.newOrder, {
                body: `${labels.order} #${order.id} - ${order.user_name ?? ''}`,
                icon: '/favicon.ico'
            });
        }

        const setText = (id, value) => {
            const target = document.getElementById(id);
            if (target) target.textContent = value ?? '';
        };
        setText('newOrderId', order.id);
        setText('newOrderCustomer', order.user_name);
        setText('newOrderReward', order.reward_name);

        newOrderModal?.show();
    });

    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
});
