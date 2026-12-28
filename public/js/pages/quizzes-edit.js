document.addEventListener('DOMContentLoaded', function() {
    const originalDate = pageData.originalDate;

    const form = document.querySelector('form[action="' + pageData.quizzesUpdateUrl + '"]');

    if (form) {
        form.addEventListener('submit', function(e) {
            const dateInput = document.querySelector('input[name="date"]');

            console.log('Original Date:', originalDate);
            console.log('Current Date:', dateInput ? dateInput.value : 'not found');

            // Remove date input if it hasn't changed
            if (dateInput && dateInput.value === originalDate) {
                console.log('Removing date from submission');
                dateInput.removeAttribute('name');
            }
        });
    }
});
