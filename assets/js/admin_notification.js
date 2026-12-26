
document.addEventListener('DOMContentLoaded', function () {

    const notificationButton = document.getElementById('notificationButton');
    const notificationDropdown = document.getElementById('notificationDropdown');
    const notificationList = document.getElementById('notificationList');
    const notificationCount = document.getElementById('notificationCount');
    const deleteAllButton = document.getElementById('deleteAllNotifications');

    // IMPORTANT: This filename must match admin_notification.php.
    const API_URL = '/event-registration-system/admin/admin_notification.php';

    // Check that the dashboard notification elements exist.
    if (
        !notificationButton ||
        !notificationDropdown ||
        !notificationList ||
        !notificationCount ||
        !deleteAllButton
    ) {
        console.error('EventIQ notification elements are missing from the dashboard.');
        return;
    }

    // =====================================
    // GET CSRF TOKEN
    // =====================================

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.content || '';
    }

    // =====================================
    // ESCAPE HTML
    // =====================================

    function escapeHTML(value) {
        const element = document.createElement('div');
        element.textContent = value ?? '';
        return element.innerHTML;
    }

    // =====================================
    // UPDATE NOTIFICATION COUNT
    // =====================================

    function updateNotificationCount(count) {

        count = Number(count) || 0;

        if (count > 0) {
            notificationCount.textContent = count > 99 ? '99+' : count;
            notificationCount.style.display = 'inline-block';
        } else {
            notificationCount.style.display = 'none';
        }
    }

    // =====================================
    // LOAD NOTIFICATIONS
    // =====================================

    async function loadNotifications() {

        try {

            const response = await fetch(API_URL + '?action=list', {
                method: 'GET',
                cache: 'no-store',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'Unable to load notifications.'
                );
            }

            const notifications = result.data?.notifications || [];
            const unreadCount = result.data?.unread_count || 0;

            updateNotificationCount(unreadCount);

            // NO NOTIFICATIONS
            if (notifications.length === 0) {

                notificationList.innerHTML = `
                    <p class="notification-loading">
                        No notifications available.
                    </p>
                `;

                return;
            }

            // DISPLAY NOTIFICATIONS
            notificationList.innerHTML = notifications.map(function (item) {

                const notificationId = Number(item.notification_id);

                const title = escapeHTML(item.title);
                const message = escapeHTML(item.message);
                const isUnread = Number(item.is_read) === 0;

                const date = new Date(
                    String(item.created_at).replace(' ', 'T')
                );

                const formattedDate = isNaN(date.getTime())
                    ? escapeHTML(item.created_at)
                    : date.toLocaleString();

                return `
                    <div class="notification-item ${isUnread ? 'unread' : ''}"
                         data-id="${notificationId}">

                        <div class="notification-item-content">

                            <div class="notification-item-heading">
                                <strong>${title}</strong>

                                ${isUnread
                                    ? '<span class="notification-dot"></span>'
                                    : ''
                                }
                            </div>

                            <p>${message}</p>

                            <small>${formattedDate}</small>

                        </div>

                        <button
                            type="button"
                            class="delete-notification"
                            data-id="${notificationId}"
                            aria-label="Delete notification"
                            title="Delete notification">

                            <i class="bi bi-trash"></i>

                        </button>

                    </div>
                `;

            }).join('');

        } catch (error) {

            console.error('EventIQ Notification Error:', error);

            notificationList.innerHTML = `
                <p class="notification-loading">
                    Unable to load notifications.
                </p>
            `;
        }
    }

    // =====================================
    // SEND NOTIFICATION ACTION
    // =====================================

    async function sendAction(action, notificationId = null) {

        const csrfToken = getCsrfToken();

        if (!csrfToken) {
            throw new Error('Security token is missing. Please refresh the dashboard.');
        }

        const formData = new FormData();

        formData.append('action', action);
        formData.append('csrf_token', csrfToken);

        if (notificationId !== null) {
            formData.append('notification_id', notificationId);
        }

        const response = await fetch(API_URL, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        });

        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(
                result.message || 'Unable to complete notification action.'
            );
        }

        return result;
    }

    // =====================================
    // OPEN AND CLOSE DROPDOWN
    // =====================================

    notificationButton.addEventListener('click', function () {

        const isVisible =
            notificationDropdown.style.display !== 'none';

        notificationDropdown.style.display =
            isVisible ? 'none' : 'block';

        notificationButton.setAttribute(
            'aria-expanded',
            isVisible ? 'false' : 'true'
        );

        if (!isVisible) {
            loadNotifications();
        }
    });

    // =====================================
    // DELETE INDIVIDUAL NOTIFICATION
    // =====================================

    notificationList.addEventListener('click', async function (event) {

        const deleteButton = event.target.closest('.delete-notification');

        if (!deleteButton) {
            return;
        }

        const notificationId = deleteButton.dataset.id;

        if (!confirm('Are you sure you want to delete this notification?')) {
            return;
        }

        try {

            await sendAction('delete', notificationId);
            await loadNotifications();

        } catch (error) {

            console.error(error);
            alert(error.message);
        }
    });

    // =====================================
    // CLEAR ALL NOTIFICATIONS
    // =====================================

    deleteAllButton.addEventListener('click', async function () {

        if (!confirm('Are you sure you want to clear all notifications?')) {
            return;
        }

        try {

            await sendAction('delete_all');
            await loadNotifications();

        } catch (error) {

            console.error(error);
            alert(error.message);
        }
    });

    // =====================================
    // INITIAL LOAD
    // =====================================

    loadNotifications();

    // =====================================
    // AUTOMATIC REFRESH EVERY 10 SECONDS
    // =====================================

    setInterval(function () {
        loadNotifications();
    }, 10000);

});
