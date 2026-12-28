$(document).ready(function() {
    // Load family members
    $('#loadFamilyBtn').click(function() {
        const familyCode = $('#family_code').val();
        if (!familyCode) {
            alert(pageData.pleaseEnterFamilyCode);
            return;
        }

        $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> ' + pageData.loading);

        $.ajax({
            url: pageData.pointTransfersGetFamilyMembersUrl,
            method: 'POST',
            data: {
                family_code: familyCode,
                _token: pageData.csrfToken
            },
            success: function(response) {
                if (response.success) {
                    updateMemberDropdowns(response.members);
                    $('#familyMembersSection').slideDown();
                } else {
                    alert(response.message || pageData.errorLoadingMembers);
                }
            },
            error: function(xhr) {
                alert(xhr.responseJSON?.message || pageData.errorLoadingMembers);
            },
            complete: function() {
                $('#loadFamilyBtn').prop('disabled', false).html('<i class="fas fa-sync"></i> ' + pageData.loadMembers);
            }
        });
    });

    // Update dropdowns with family members
    function updateMemberDropdowns(members) {
        const senderSelect = $('#sender_id');
        const receiverSelect = $('#receiver_id');

        senderSelect.empty().append(new Option(pageData.selectSender, ''));
        receiverSelect.empty().append(new Option(pageData.selectReceiver, ''));

        members.forEach(member => {
            // new Option() treats the name as text, never as markup.
            const label = `${member.name} (${member.membership_code}) - ${member.points} ${pageData.points}`;
            [senderSelect, receiverSelect].forEach(select => {
                const option = new Option(label, member.id);
                option.setAttribute('data-points', member.points);
                select.append(option);
            });
        });
    }

    // Show sender balance
    $('#sender_id').change(function() {
        const points = $(this).find(':selected').data('points');
        if (points !== undefined) {
            $('#senderBalance').html(`<span class="badge bg-info">${pageData.available}: ${points} ${pageData.points}</span>`);
        }
        validateTransfer();
    });

    // Show receiver balance
    $('#receiver_id').change(function() {
        const points = $(this).find(':selected').data('points');
        if (points !== undefined) {
            $('#receiverBalance').html(`<span class="badge bg-info">${pageData.current}: ${points} ${pageData.points}</span>`);
        }
        validateTransfer();
    });

    // Validate points input
    $('#points').on('input', function() {
        validateTransfer();
    });

    // Real-time validation
    function validateTransfer() {
        const senderId = $('#sender_id').val();
        const receiverId = $('#receiver_id').val();
        const points = parseInt($('#points').val());

        if (!senderId || !receiverId || !points) {
            return;
        }

        const summary = $('#validationSummary');
        summary.removeClass('alert-success alert-danger').addClass('alert-info')
               .html('<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> ' + pageData.loadingHtml)
               .show();

        $.ajax({
            url: pageData.pointTransfersValidateUrl,
            method: 'POST',
            data: {
                sender_id: senderId,
                receiver_id: receiverId,
                points: points,
                _token: pageData.csrfToken
            },
            success: function(response) {
                if (response.valid) {
                    summary.removeClass('alert-info alert-danger').addClass('alert-success')
                           .html('<i class="fas fa-check-circle"></i> ' + pageData.transferValid)
                           .slideDown();
                    $('#submitBtn').prop('disabled', false);
                } else {
                    summary.removeClass('alert-info alert-success').addClass('alert-danger')
                           .html('<i class="fas fa-exclamation-circle"></i> ' + Object.values(response.errors).flat().map(window.escapeHtml).join('<br>'))
                           .slideDown();
                    $('#submitBtn').prop('disabled', true);
                }
            },
            error: function(xhr) {
                summary.removeClass('alert-info alert-success').addClass('alert-danger')
                       .text(xhr.responseJSON?.message || pageData.errorOccurred)
                       .slideDown();
                // The server validates again on submit.
                $('#submitBtn').prop('disabled', false);
            }
        });
    }
});
