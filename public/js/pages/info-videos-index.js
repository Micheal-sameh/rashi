document.addEventListener('DOMContentLoaded', function() {
    const tbody = document.getElementById('sortable-videos');
    if (tbody) {
        const sortable = new Sortable(tbody, {
            animation: 150,
            handle: '.sortable-item',
            onEnd: function(evt) {
                updateRanks();
            }
        });

        function updateRanks() {
            const ranks = {};
            document.querySelectorAll('.sortable-item').forEach((row, index) => {
                ranks[row.dataset.id] = index;
            });

            // Block further dragging until this order is saved.
            sortable.option('disabled', true);
            tbody.style.opacity = '0.5';
            fetch(pageData.infoVideosUpdateRankUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': pageData.csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ ranks: ranks })
            })
            .then(response => response.json().then(data => {
                if (!response.ok || !data.success) throw new Error(data.message);
            }))
            .catch(error => {
                console.error('Error updating ranks:', error);
                alert(error.message || pageData.errorOccurred);
            })
            .finally(() => {
                sortable.option('disabled', false);
                tbody.style.opacity = '';
            });
        }
    }
});
