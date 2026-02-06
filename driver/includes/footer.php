    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-copyright">
            <p>&copy; 2026 MediVerse. সর্বস্বত্ব সংরক্ষিত।</p>
        </div>
    </footer>
    
    <style>
        /* Footer Styles */
        .footer {
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: white;
            margin-top: auto;
            padding: 20px;
            text-align: center;
        }
        .footer-copyright p {
            font-size: 14px;
            opacity: 0.8;
            margin: 0;
        }
    </style>
    
    <script>
        // Profile dropdown toggle
        function toggleDropdown() {
            document.getElementById('profileDropdown').classList.toggle('show');
            const notifMenu = document.getElementById('notificationMenu');
            if (notifMenu) notifMenu.classList.remove('show');
        }
        
        // Notification dropdown toggle
        function toggleNotifications() {
            document.getElementById('notificationMenu').classList.toggle('show');
            const profileMenu = document.getElementById('profileDropdown');
            if (profileMenu) profileMenu.classList.remove('show');
        }
        
        // Mark notification as read
        function markAsRead(notifId, element) {
            fetch('../ajax_handler.php?action=mark_notification_read', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'notification_id=' + notifId
            }).then(response => response.json())
            .then(data => {
                if (data.success) {
                    element.classList.remove('unread');
                    const badge = document.querySelector('.notification-badge');
                    if (badge) {
                        let count = parseInt(badge.textContent) - 1;
                        if (count <= 0) {
                            badge.remove();
                        } else {
                            badge.textContent = count;
                        }
                    }
                }
            });
        }
        
        // Close dropdowns when clicking outside
        window.addEventListener('click', function(e) {
            if (!e.target.closest('.profile-dropdown')) {
                const profileMenu = document.getElementById('profileDropdown');
                if (profileMenu) profileMenu.classList.remove('show');
            }
            if (!e.target.closest('.notification-dropdown')) {
                const notifMenu = document.getElementById('notificationMenu');
                if (notifMenu) notifMenu.classList.remove('show');
            }
        });
    </script>
</body>
</html>
