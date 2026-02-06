/**
 * This script contains all JavaScript functionalities for the admin panels.
 */
// Global function to toggle profile dropdown
function toggleProfileDropdown(icon) {
    var dropdown = icon.nextElementSibling;
    dropdown.classList.toggle('show');
}

// Close dropdowns when clicking elsewhere
document.addEventListener('click', function(event) {
    var dropdowns = document.querySelectorAll('.dropdown-content');
    dropdowns.forEach(function(dropdown) {
        var profileDropdown = dropdown.parentElement;
        // Don't close if clicking on the dropdown content, profile icon, or its parent
        if (dropdown.classList.contains('show') && 
            !dropdown.contains(event.target) && 
            !profileDropdown.contains(event.target)) {
            dropdown.classList.remove('show');
        }
    });
});

document.addEventListener('DOMContentLoaded', () => {

    // --- Mobile Menu Toggle ---
    const mobileMenuToggle = document.querySelector('.mobile-menu-toggle');
    const adminSidebar = document.querySelector('.admin-sidebar');
    
    if (mobileMenuToggle && adminSidebar) {
        mobileMenuToggle.onclick = function() {
            adminSidebar.classList.toggle('mobile-open');
            mobileMenuToggle.classList.toggle('active');
        };
    }

    // --- Searchable Test Dropdown Logic ---
    const testInput = document.getElementById('test_input');
    const testHidden = document.getElementById('test_id_hidden');
    const testList = document.getElementById('test_list');

    if (testInput && testHidden && testList) {
        testInput.addEventListener('input', function() {
            const value = this.value;
            const options = testList.querySelectorAll('option');
            let found = false;
            options.forEach(option => {
                if (option.value === value) {
                    testHidden.value = option.getAttribute('data-id');
                    found = true;
                }
            });
            if (!found) {
                testHidden.value = '';
            }
        });
    }

    // --- Responsive Table Scroll for Small Screens ---
    const dataTables = document.querySelectorAll('.data-table');
    dataTables.forEach(table => {
        const wrapper = document.createElement('div');
        wrapper.className = 'table-responsive';
        table.parentNode.insertBefore(wrapper, table);
        wrapper.appendChild(table);
        wrapper.style.overflowX = 'auto';
        wrapper.style.width = '100%';
    });

});
