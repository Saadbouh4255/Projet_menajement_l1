function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}

document.addEventListener('DOMContentLoaded', function() {
    var menuToggle = document.getElementById('menuToggle');
    if (menuToggle) {
        menuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
        });
    }

    document.addEventListener('click', function(e) {
        var sidebar = document.getElementById('sidebar');
        if (window.innerWidth <= 768 && sidebar && sidebar.classList.contains('open')) {
            if (!sidebar.contains(e.target) && e.target !== menuToggle) {
                sidebar.classList.remove('open');
            }
        }
    });

    var deleteForms = document.querySelectorAll('[data-confirm]');
    deleteForms.forEach(function(form) {
        form.addEventListener('submit', function(e) {
            if (!confirm(form.getAttribute('data-confirm') || 'Confirmer la suppression ?')) {
                e.preventDefault();
            }
        });
    });

    var deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!confirm(btn.getAttribute('data-confirm') || 'Confirmer la suppression ?')) {
                e.preventDefault();
                return false;
            }
        });
    });

    var searchInputs = document.querySelectorAll('.search-input');
    searchInputs.forEach(function(input) {
        input.addEventListener('keyup', function() {
            var query = this.value.toLowerCase();
            var targetTable = document.querySelector(this.getAttribute('data-table') || '.searchable-table');
            if (!targetTable) return;

            var rows = targetTable.querySelectorAll('tbody tr');
            rows.forEach(function(row) {
                var text = row.textContent.toLowerCase();
                row.style.display = text.indexOf(query) > -1 ? '' : 'none';
            });
        });
    });
});

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function showAlert(message, type) {
    type = type || 'success';
    var div = document.createElement('div');
    div.className = 'alert alert-' + type;
    div.textContent = message;
    var container = document.querySelector('.content-wrapper') || document.body;
    container.insertBefore(div, container.firstChild);
    setTimeout(function() { div.remove(); }, 5000);
}

function confirmAction(message) {
    return confirm(message || 'Êtes-vous sûr ?');
}
