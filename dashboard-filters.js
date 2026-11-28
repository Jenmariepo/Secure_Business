(() => {
  "use strict";

  const period = document.getElementById("dashboard-period");
  const category = document.getElementById("dashboard-category");
  const alerts = [...document.querySelectorAll("[data-dashboard-alert]")];
  const count = document.querySelector(".alert-counter");

  function applyDashboardFilters() {
    if (!period || !category) return;
    const days = Number(period.value || 30);
    const kind = category.value;
    let visible = 0;
    alerts.forEach((alert) => {
      const show = Number(alert.dataset.days) < days && (!kind || alert.dataset.category === kind);
      alert.hidden = !show;
      if (show) visible += 1;
    });
    if (count) count.textContent = String(visible);
  }

  period?.addEventListener("change", applyDashboardFilters);
  category?.addEventListener("change", applyDashboardFilters);
  applyDashboardFilters();
})();
