let questionIndex = 1;
const maxAnswers = 4;
const minAnswers = 2;

function addQuestion() {
    const section = document.getElementById('questions-section');
    const questionId = `question-${questionIndex}`;

    let answersHTML = '';
    for (let i = 1; i <= 2; i++) {
        answersHTML += `
        <div class="answer-row input-group mb-2">
            <div class="input-group-text">
                <input type="radio" name="questions[${questionIndex}][correct]" value="${i}" ${i === 1 ? 'checked' : ''} required>
            </div>
            <input type="text" name="questions[${questionIndex}][answers][${i}]" class="form-control answer-input" placeholder="${pageData.answer} ${i}" required>
        </div>
    `;
    }

    const questionHTML = `
    <div class="question card mb-4 rounded-4 shadow-soft" id="${questionId}">
        <div class="card-body">
            <h5 class="card-title mb-3">${pageData.question} ${questionIndex + 1}</h5>

            <input type="text" name="questions[${questionIndex}][question]"
                   class="form-control mb-3" placeholder="${pageData.enterQuestionText}" required>

            <x-form-field col="mb-3" label-class="form-label fw-bold" :label="__('messages.points')">
                <input type="number" name="questions[${questionIndex}][points]" class="form-control" min="1" required>
            </x-form-field>

            <x-form-field col="mb-2" label-class="form-label fw-bold">
                <x-slot:label>
                    ${pageData.answers}
                    <span class="badge bg-info ms-2">${pageData.min2Max4}</span>
                </x-slot>


            </x-form-field>

            <div class="answers-container" data-question-index="${questionIndex}">
                ${answersHTML}
            </div>

            <button type="button" class="btn btn-sm btn-outline-primary add-answer-btn mb-2" data-question-index="${questionIndex}">
                <i class="fa fa-plus me-1"></i> ${pageData.addAnswer}
            </button>

            <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="removeQuestion('${questionId}')">
                <i class="fa fa-trash me-1"></i> ${pageData.removeQuestion}
            </button>
        </div>
    </div>
`;

    section.insertAdjacentHTML('beforeend', questionHTML);
    questionIndex++;
}

function removeQuestion(id) {
    const section = document.getElementById('questions-section');
    const questionCount = section.querySelectorAll('.question').length;

    // Prevent removing the last question
    if (questionCount <= 1) {
        showWarning(pageData.atLeastOneQuestionRequired);
        return;
    }

    const questionDiv = document.getElementById(id);
    if (questionDiv) {
        questionDiv.remove();
    }
}

function showWarning(message) {
    document.getElementById('warningMessage').textContent = message;
    const modal = new bootstrap.Modal(document.getElementById('warningModal'));
    modal.show();
}

// Handle adding answers
document.addEventListener('click', function(e) {
    if (e.target.closest('.add-answer-btn')) {
        const btn = e.target.closest('.add-answer-btn');
        const questionIndex = btn.getAttribute('data-question-index');
        const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
        const currentCount = container.querySelectorAll('.answer-row').length;

        if (currentCount < maxAnswers) {
            const newIndex = currentCount + 1;
            const answerHTML = `
                <div class="answer-row input-group mb-2">
                    <div class="input-group-text">
                        <input type="radio" name="questions[${questionIndex}][correct]" value="${newIndex}" required>
                    </div>
                    <input type="text" name="questions[${questionIndex}][answers][${newIndex}]" class="form-control answer-input" placeholder="${pageData.answer} ${newIndex}" required>
                    <button type="button" class="btn btn-outline-danger btn-sm remove-answer-btn" aria-label="${pageData.removeAnswer}">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
            `;
            container.insertAdjacentHTML('beforeend', answerHTML);
            updateAddButtonState(questionIndex);
        }
    }

    // Handle removing answers
    if (e.target.closest('.remove-answer-btn')) {
        const row = e.target.closest('.answer-row');
        const container = row.closest('.answers-container');
        const questionIndex = container.getAttribute('data-question-index');
        const currentCount = container.querySelectorAll('.answer-row').length;

        if (currentCount > minAnswers) {
            row.remove();
            reindexAnswers(questionIndex);
            updateAddButtonState(questionIndex);
        }
    }
});

function reindexAnswers(questionIndex) {
    const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
    const rows = container.querySelectorAll('.answer-row');

    rows.forEach((row, index) => {
        const newIndex = index + 1;
        const input = row.querySelector('.answer-input');
        const radio = row.querySelector('input[type="radio"]');

        input.name = `questions[${questionIndex}][answers][${newIndex}]`;
        input.placeholder = `${pageData.answer} ${newIndex}`;
        radio.value = newIndex;

        // Remove existing remove buttons
        const existingBtn = row.querySelector('.remove-answer-btn');
        if (existingBtn) {
            existingBtn.remove();
        }

        // Add remove button only if more than minAnswers and not first 2
        if (rows.length > minAnswers && newIndex > minAnswers) {
            if (!row.querySelector('.remove-answer-btn')) {
                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.className = 'btn btn-outline-danger btn-sm remove-answer-btn';
                removeBtn.innerHTML = '<i class="fa fa-trash"></i>';
                removeBtn.setAttribute('aria-label', pageData.removeAnswer);
                row.appendChild(removeBtn);
            }
        }
    });
}

function updateAddButtonState(questionIndex) {
    const container = document.querySelector(`.answers-container[data-question-index="${questionIndex}"]`);
    const btn = document.querySelector(`.add-answer-btn[data-question-index="${questionIndex}"]`);
    const currentCount = container.querySelectorAll('.answer-row').length;

    if (currentCount >= maxAnswers) {
        btn.disabled = true;
        btn.classList.add('disabled');
    } else {
        btn.disabled = false;
        btn.classList.remove('disabled');
    }
}
