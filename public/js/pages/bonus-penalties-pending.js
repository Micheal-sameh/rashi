document.querySelectorAll('.decision-form').forEach(form => {
    form.addEventListener('submit', function() {
        this.querySelectorAll('button[type="submit"]').forEach(btn => btn.disabled = true);
    });
});
