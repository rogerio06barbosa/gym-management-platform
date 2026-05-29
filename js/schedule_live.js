(function () {
  const apiBase = window.API_BASE ?? '../api/';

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

        if (cls.enrolled >= cls.capacity) {
          card.querySelector('.class-card__capacity')?.classList.add('capacity-full');
          const enrollBtn = card.querySelector('form:has([name="action"][value="enroll"]) button[type="submit"]');
          if (enrollBtn && !enrollBtn.disabled) {
            enrollBtn.textContent = 'Sold out';
            enrollBtn.disabled = true;
          }
        }
      });
    } catch (err) {
    }
  }

  if (document.querySelector('.classes-grid')) {
    setInterval(refreshSchedule, 30000);
  }
})();