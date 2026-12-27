<script>
    let answerCount = {{ $initialAnswerCount }};
    const maxAnswers = 4;
    const minAnswers = 2;

    // Question type toggle
    document.querySelectorAll('input[name="question_type"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const textContainer = document.getElementById('text-question-container');
            const imageContainer = document.getElementById('image-question-container');
            const textInput = document.getElementById('question');
            const imageInput = document.getElementById('question_image');

            if (this.value === 'text') {
                textContainer.classList.remove('d-none');
                imageContainer.classList.add('d-none');
                textInput.required = true;
                imageInput.required = false;
            } else {
                textContainer.classList.add('d-none');
                imageContainer.classList.remove('d-none');
                textInput.required = false;
                imageInput.required = {{ $imageRequired ? 'true' : 'false' }};
            }
        });
    });

    // Image preview
    document.getElementById('question_image')?.addEventListener('change', function(e) {
        const preview = document.getElementById('image-preview');
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" alt="" class="img-thumbnail" style="max-width: 300px;">`;
            }
            reader.readAsDataURL(file);
        } else {
            preview.innerHTML = '';
        }
    });

    document.getElementById('addAnswerBtn').addEventListener('click', function() {
        if (answerCount < maxAnswers) {
            answerCount++;
            const container = document.getElementById('answersContainer');
            const newRow = document.createElement('div');
            newRow.className = 'answer-row row align-items-center mb-3';
            newRow.innerHTML = `
                <div class="col-7">
                    <input type="text" name="answers[${answerCount}]"
                        class="form-control answer-input"
                        placeholder="{{ __('messages.answer') }} ${answerCount}"
                        required>
                </div>
                <div class="col-3 text-end">
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="correct"
                            value="${answerCount}" required>
                        <label class="form-check-label fw-bold text-success">
                            <i class="fa fa-check-circle me-1"></i> {{ __('messages.correct') }}
                        </label>
                    </div>
                </div>
                <div class="col-2 text-end">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-answer" aria-label="{{ __('messages.remove_answer') }}">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
            `;
            container.appendChild(newRow);
            updateAddButtonState();
        }
    });

    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-answer')) {
            const row = e.target.closest('.answer-row');
            if (answerCount > minAnswers) {
                row.remove();
                answerCount--;
                reindexAnswers();
                updateAddButtonState();
            }
        }
    });

    function reindexAnswers() {
        const rows = document.querySelectorAll('.answer-row');
        rows.forEach((row, index) => {
            const newIndex = index + 1;
            const input = row.querySelector('.answer-input');
            const radio = row.querySelector('input[type=\"radio\"]');
            const placeholder = row.querySelector('.answer-input');

            input.name = `answers[${newIndex}]`;
            radio.value = newIndex;
            placeholder.placeholder = `{{ __('messages.answer') }} ${newIndex}`;
        });
    }

    function updateAddButtonState() {
        const btn = document.getElementById('addAnswerBtn');
        if (answerCount >= maxAnswers) {
            btn.disabled = true;
            btn.classList.add('disabled');
        } else {
            btn.disabled = false;
            btn.classList.remove('disabled');
        }
    }
    updateAddButtonState();
</script>
