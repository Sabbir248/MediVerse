        </main>
    </div>
    <script>
    function toggleProfileDropdown(element) {
        element.parentElement.querySelector('.dropdown-content').classList.toggle('show');
    }
    
    window.onclick = function(event) {
        if (!event.target.matches('.profile-icon') && !event.target.matches('.profile-icon-initial')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                var openDropdown = dropdowns[i];
                if (openDropdown.classList.contains('show')) {
                    openDropdown.classList.remove('show');
                }
            }
        }
    }
    </script>
</body>
</html>
