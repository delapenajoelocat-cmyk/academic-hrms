<?php
require_once __DIR__ . '/icons.php';
?>
<section class="analytics-panel card" aria-labelledby="analytics-title">
  <div class="analytics-toolbar">
    <div>
      <h2 id="analytics-title">Workforce analytics</h2>
      <p class="muted">Live data from employees, attendance, leave, and recruitment.</p>
    </div>
    <button class="btn btn-secondary" type="button" id="refreshAnalytics" title="Refresh analytics">
      <?= icon('refresh', 18) ?> Refresh
    </button>
  </div>

  <div class="stats-grid analytics-kpis" id="analyticsKpis" aria-live="polite">
    <div class="metric-card"><span>Active employees</span><strong data-kpi="employees">—</strong></div>
    <div class="metric-card"><span>Present today</span><strong data-kpi="presentToday">—</strong></div>
    <div class="metric-card"><span>On leave today</span><strong data-kpi="onLeaveToday">—</strong></div>
    <div class="metric-card"><span>Hired applications</span><strong data-kpi="hired">—</strong></div><div class="metric-card"><span>High workload</span><strong data-kpi="highWorkload">—</strong></div><div class="metric-card"><span>Credentials due</span><strong data-kpi="expiringCredentials">—</strong></div>
  </div>

  <div class="dashboard-grid">
    <div class="card">
      <h3>Hiring trend</h3>
      <div class="analytics-chart" id="hiringChart" aria-label="Hiring trend chart"></div>
    </div>
    <div class="card">
      <h3>Employees by department</h3>
      <div class="analytics-chart" id="departmentChart" aria-label="Employees by department chart"></div>
    </div>
  </div>
  <p class="muted" id="analyticsUpdated" role="status"></p>
</section>

<script src="<?= htmlspecialchars(asset('js/analytics.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
