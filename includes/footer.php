<?php
/**
 * Shared Footer Include
 * Closes the page layout and includes shared JavaScript
 */
?>
    <script>
        // Dropdown toggle for header 3-dot menu
        function toggleDropdown() {
            var menu = document.getElementById('headerDropdown');
            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            var dropdown = document.querySelector('.dropdown');
            var menu = document.getElementById('headerDropdown');
            if (dropdown && menu && !dropdown.contains(e.target)) {
                menu.style.display = 'none';
            }
        });
    </script>
</body>
</html>
