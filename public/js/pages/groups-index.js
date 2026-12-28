document.addEventListener('DOMContentLoaded', function() {
    const groupNames = document.querySelectorAll('.group-name-clickable');

    groupNames.forEach(groupName => {
        groupName.style.cursor = 'pointer';
        groupName.addEventListener('mouseover', () => groupName.classList.add(
            'text-decoration-underline'));
        groupName.addEventListener('mouseout', () => groupName.classList.remove(
            'text-decoration-underline'));

        groupName.addEventListener('click', function() {
            const groupId = groupName.dataset.id;
            const groupNameText = groupName.dataset.name;

            const modal = new bootstrap.Modal(document.getElementById('editGroupModal'));
            document.getElementById('group_name').value = groupNameText;
            document.getElementById('editGroupForm').action = '/admin/groups/' + groupId;

            modal.show();
        });
    });
});
