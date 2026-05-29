(function () {
  const bell      = document.getElementById('notif-bell');
  const badge     = document.getElementById('notif-badge');
  const dropdown  = document.getElementById('notif-dropdown');
  const list      = document.getElementById('notif-list');
  const markBtn   = document.getElementById('notif-mark-read');
  const csrfToken = window.CSRF_TOKEN ?? '';
  const apiBase   = window.API_BASE   ?? '../php/';

  if (!bell) return;

  function timeAgo(dateStr) {
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60)    return 'Just now';
    if (diff < 3600)  return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    return Math.floor(diff / 86400) + 'd ago';
  }

  function typeIcon(type) {
    const icons = { enrollment: '✅', cancellation: '❌', waitlist: '⏳', waitlist_promoted: '🎉', membership: '⭐', reminder: '🔔' };
    return icons[type] ?? '📢';
  }

  async function fetchNotifications() {
    try {
      const res  = await fetch(apiBase + 'api_notifications.php?action=list');
      const data = await res.json();
      if (data.unread > 0) {
        badge.textContent = data.unread > 9 ? '9+' : data.unread;
        badge.style.display = 'flex';
      } else {
        badge.style.display = 'none';
      }
      if (!data.notifications || data.notifications.length === 0) {
        list.innerHTML = '<li class="notif-empty">No notifications yet.</li>';
        return;
      }
      list.innerHTML = data.notifications.map(n => `
        <li class="notif-item ${n.is_read == 0 ? 'notif-unread' : ''}">
          <span class="notif-icon">${typeIcon(n.type)}</span>
          <div class="notif-body">
            <p class="notif-title">${n.title}</p>
            <p class="notif-msg">${n.message}</p>
            <span class="notif-time">${timeAgo(n.created_at)}</span>
          </div>
        </li>`).join('');
    } catch (err) {}
  }

  function positionDropdown() {
    if (window.innerWidth <= 480) return;
    if (window.innerWidth <= 768) {
      const rect = bell.getBoundingClientRect();
      dropdown.style.top  = (rect.bottom + 12) + 'px';
      dropdown.style.right = (window.innerWidth - rect.right) + 'px';
      dropdown.style.left  = 'auto';
    } else {
      dropdown.style.top = dropdown.style.right = dropdown.style.left = '';
    }
  }

  bell.addEventListener('click', e => {
    e.stopPropagation();
    const open = dropdown.classList.toggle('notif-open');
    if (open) { positionDropdown(); fetchNotifications(); }
  });

  document.addEventListener('click', () => dropdown.classList.remove('notif-open'));
  dropdown.addEventListener('click', e => e.stopPropagation());

  if (markBtn) {
    markBtn.addEventListener('click', async () => {
      await fetch(apiBase + 'api_notifications.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=mark_read&csrf_token=' + encodeURIComponent(csrfToken)
      });
      badge.style.display = 'none';
      document.querySelectorAll('.notif-unread').forEach(el => el.classList.remove('notif-unread'));
    });
  }

  fetchNotifications();
  setInterval(fetchNotifications, 30000);
})();