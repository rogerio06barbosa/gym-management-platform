(function () {
  const apiBase = document.querySelector('meta[name="api-base"]')?.content ?? '../php/';

  async function refreshSchedule() {
    const params = new URLSearchParams(window.location.search);
    try {
      const res  = await fetch(apiBase + 'api_schedule.php?' + params.toString());
      const data = await res.json();
      if (!data.classes) return;

      data.classes.forEach(cls => {
        const card = document.querySelector(`[data-class-id="${cls.id}"]`);
        if (!card) return;

        const cap = card.querySelector('.class-card__capacity');
        if (cap) cap.textContent = cls.enrolled + ' / ' + cls.capacity + ' spots';

        const enroll = card.querySelector('.btn-enroll-form button');
        if (enroll && cls.enrolled >= cls.capacity && !enroll.disabled) {
          enroll.textContent = 'Sold out';
          enroll.disabled = true;
        }
      });
    } catch (err) {
    }
  }

  if (document.querySelector('.classes-grid')) {
    setInterval(refreshSchedule, 60000);
  }
})();