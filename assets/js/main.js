document.addEventListener('DOMContentLoaded', () => {
    const toggleButton = document.getElementById('themeToggle');
    const themeIcon = document.getElementById('themeIcon');
    const htmlElement = document.documentElement;

    // 1. Sync Initial Icon State
    // The class 'dark-mode' might already be there from the head script
    if (htmlElement.classList.contains('dark-mode')) {
        updateIcon(true);
    }

    // 2. Toggle Button Event Listener
    if (toggleButton) {
        toggleButton.addEventListener('click', () => {
            if (htmlElement.classList.contains('dark-mode')) {
                disableDarkMode();
            } else {
                enableDarkMode();
            }
        });
    }

    function enableDarkMode() {
        htmlElement.classList.add('dark-mode');
        htmlElement.setAttribute('data-bs-theme', 'dark');
        localStorage.setItem('theme', 'dark');
        updateIcon(true);
    }

    function disableDarkMode() {
        htmlElement.classList.remove('dark-mode');
        htmlElement.setAttribute('data-bs-theme', 'light');
        localStorage.setItem('theme', 'light');
        updateIcon(false);
    }

    function updateIcon(isDark) {
        if (!themeIcon) return;
        if (isDark) {
            themeIcon.classList.remove('bi-moon-fill');
            themeIcon.classList.add('bi-sun-fill');
        } else {
            themeIcon.classList.remove('bi-sun-fill');
            themeIcon.classList.add('bi-moon-fill');
        }
    }


    // --- Notification System ---
    const notificationBadge = document.getElementById('notificationBadge');
    const notificationList = document.getElementById('notificationList');

    if (notificationBadge && notificationList) {
        setInterval(fetchNotifications, 5000); // Poll every 5 seconds
        fetchNotifications(); // Initial fetch
    }

    function fetchNotifications() {
        // Adjust path if needed. Assuming main.js is in assets/js/, api is at ../../api/
        // Since main.js is included in pages like pages/admin/dashboard.php, relative path depends on the page
        // Use absolute path from root if possible or use a base_url variable.
        // For now, let's try a path relative from the root, assuming <base> tag or handle with simple absolute path logic.

        // Better approach: use correct relative path. 
        // /performans_proje/api/get_notifications.php seems safe for XAMPP htdocs root
        const apiUrl = '/performans_proje/api/get_notifications.php';

        fetch(apiUrl)
            .then(response => {
                if (response.status === 403) throw new Error('Unauthorized');
                return response.json();
            })
            .then(data => {
                updateNotificationUI(data);
            })
            .catch(error => console.error('Notification Error:', error));
    }

    function updateNotificationUI(data) {
        // Update Badge
        if (data.unread_count > 0) {
            notificationBadge.textContent = data.unread_count;
            notificationBadge.style.display = 'inline-block';
        } else {
            notificationBadge.style.display = 'none';
        }

        // Update List
        notificationList.innerHTML = '<li class="dropdown-header">Notifications</li><li><hr class="dropdown-divider"></li>';

        if (data.notifications.length === 0) {
            notificationList.innerHTML += '<li class="text-center p-2 text-muted">No new notifications</li>';
        } else {
            data.notifications.forEach(notif => {
                const itemClass = notif.is_read == 0 ? 'bg-light fw-bold' : '';
                const item = document.createElement('li');
                item.innerHTML = `
                    <div class="dropdown-item ${itemClass} d-flex justify-content-between align-items-center p-2">
                        <a href="#" class="text-decoration-none text-dark flex-grow-1" onclick="markAsRead(${notif.id}, '${notif.link}')">
                            <small class="text-muted d-block" style="font-size: 0.7rem;">${new Date(notif.created_at).toLocaleString()}</small>
                            ${notif.message}
                        </a>
                        <div class="d-flex align-items-center ms-2">
                             ${notif.is_read == 0 ? '<span class="badge bg-primary rounded-pill me-2">New</span>' : ''}
                            <button class="btn btn-sm btn-link text-danger p-0" onclick="deleteNotification(event, ${notif.id})" title="Clear">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                    </div>
                `;
                notificationList.appendChild(item);
            });
            // Add Clear All Link
            notificationList.innerHTML += `
                <li><hr class="dropdown-divider"></li>
                <li class="text-center p-1">
                    <a href="#" class="text-danger small text-decoration-none" onclick="deleteAllNotifications(event)">Clear All Notifications</a>
                </li>
            `;
        }
    }

    // Expose functions to global scope
    window.markAsRead = function (id, link) {
        fetch('/performans_proje/api/mark_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        }).then(() => {
            window.location.href = link;
        });
    };

    window.deleteNotification = function (event, id) {
        event.stopPropagation(); // Prevent dropdown from closing or navigation
        if (!confirm('Clear this notification?')) return;

        fetch('/performans_proje/api/delete_notification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        }).then(() => {
            fetchNotifications(); // Refresh list
        });
    };

    window.deleteAllNotifications = function (event) {
        event.stopPropagation();
        if (!confirm('Clear all notifications?')) return;

        fetch('/performans_proje/api/delete_notification.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ delete_all: true })
        }).then(() => {
            fetchNotifications(); // Refresh list
        });
    };

    // Expose markAsRead to global scope to be callable from HTML onclick
    window.markAsRead = function (id, link) {
        fetch('/performans_proje/api/mark_read.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id })
        }).then(() => {
            window.location.href = link;
        });
    };
});
