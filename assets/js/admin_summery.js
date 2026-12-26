// 1. AUTO-SUBMIT EVENT FILTER
document.addEventListener('DOMContentLoaded', function() {
            const filterForm = document.querySelector('.filter-form');
            const eventSelect = document.querySelector('.filter-form select');
            if (filterForm && eventSelect) {
                eventSelect.addEventListener('change', function() {
                    filterForm.submit();
                });
            }
        });