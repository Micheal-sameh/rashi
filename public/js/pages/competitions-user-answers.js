document.addEventListener('DOMContentLoaded', function() {
    const groupSelect = document.getElementById('group_id');
    const userSelect = document.getElementById('user_ids');
    const allOptions = Array.from(userSelect.options);

    const serviceSelect = document.getElementById('service_id');

    // Show the users in the chosen group and service.
    function filterUsers() {
        const matches = (option, key, id) => !id || JSON.parse(option.dataset[key] || '[]').includes(parseInt(id));

        userSelect.innerHTML = '';
        allOptions.forEach(option => {
            if (matches(option, 'groups', groupSelect.value) && matches(option, 'services', serviceSelect?.value)) {
                userSelect.appendChild(option.cloneNode(true));
            }
        });
    }

    groupSelect.addEventListener('change', filterUsers);
    serviceSelect?.addEventListener('change', filterUsers);
});
