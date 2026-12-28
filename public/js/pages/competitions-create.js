// Wrap everything in try-catch to prevent white screen errors
(function() {
    'use strict';

    // Image Preview
    window.previewImage = function(event) {
        try {
            const file = event.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('preview');
                    const imagePreview = document.getElementById('imagePreview');
                    if (preview && imagePreview) {
                        preview.src = e.target.result;
                        imagePreview.style.display = 'block';
                    }
                }
                reader.onerror = function() {
                    console.error('Error reading file');
                }
                reader.readAsDataURL(file);
            }
        } catch (error) {
            console.error('Image preview error:', error);
        }
    }

    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
        try {
            // Prevent event propagation issues with group checkboxes
            const groupLabels = document.querySelectorAll('.group-label');
            groupLabels.forEach(label => {
                label.addEventListener('click', function(e) {
                    // Prevent any potential bubbling issues
                    e.stopPropagation();
                });
            });

            // Prevent scroll issues when checking boxes at bottom
            const groupsContainer = document.getElementById('groupsContainer');
            if (groupsContainer) {
                groupsContainer.addEventListener('click', function(e) {
                    // Prevent container click from interfering
                    if (e.target === this) {
                        e.stopPropagation();
                    }
                });
            }

            // Form Validation
            const competitionForm = document.getElementById('competitionForm');
            if (competitionForm) {
                competitionForm.addEventListener('submit', function(e) {
                    try {
                        const startDateInput = document.getElementById('start_at');
                        const endDateInput = document.getElementById('end_at');

                        if (startDateInput && endDateInput) {
                            const startDate = new Date(startDateInput.value);
                            const endDate = new Date(endDateInput.value);

                            if (endDate <= startDate) {
                                e.preventDefault();
                                alert(pageData.endDateMustBeAfterStart);
                                return false;
                            }
                        }

                        // Check if at least one group or service is selected
                        const checkedGroups = document.querySelectorAll('input[name="groups[]"]:checked, input[name="services[]"]:checked');
                        if (checkedGroups.length === 0) {
                            e.preventDefault();
                            alert(pageData.selectAtLeastOneGroup);
                            return false;
                        }
                    } catch (error) {
                        console.error('Form validation error:', error);
                        e.preventDefault();
                        return false;
                    }
                });
            }
        } catch (error) {
            console.error('Initialization error:', error);
        }
    });
})();
