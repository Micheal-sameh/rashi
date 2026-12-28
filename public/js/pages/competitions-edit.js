function previewImage(event) {
    const preview = document.getElementById('imagePreview');
    preview.src = URL.createObjectURL(event.target.files[0]);
    preview.classList.remove('d-none');
}

// Handle date change detection
document.addEventListener('DOMContentLoaded', function() {
    const originalStartDate = pageData.originalStartDate;
    const originalEndDate = pageData.originalEndDate;

    const form = document.querySelector('form[action="' + pageData.competitionsUpdateUrl + '"]');

    if (form) {
        form.addEventListener('submit', function(e) {
            const startDateInput = document.querySelector('input[name="start_at"]');
            const endDateInput = document.querySelector('input[name="end_at"]');

            // Remove date inputs if they haven't changed
            if (startDateInput && startDateInput.value === originalStartDate) {
                startDateInput.removeAttribute('name');
            }
            if (endDateInput && endDateInput.value === originalEndDate) {
                endDateInput.removeAttribute('name');
            }
        });
    }
});
