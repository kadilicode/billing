<?php
require_once '../../includes/config.php';
require_once '../../includes/beem.php';
requireAdmin();
$pageTitle = 'Reports';
$db        = getDB();
$message   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'send_daily_reports') {
    $beem     = new BeemSMS();
    $resellers = $db->query("SELECT u.*, (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.user_id=u.id AND DATE(t.created_at)=CURDATE() AND t.status='completed') as today_revenue, (SELECT COUNT(*) FROM transactions t WHERE t.user_id=u.id AND DATE(t.created_at)=CURDATE() AND t.status='completed') as today_count FROM users u WHERE u.role='reseller' AND u.status='active'")->fetchAll();
    foreach ($resellers as $r) {
        $beem->sendDailySalesReport($r['phone'], $r['name'], (int)$r['today_count'], (float)$r['today_revenue']);
    }
    $message = 'Daily reports sent to ' . count($resellers) . ' resellers.';
}

// Summary stats
$stats = [
    'total_revenue'    => (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='completed'")->fetchColumn(),
    'today_revenue'    => (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='completed' AND DATE(created_at)=CURDATE()")->fetchColumn(),
    'month_revenue'    => (float)$db->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='completed' AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn(),
    'total_vouchers'   => (int)$db->query("SELECT COUNT(*) FROM vouchers WHERE status='sold'")->fetchColumn(),
    'active_routers'   => (int)$db->query("SELECT COUNT(*) FROM routers WHERE status='online'")->fetchColumn(),
    'total_resellers'  => (int)$db->query("SELECT COUNT(*) FROM users WHERE role='reseller'")->fetchColumn(),
];

// Daily chart data (last 30 days)
$chartData = $db->query("SELECT DATE(created_at) as d, COALESCE(SUM(amount),0) as total FROM transactions WHERE status='completed' AND created_at >= DATE_SUB(NOW(),INTERVAL 30 DAY) GROUP BY DATE(created_at) ORDER BY d")->fetchAll();

require_once '../includes/header.php';
?>
<?php if ($message): ?><div class="alert alert-success"><i class="fa fa-check-circle"></i> <?= sanitize($message) ?></div><?php endif; ?>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon green"><i class="fa fa-coins"></i></div><div><div class="stat-label">Total Revenue</div><div class="stat-value" style="font-size:18px"><?= formatMoney($stats['total_revenue']) ?></div></div></div>
    <div class="stat-card"><div class="stat-icon blue"><i class="fa fa-calendar-day"></i></div><div><div class="stat-label">Today</div><div class="stat-value" style="font-size:18px"><?= formatMoney($stats['today_revenue']) ?></div></div></div>
    <div class="stat-card"><div class="stat-icon orange"><i class="fa fa-calendar-alt"></i></div><div><div class="stat-label">This Month</div><div class="stat-value" style="font-size:18px"><?= formatMoney($stats['month_revenue']) ?></div></div></div>
    <div class="stat-card"><div class="stat-icon blue"><i class="fa fa-ticket-alt"></i></div><div><div class="stat-label">Vouchers Sold</div><div class="stat-value"><?= number_format($stats['total_vouchers']) ?></div></div></div>
    <div class="stat-card"><div class="stat-icon green"><i class="fa fa-wifi"></i></div><div><div class="stat-label">Online Routers</div><div class="stat-value"><?= $stats['active_routers'] ?></div></div></div>
    <div class="stat-card"><div class="stat-icon orange"><i class="fa fa-store"></i></div><div><div class="stat-label">Total Resellers</div><div class="stat-value"><?= $stats['total_resellers'] ?></div></div></div>
</div>

<!-- Revenue Chart -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <span class="card-title">Revenue — Last 30 Days</span>
        <form method="POST" style="display:inline">
            <input type="hidden" name="action" value="send_daily_reports">
            <button type="submit" class="btn btn-outline btn-sm"><i class="fa fa-sms"></i> Send Daily Reports via SMS</button>
        </form>
    </div>
    <div class="card-body">
        <canvas id="revenueChart" height="80"></canvas>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const chartData = <?= json_encode($chartData) ?>;
const labels = chartData.map(r => r.d);
const values = chartData.map(r => parseFloat(r.total));

new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: {
        labels, datasets: [{
            label: 'Revenue (Tsh)',
            data: values,
            backgroundColor: 'rgba(26,110,245,.2)',
            borderColor: '#1a6ef5',
            borderWidth: 2,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { callback: v => 'Tsh '+v.toLocaleString() } } }
    }
});
</script>
<?php require_once '../includes/footer.php'; ?>
