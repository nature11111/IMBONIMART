<?php
/* ── Bootstrap: auth + all DB work BEFORE any HTML output ─────────────── */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

$db = Database::getInstance();

/* ── Auto-create table (first-visit guard) ─────────────────────────────── */
try {
    $db->getConnection()->exec(
        "CREATE TABLE IF NOT EXISTS site_visits (
            id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
            session_id  VARCHAR(128)    NOT NULL DEFAULT '',
            ip_address  VARCHAR(45)     NULL,
            user_agent  VARCHAR(512)    NULL,
            page_path   VARCHAR(255)    NOT NULL DEFAULT '/',
            referrer    VARCHAR(512)    NULL,
            user_id     INT UNSIGNED    NULL,
            visited_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_sv_date    (visited_at),
            INDEX idx_sv_session (session_id),
            INDEX idx_sv_page    (page_path)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
} catch (Throwable $e) {}

/* ── KPI counts ─────────────────────────────────────────────────────────── */
$todayVis    = 0; $todayPv    = 0;
$weekVis     = 0; $weekPv     = 0;
$monthVis    = 0; $monthPv    = 0;
$yearVis     = 0; $yearPv     = 0;
$allVis      = 0; $allPv      = 0;
$yesterdayVis = 0;

$dailyLabels  = $dailyVis  = $dailyPv  = [];
$monthlyLabels = $monthlyVis = $monthlyPv = [];
$hourlyLabels = $hourlyVis = $hourlyPv = [];
$topPages     = [];
$recent       = [];
$maxPv        = 1;

try {
    $todayVis    = (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits WHERE DATE(visited_at)=CURDATE()")['n'] ?? 0);
    $todayPv     = (int)($db->fetch("SELECT COUNT(*) n FROM site_visits WHERE DATE(visited_at)=CURDATE()")['n'] ?? 0);
    $yesterdayVis= (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits WHERE DATE(visited_at)=DATE_SUB(CURDATE(),INTERVAL 1 DAY)")['n'] ?? 0);
    $weekVis     = (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits WHERE YEARWEEK(visited_at,1)=YEARWEEK(CURDATE(),1)")['n'] ?? 0);
    $weekPv      = (int)($db->fetch("SELECT COUNT(*) n FROM site_visits WHERE YEARWEEK(visited_at,1)=YEARWEEK(CURDATE(),1)")['n'] ?? 0);
    $monthVis    = (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits WHERE YEAR(visited_at)=YEAR(CURDATE()) AND MONTH(visited_at)=MONTH(CURDATE())")['n'] ?? 0);
    $monthPv     = (int)($db->fetch("SELECT COUNT(*) n FROM site_visits WHERE YEAR(visited_at)=YEAR(CURDATE()) AND MONTH(visited_at)=MONTH(CURDATE())")['n'] ?? 0);
    $yearVis     = (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits WHERE YEAR(visited_at)=YEAR(CURDATE())")['n'] ?? 0);
    $yearPv      = (int)($db->fetch("SELECT COUNT(*) n FROM site_visits WHERE YEAR(visited_at)=YEAR(CURDATE())")['n'] ?? 0);
    $allVis      = (int)($db->fetch("SELECT COUNT(DISTINCT session_id) n FROM site_visits")['n'] ?? 0);
    $allPv       = (int)($db->fetch("SELECT COUNT(*) n FROM site_visits")['n'] ?? 0);

    /* Daily chart — last 30 days */
    $rows = $db->fetchAll(
        "SELECT DATE(visited_at) AS day,
                COUNT(DISTINCT session_id) AS visitors,
                COUNT(*) AS pageviews
         FROM site_visits
         WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
         GROUP BY DATE(visited_at) ORDER BY day ASC"
    );
    $dMap = [];
    foreach ($rows as $r) $dMap[$r['day']] = $r;
    for ($i = 29; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-{$i} days"));
        $dailyLabels[] = date('M j', strtotime($d));
        $dailyVis[]    = (int)($dMap[$d]['visitors']  ?? 0);
        $dailyPv[]     = (int)($dMap[$d]['pageviews'] ?? 0);
    }

    /* Monthly chart — last 12 months */
    $rows = $db->fetchAll(
        "SELECT DATE_FORMAT(visited_at,'%Y-%m') AS month,
                COUNT(DISTINCT session_id) AS visitors,
                COUNT(*) AS pageviews
         FROM site_visits
         WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 11 MONTH)
         GROUP BY DATE_FORMAT(visited_at,'%Y-%m') ORDER BY month ASC"
    );
    $mMap = [];
    foreach ($rows as $r) $mMap[$r['month']] = $r;
    for ($i = 11; $i >= 0; $i--) {
        $m = date('Y-m', strtotime("first day of -{$i} months"));
        $monthlyLabels[] = date('M Y', strtotime($m . '-01'));
        $monthlyVis[]    = (int)($mMap[$m]['visitors']  ?? 0);
        $monthlyPv[]     = (int)($mMap[$m]['pageviews'] ?? 0);
    }

    /* Hourly chart — today */
    $rows = $db->fetchAll(
        "SELECT HOUR(visited_at) AS hr,
                COUNT(DISTINCT session_id) AS visitors,
                COUNT(*) AS pageviews
         FROM site_visits
         WHERE DATE(visited_at)=CURDATE()
         GROUP BY HOUR(visited_at) ORDER BY hr ASC"
    );
    $hMap = [];
    foreach ($rows as $r) $hMap[(int)$r['hr']] = $r;
    for ($h = 0; $h < 24; $h++) {
        $hourlyLabels[] = ($h === 0 ? '12' : ($h > 12 ? $h - 12 : $h)) . ($h < 12 ? 'am' : 'pm');
        $hourlyVis[]    = (int)($hMap[$h]['visitors']  ?? 0);
        $hourlyPv[]     = (int)($hMap[$h]['pageviews'] ?? 0);
    }

    /* Top pages — last 30 days */
    $topPages = $db->fetchAll(
        "SELECT page_path,
                COUNT(*) AS pageviews,
                COUNT(DISTINCT session_id) AS visitors
         FROM site_visits
         WHERE visited_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
         GROUP BY page_path
         ORDER BY pageviews DESC LIMIT 10"
    );
    $maxPv = !empty($topPages) ? max(1, (int)$topPages[0]['pageviews']) : 1;

    /* Recent visits */
    $recent = $db->fetchAll(
        "SELECT page_path, ip_address, user_agent, referrer, user_id, visited_at
         FROM site_visits ORDER BY visited_at DESC LIMIT 25"
    );

} catch (Throwable $e) { /* show empty state — never break the page */ }

/* ── Build chart JSON ───────────────────────────────────────────────────── */
$jDL = json_encode($dailyLabels);   $jDV = json_encode($dailyVis);   $jDP = json_encode($dailyPv);
$jML = json_encode($monthlyLabels); $jMV = json_encode($monthlyVis); $jMP = json_encode($monthlyPv);
$jHL = json_encode($hourlyLabels);  $jHV = json_encode($hourlyVis);  $jHP = json_encode($hourlyPv);

/* ── Page config — set BEFORE including header (header outputs HTML) ────── */
$admin_title   = 'Visitor Analytics';
$admin_scripts = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>'
               . '<script>'
               . '(function(){"use strict";'
               . 'var tick={size:10,family:"Inter,system-ui,sans-serif"},grid="rgba(0,0,0,.05)";'
               . 'function mk(id,cfg){var el=document.getElementById(id);if(el)new Chart(el,cfg);}'
               /* Daily */
               . 'mk("chartDaily",{type:"bar",data:{labels:' . $jDL . ',datasets:['
               . '{label:"Visitors",data:' . $jDV . ',backgroundColor:"rgba(22,163,74,.75)",borderRadius:4,yAxisID:"y"},'
               . '{label:"Page Views",data:' . $jDP . ',type:"line",borderColor:"#059669",backgroundColor:"rgba(5,150,105,.1)",borderWidth:2.5,tension:.4,fill:true,pointRadius:2,yAxisID:"y1"}'
               . ']},options:{responsive:true,maintainAspectRatio:false,'
               . 'plugins:{legend:{position:"top",labels:{font:tick,boxWidth:12}}},'
               . 'scales:{x:{grid:{color:grid},ticks:{font:tick,maxTicksLimit:10}},'
               . 'y:{grid:{color:grid},ticks:{font:tick},beginAtZero:true,title:{display:true,text:"Visitors",font:tick}},'
               . 'y1:{position:"right",grid:{drawOnChartArea:false},ticks:{font:tick},beginAtZero:true,title:{display:true,text:"Page Views",font:tick}}}}});'
               /* Monthly */
               . 'mk("chartMonthly",{type:"line",data:{labels:' . $jML . ',datasets:['
               . '{label:"Visitors",data:' . $jMV . ',borderColor:"#16a34a",backgroundColor:"rgba(22,163,74,.1)",borderWidth:2.5,tension:.4,fill:true,pointRadius:4,pointBackgroundColor:"#16a34a"},'
               . '{label:"Page Views",data:' . $jMP . ',borderColor:"#f59e0b",backgroundColor:"rgba(245,158,11,.1)",borderWidth:2,tension:.4,fill:true,pointRadius:3,pointBackgroundColor:"#f59e0b"}'
               . ']},options:{responsive:true,maintainAspectRatio:false,'
               . 'plugins:{legend:{position:"top",labels:{font:tick,boxWidth:12}}},'
               . 'scales:{x:{grid:{color:grid},ticks:{font:tick}},y:{grid:{color:grid},ticks:{font:tick},beginAtZero:true}}}});'
               /* Hourly */
               . 'mk("chartHourly",{type:"bar",data:{labels:' . $jHL . ',datasets:['
               . '{label:"Visitors",data:' . $jHV . ',backgroundColor:"rgba(124,58,237,.75)",borderRadius:3},'
               . '{label:"Page Views",data:' . $jHP . ',backgroundColor:"rgba(245,158,11,.6)",borderRadius:3}'
               . ']},options:{responsive:true,maintainAspectRatio:false,'
               . 'plugins:{legend:{position:"top",labels:{font:tick,boxWidth:10}}},'
               . 'scales:{x:{grid:{color:grid},ticks:{font:{size:9}}},y:{grid:{color:grid},ticks:{font:tick},beginAtZero:true}}}});'
               . '})();</script>';

/* ══ HTML output starts here ══════════════════════════════════════════════ */
require_once __DIR__ . '/includes/header.php';
?>

<!-- ── Page header ─────────────────────────────────────────────────────── -->
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h4 class="mb-0 fw-bold" style="color:#111827;">
            <i class="fas fa-eye me-2" style="color:#16a34a;"></i>Visitor Analytics
        </h4>
        <p class="text-muted small mb-0 mt-1">
            Public-page traffic &mdash; unique visitors &amp; page views
        </p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <span class="badge rounded-pill"
              style="background:#dcfce7;color:#1d4ed8;font-size:.75rem;padding:.35rem .75rem;">
            <i class="fas fa-circle text-success me-1" style="font-size:.45rem;"></i>
            Live &mdash; tracking active
        </span>
        <span class="badge rounded-pill bg-secondary"
              style="font-size:.75rem;padding:.35rem .75rem;">
            All time: <?= number_format($allVis) ?> visitors
        </span>
    </div>
</div>

<!-- ── KPI cards ────────────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
<?php
$kpis = [
    ['Today',      $todayVis,  $todayPv,  'fa-sun',          '#16a34a', '#dcfce7',
     $yesterdayVis > 0 ? round(($todayVis - $yesterdayVis) / $yesterdayVis * 100, 1) : null],
    ['This Week',  $weekVis,   $weekPv,   'fa-calendar-week','#0891b2', '#cffafe', null],
    ['This Month', $monthVis,  $monthPv,  'fa-calendar-alt', '#d97706', '#fef3c7', null],
    ['This Year',  $yearVis,   $yearPv,   'fa-calendar',     '#d97706', '#fef3c7', null],
];
foreach ($kpis as [$label, $vis, $pv, $ico, $clr, $bg, $trend]):
?>
<div class="col-xl-3 col-md-6">
    <div class="card h-100 border-0 shadow-sm" style="border-radius:.85rem;overflow:hidden;">
        <div class="card-body p-0">
            <div style="background:<?= $clr ?>;height:4px;"></div>
            <div class="p-3">
                <div class="d-flex align-items-start justify-content-between mb-2">
                    <div style="width:40px;height:40px;background:<?= $bg ?>;border-radius:.6rem;
                                display:flex;align-items:center;justify-content:center;">
                        <i class="fas <?= $ico ?>" style="color:<?= $clr ?>;font-size:.95rem;"></i>
                    </div>
                    <?php if ($trend !== null): ?>
                    <span class="badge" style="font-size:.7rem;padding:.25rem .55rem;
                          background:<?= $trend >= 0 ? '#dcfce7' : '#fee2e2' ?>;
                          color:<?= $trend >= 0 ? '#166534' : '#991b1b' ?>;">
                        <i class="fas fa-arrow-<?= $trend >= 0 ? 'up' : 'down' ?> fa-xs"></i>
                        <?= abs($trend) ?>% vs yesterday
                    </span>
                    <?php endif; ?>
                </div>
                <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:.07em;
                            color:#6b7280;font-weight:700;"><?= $label ?></div>
                <div style="font-size:1.75rem;font-weight:800;color:#111827;line-height:1.1;margin:.15rem 0 .2rem;">
                    <?= number_format($vis) ?>
                </div>
                <div style="font-size:.78rem;color:#6b7280;">
                    <i class="fas fa-file-alt me-1" style="color:#9ca3af;"></i>
                    <?= number_format($pv) ?> page view<?= $pv !== 1 ? 's' : '' ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- ── Charts row 1: Daily + Monthly ───────────────────────────────────── -->
<div class="row g-3 mb-4">

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;">
            <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between"
                 style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
                <span>
                    <i class="fas fa-chart-bar me-1" style="color:#16a34a;"></i>
                    <strong style="font-size:.88rem;">Daily Visitors</strong>
                    <span class="text-muted ms-1" style="font-size:.78rem;">— Last 30 Days</span>
                </span>
                <span class="badge" style="background:#dcfce7;color:#1d4ed8;font-size:.7rem;">
                    Unique sessions
                </span>
            </div>
            <div class="card-body p-3">
                <div style="height:250px;"><canvas id="chartDaily"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;">
            <div class="card-header bg-white border-bottom"
                 style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
                <i class="fas fa-chart-line me-1" style="color:#059669;"></i>
                <strong style="font-size:.88rem;">Monthly Visitors</strong>
                <span class="text-muted ms-1" style="font-size:.78rem;">— 12 Months</span>
            </div>
            <div class="card-body p-3">
                <div style="height:250px;"><canvas id="chartMonthly"></canvas></div>
            </div>
        </div>
    </div>

</div>

<!-- ── Charts row 2: Hourly + Top Pages ─────────────────────────────────── -->
<div class="row g-3 mb-4">

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;">
            <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between"
                 style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
                <span>
                    <i class="fas fa-clock me-1" style="color:#d97706;"></i>
                    <strong style="font-size:.88rem;">Hourly Traffic</strong>
                    <span class="text-muted ms-1" style="font-size:.78rem;">— Today</span>
                </span>
                <span class="badge bg-secondary" style="font-size:.7rem;"><?= date('D, M j') ?></span>
            </div>
            <div class="card-body p-3">
                <div style="height:230px;"><canvas id="chartHourly"></canvas></div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100" style="border-radius:.85rem;">
            <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between"
                 style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
                <span>
                    <i class="fas fa-fire me-1 text-danger"></i>
                    <strong style="font-size:.88rem;">Top Pages</strong>
                    <span class="text-muted ms-1" style="font-size:.78rem;">— Last 30 Days</span>
                </span>
                <span class="badge bg-secondary" style="font-size:.7rem;">By page views</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($topPages)): ?>
                <div class="text-center text-muted py-4" style="font-size:.85rem;">
                    No data yet — visit some store pages first.
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm mb-0" style="font-size:.82rem;">
                        <thead class="table-light">
                            <tr>
                                <th style="padding:.55rem 1rem;">#</th>
                                <th>Page</th>
                                <th class="text-end">Visitors</th>
                                <th class="text-end">Views</th>
                                <th style="min-width:90px;">Share</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($topPages as $i => $p): ?>
                        <tr>
                            <td style="padding:.5rem 1rem;color:#9ca3af;font-weight:700;">
                                <?= $i + 1 ?>
                            </td>
                            <td style="max-width:200px;">
                                <span style="display:block;white-space:nowrap;overflow:hidden;
                                             text-overflow:ellipsis;font-weight:600;color:#111827;">
                                    <?= e($p['page_path']) ?>
                                </span>
                            </td>
                            <td class="text-end" style="color:#16a34a;font-weight:700;">
                                <?= number_format((int)$p['visitors']) ?>
                            </td>
                            <td class="text-end fw-semibold">
                                <?= number_format((int)$p['pageviews']) ?>
                            </td>
                            <td>
                                <div style="background:#e5e7eb;border-radius:999px;height:6px;overflow:hidden;">
                                    <div style="background:#16a34a;height:100%;border-radius:999px;
                                                width:<?= round((int)$p['pageviews'] / $maxPv * 100) ?>%;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<!-- ── Summary breakdown ─────────────────────────────────────────────────── -->
<div class="card border-0 shadow-sm mb-4" style="border-radius:.85rem;">
    <div class="card-header bg-white border-bottom"
         style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
        <i class="fas fa-table-cells me-1 text-secondary"></i>
        <strong style="font-size:.88rem;">Summary Breakdown</strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0" style="font-size:.83rem;">
                <thead class="table-light">
                    <tr>
                        <th style="padding:.65rem 1.25rem;">Period</th>
                        <th>Unique Visitors</th>
                        <th>Page Views</th>
                        <th>Pages / Visitor</th>
                        <th>% of All-Time</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $summaryRows = [
                    ['Today',      $todayVis,  $todayPv,  'fa-sun',          '#16a34a'],
                    ['This Week',  $weekVis,   $weekPv,   'fa-calendar-week','#0891b2'],
                    ['This Month', $monthVis,  $monthPv,  'fa-calendar-alt', '#d97706'],
                    ['This Year',  $yearVis,   $yearPv,   'fa-calendar',     '#d97706'],
                    ['All Time',   $allVis,    $allPv,    'fa-infinity',     '#374151'],
                ];
                foreach ($summaryRows as $i => [$lbl, $v, $pv, $ico, $clr]):
                    $ppp = $v > 0 ? round($pv / $v, 1) : 0;
                    $pct = $allVis > 0 ? round($v / $allVis * 100, 1) : 0;
                ?>
                <tr class="<?= $i % 2 ? 'table-light' : '' ?>"
                    style="<?= $lbl === 'All Time' ? 'border-top:2px solid #e5e7eb;font-weight:700;' : '' ?>">
                    <td style="padding:.6rem 1.25rem;">
                        <i class="fas <?= $ico ?>"
                           style="color:<?= $clr ?>;width:14px;margin-right:.4rem;"></i>
                        <?= $lbl ?>
                    </td>
                    <td>
                        <span style="font-weight:700;color:<?= $clr ?>;">
                            <?= number_format($v) ?>
                        </span>
                    </td>
                    <td><?= number_format($pv) ?></td>
                    <td><?= $ppp ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div style="background:#e5e7eb;border-radius:999px;
                                        height:5px;width:80px;overflow:hidden;flex-shrink:0;">
                                <div style="background:<?= $clr ?>;height:100%;border-radius:999px;
                                            width:<?= min($pct, 100) ?>%;"></div>
                            </div>
                            <span class="text-muted" style="font-size:.73rem;"><?= $pct ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ── Recent visits ─────────────────────────────────────────────────────── -->
<div class="card border-0 shadow-sm" style="border-radius:.85rem;">
    <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between"
         style="border-radius:.85rem .85rem 0 0 !important;padding:.85rem 1.25rem;">
        <span>
            <i class="fas fa-list me-1 text-secondary"></i>
            <strong style="font-size:.88rem;">Recent Visits</strong>
        </span>
        <span class="badge bg-secondary" style="font-size:.7rem;">Last 25</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recent)): ?>
        <div class="text-center text-muted py-4" style="font-size:.85rem;">
            No visits recorded yet. Browse the store to populate this list.
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-sm mb-0" style="font-size:.81rem;">
                <thead class="table-light">
                    <tr>
                        <th style="padding:.6rem 1rem;">Page</th>
                        <th>IP Address</th>
                        <th>Browser &middot; Device</th>
                        <th>Referrer</th>
                        <th>User</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($recent as $v):
                    $ua      = $v['user_agent'] ?? '';
                    $browser = 'Unknown';
                    if     (stripos($ua, 'Firefox') !== false) $browser = 'Firefox';
                    elseif (stripos($ua, 'Edg')     !== false) $browser = 'Edge';
                    elseif (stripos($ua, 'Chrome')  !== false) $browser = 'Chrome';
                    elseif (stripos($ua, 'Safari')  !== false) $browser = 'Safari';
                    elseif (stripos($ua, 'curl')    !== false) $browser = 'cURL';
                    $device = stripos($ua, 'Mobile') !== false ? 'Mobile' : 'Desktop';
                ?>
                <tr>
                    <td style="padding:.5rem 1rem;max-width:180px;">
                        <span style="display:block;white-space:nowrap;overflow:hidden;
                                     text-overflow:ellipsis;font-weight:600;color:#111827;">
                            <?= e($v['page_path']) ?>
                        </span>
                    </td>
                    <td>
                        <code style="font-size:.77rem;color:#4b5563;">
                            <?= e($v['ip_address'] ?? '—') ?>
                        </code>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border" style="font-size:.72rem;">
                            <i class="fas <?= $device === 'Mobile' ? 'fa-mobile-alt' : 'fa-desktop' ?> text-secondary me-1"></i>
                            <?= $browser ?> &middot; <?= $device ?>
                        </span>
                    </td>
                    <td style="max-width:160px;">
                        <?php if (!empty($v['referrer'])): ?>
                        <span style="display:block;white-space:nowrap;overflow:hidden;
                                     text-overflow:ellipsis;color:#6b7280;font-size:.76rem;"
                              title="<?= e($v['referrer']) ?>">
                            <?= e($v['referrer']) ?>
                        </span>
                        <?php else: ?>
                        <span class="text-muted" style="font-size:.76rem;">Direct</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($v['user_id'])): ?>
                        <span class="badge bg-success" style="font-size:.7rem;">
                            <i class="fas fa-user me-1"></i>#<?= (int)$v['user_id'] ?>
                        </span>
                        <?php else: ?>
                        <span class="badge bg-light text-muted border" style="font-size:.7rem;">
                            Guest
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted" style="white-space:nowrap;">
                        <?= e(date('M j, H:i', strtotime($v['visited_at']))) ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
