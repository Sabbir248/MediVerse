/**
 * This script contains all JavaScript functionalities for the admin panels.
 */
document.addEventListener('DOMContentLoaded', () => {

    // --- Profile Dropdown Logic for ALL Admin Panels ---
    const profileDropdowns = document.querySelectorAll('.profile-dropdown');
    
    profileDropdowns.forEach(dropdown => {
        const profileIcon = dropdown.querySelector('.profile-icon');
        const dropdownContent = dropdown.querySelector('.dropdown-content');

        if(profileIcon && dropdownContent) {
            profileIcon.addEventListener('click', function(event) {
                event.stopPropagation(); // Prevents the window click event from closing it immediately
                
                // Close any other open dropdowns before toggling the current one
                document.querySelectorAll('.dropdown-content.show').forEach(openDropdown => {
                    if (openDropdown !== dropdownContent) {
                        openDropdown.classList.remove('show');
                    }
                });

                // Toggle the 'show' class to display or hide the dropdown
                dropdownContent.classList.toggle('show');
            });
        }
    });

    // Add a single global event listener to close dropdowns when clicking outside
    window.addEventListener('click', function(event) {
        // If the click is not on a profile icon...
        if (!event.target.closest('.profile-icon')) {
            // ...then hide any dropdown that is currently shown.
            document.querySelectorAll('.dropdown-content.show').forEach(openDropdown => {
                openDropdown.classList.remove('show');
            });
        }
    });

}); // End of DOMContentLoaded
