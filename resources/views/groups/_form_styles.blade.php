<style>
    /* User cards hover */
    .user-card:hover {
        background-color: var(--color-surface-container-high);
        cursor: pointer;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
    }

    /* Scrollbar styling */
    #usersList::-webkit-scrollbar {
        width: 6px;
    }

    #usersList::-webkit-scrollbar-thumb {
        background-color: rgba(0, 0, 0, 0.2);
        border-radius: 3px;
    }

    /* Mobile responsive */
    @media (max-width: 576px) {
        #usersList {
            max-height: 250px;
        }
    }
</style>
