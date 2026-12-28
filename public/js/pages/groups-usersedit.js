function searchUsers() {
    const filter = document.getElementById('search').value.toLowerCase();
    const userCards = document.querySelectorAll('#usersList .user-card');

    userCards.forEach(card => {
        const label = card.querySelector('label').textContent.toLowerCase();
        card.style.display = label.includes(filter) ? '' : 'none';
    });
}
