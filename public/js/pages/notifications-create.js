document.addEventListener('DOMContentLoaded', function() {
    const targetTypeHidden = document.getElementById('target_type_hidden');
    // The service choice is only on the page when there are services.
    const types = ['user', 'group', 'service'].filter(type => document.getElementById(type));

    function toggleSelect() {
        const chosen = types.find(type => document.getElementById(type).checked) || 'user';

        ['user', 'group', 'service'].forEach(type => {
            const box = document.getElementById(type + '-select');
            box.style.display = type === chosen ? 'block' : 'none';
            box.querySelector('select').toggleAttribute('required', type === chosen);
        });
        targetTypeHidden.value = chosen;
    }

    // Set initial state based on old input or default
    const oldTargetType = pageData.oldTargetType;
    document.getElementById(types.includes(oldTargetType) ? oldTargetType : 'user').checked = true;
    toggleSelect();

    types.forEach(type => document.getElementById(type).addEventListener('change', toggleSelect));
});
