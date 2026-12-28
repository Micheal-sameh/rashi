const selectQuizText = pageData.selectQuiz;

const competitionSelect = document.getElementById('competition');
const quizSelect = document.getElementById('quiz');
const createButtonWrapper = document.getElementById('createButtonWrapper');
const createQuestionLink = document.getElementById('createQuestionLink');

// Redirect to questions index when competition changes
competitionSelect.addEventListener('change', function() {
    const competitionId = this.value;
    if (competitionId) {
        const query = new URLSearchParams();
        query.set('competition_id', competitionId);
        window.location.href = `/admin/questions?${query.toString()}`;
    } else {
        quizSelect.innerHTML = `<option value="">${selectQuizText}</option>`;
        createButtonWrapper.style.display = 'none';
    }
});

// Populate quizzes dropdown and restore quiz if selected
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const competitionId = params.get('competition_id');
    const selectedQuizId = params.get('quiz_id');

    if (competitionId) {
        quizSelect.disabled = true;
        fetch(`/admin/quizzes/dropdown/${competitionId}`)
            .then(response => {
                if (!response.ok) throw new Error(response.status);
                return response.json();
            })
            .then(data => {
                quizSelect.innerHTML = `<option value="">${selectQuizText}</option>`;
                data.forEach(quiz => {
                    const option = document.createElement('option');
                    option.value = quiz.id;
                    option.text = quiz.name;
                    quizSelect.appendChild(option);
                });

                if (selectedQuizId) {
                    quizSelect.value = selectedQuizId;
                    createQuestionLink.href = `/admin/questions/create?quiz_id=${selectedQuizId}`;
                    createButtonWrapper.style.display = 'block';
                }
            })
            .catch(error => {
                console.error(error);
                alert(pageData.errorLoadingData);
            })
            .finally(() => {
                quizSelect.disabled = false;
            });
    }
});

quizSelect.addEventListener('change', function() {
    const quizId = this.value;
    const competitionId = competitionSelect.value;

    const query = new URLSearchParams();
    if (quizId) query.set('quiz_id', quizId);
    if (competitionId) query.set('competition_id', competitionId);

    window.location.href = `/admin/questions?${query.toString()}`;
});

// Archive filter functionality
const archiveFilter = document.getElementById('archiveFilter');
archiveFilter.addEventListener('change', function() {
    const competitionId = competitionSelect.value;
    const quizId = quizSelect.value;
    const isArchived = this.checked ? '1' : '0';

    const query = new URLSearchParams();
    if (competitionId) query.set('competition_id', competitionId);
    if (quizId) query.set('quiz_id', quizId);
    if (this.checked) query.set('archive', isArchived);

    window.location.href = `/admin/questions?${query.toString()}`;
});
