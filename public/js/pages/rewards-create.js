document.addEventListener('DOMContentLoaded', function() {
    // Image Upload Handling
    const imageUploadArea = document.getElementById('imageUploadArea');
    const imageInput = document.getElementById('image');
    const imagePreview = document.getElementById('imagePreview');
    const uploadPlaceholder = document.getElementById('uploadPlaceholder');

    // Click to upload
    imageUploadArea.addEventListener('click', () => imageInput.click());

    // File selection
    imageInput.addEventListener('change', function(e) {
        handleImageFile(e.target.files[0]);
    });

    function handleImageFile(file) {
        if (file) {
            if (!file.type.startsWith('image/')) {
                showToast(pageData.pleaseSelectImageFile, 'danger');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                showToast(pageData.fileSizeExceeds5mb, 'danger');
                return;
            }

            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.classList.remove('d-none');
                uploadPlaceholder.classList.add('d-none');
                imageUploadArea.style.borderStyle = 'solid';
                imageUploadArea.style.backgroundColor = 'rgba(46, 125, 50, 0.05)';
            };
            reader.readAsDataURL(file);
        }
    }

    // Drag and drop
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        imageUploadArea.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    ['dragenter', 'dragover'].forEach(eventName => {
        imageUploadArea.addEventListener(eventName, () => {
            imageUploadArea.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        imageUploadArea.addEventListener(eventName, () => {
            imageUploadArea.classList.remove('dragover');
        }, false);
    });

    imageUploadArea.addEventListener('drop', function(e) {
        const dt = e.dataTransfer;
        const files = dt.files;

        if (files.length > 0) {
            handleImageFile(files[0]);
        }
    });

    // Form submission
    const form = document.getElementById('rewardForm');
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Validate required fields
        const requiredFields = form.querySelectorAll('[required]');
        let isValid = true;

        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                isValid = false;
                field.classList.add('is-invalid');
            } else {
                field.classList.remove('is-invalid');
            }
        });

        if (!isValid) {
            showToast(pageData.pleaseFillAllRequiredFields, 'danger');
            return;
        }

        // Show loading overlay
        const loadingModal = new bootstrap.Modal(document.getElementById('loadingModal'));
        loadingModal.show();

        // Submit form
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            }
        })
        .then(response => {
            loadingModal.hide();
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Show success modal
                const successModal = new bootstrap.Modal(document.getElementById('successModal'));
                successModal.show();
            } else {
                showToast(data.message ? escapeHtml(data.message) : pageData.failedToCreateReward, 'danger');
            }
        })
        .catch(error => {
            loadingModal.hide();
            console.error('Error:', error);
            showToast(pageData.errorOccurred, 'danger');
        });
    });

    // Status select styling
    const statusSelect = document.getElementById('status');
    statusSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const color = selectedOption.dataset.color;
        if (color) {
            this.style.borderLeft = `4px solid var(--bs-${color})`;
        }
    });

    // Initialize status select if value exists
    if (statusSelect.value) {
        statusSelect.dispatchEvent(new Event('change'));
    }

    // Reset form function
    window.resetForm = function() {
        document.getElementById('rewardForm').reset();
        imagePreview.classList.add('d-none');
        uploadPlaceholder.classList.remove('d-none');
        imageUploadArea.style.borderStyle = 'dashed';
        imageUploadArea.style.backgroundColor = '';

        const successModal = bootstrap.Modal.getInstance(document.getElementById('successModal'));
        if (successModal) {
            successModal.hide();
        }

        // Focus on first field
        document.getElementById('name').focus();
    };

    // Toast notification function
    function showToast(message, type = 'success') {
        const container = document.createElement('div');
        container.className = 'toast-container position-fixed top-0 end-0 p-4';
        container.style.zIndex = '1080';

        const toast = document.createElement('div');
        toast.className = `toast border-0 shadow-lg rounded-3 bg-${type} text-white`;
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.setAttribute('aria-atomic', 'true');

        toast.innerHTML = `
            <div class="toast-body">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'} fa-lg"></i>
                    <span>${message}</span>
                </div>
            </div>
        `;

        container.appendChild(toast);
        document.body.appendChild(container);

        const bsToast = new bootstrap.Toast(toast, { delay: 3000 });
        bsToast.show();

        toast.addEventListener('hidden.bs.toast', () => {
            container.remove();
        });
    }

    // Auto-calculate points based on name length (example feature)
    const nameInput = document.getElementById('name');
    const pointsInput = document.getElementById('points');

    nameInput.addEventListener('input', function() {
        if (!pointsInput.value) {
            // Example: Calculate points based on name length (customize as needed)
            const calculatedPoints = Math.min(1000, Math.max(10, this.value.length * 10));
            pointsInput.value = calculatedPoints;
        }
    });
});
