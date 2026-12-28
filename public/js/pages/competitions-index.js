// AJAX Setup
$.ajaxSetup({
    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
});

// Status Change
$('.status-form').on('submit', function(e) {
    e.preventDefault();
    const form = $(this);
    const id = form.data('id');
    // The same competition has a desktop and a mobile button.
    const buttons = $(`.status-form[data-id="${id}"] button`);
    if (buttons.prop('disabled')) return;
    buttons.prop('disabled', true).attr('aria-busy', 'true')
        .prepend('<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>');

    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: { _method: 'PUT' },
        success: (response) => {
            buttons.text(response.competition).removeClass().addClass(`btn btn-sm ${response.status_class}`);
        },
        error: (xhr) => alert(xhr.responseJSON?.message || pageData.errorUpdatingStatus),
        complete: () => {
            buttons.prop('disabled', false).removeAttr('aria-busy').find('.spinner-border').remove();
        }
    });
});

// Upload Modal
let currentCompetitionId = null;
function openUploadModal(id, name) {
    currentCompetitionId = id;
    $('#competitionName').text(name);
    $('#uploadQuizzesModal').modal('show');
}

function openCloneModal(competitionId, competitionName) {
    document.getElementById('cloneCompetitionName').textContent = competitionName;
    document.getElementById('cloneCompetitionForm').action = `/admin/competitions/${competitionId}/clone`;
    const modal = new bootstrap.Modal(document.getElementById('cloneCompetitionModal'));
    modal.show();
}

// Handle Upload
$('#uploadQuizzesForm').on('submit', function(e) {
    e.preventDefault();
    if (!currentCompetitionId) return;

    const formData = new FormData(this);
    const submitBtn = $(this).find('button[type="submit"]');
    const originalHtml = submitBtn.html();

    submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-2"></i>' + pageData.uploading + '...');

    $.ajax({
        url: `/admin/competitions/${currentCompetitionId}/upload-quizzes`,
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        success: () => {
            $('#uploadQuizzesModal').modal('hide');
            location.reload();
        },
        error: (xhr) => {
            alert(xhr.responseJSON?.message || pageData.uploadError);
            submitBtn.prop('disabled', false).html(originalHtml);
        }
    });
});
