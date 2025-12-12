<?php
require_once 'auth_check.php';
require_once 'database.php';

// Get inventory stats
$inventoryQuery = $conn->query("SELECT COUNT(*) as count, SUM(quantity) as total, SUM(quantity * price) as value FROM inventory3");
$inventoryStats = $inventoryQuery->fetch_assoc();

// Get sales stats
$salesQuery = $conn->query("SELECT COUNT(*) as count, SUM(quantity) as total, SUM(quantity * price) as revenue FROM sell_inventory");
$salesStats = $salesQuery->fetch_assoc();

// Get monthly sales data for chart
$monthlySales = [];
$monthlyRevenue = [];
$monthLabels = [];
$salesByMonth = $conn->query("SELECT 
    DATE_FORMAT(date, '%b') as month, 
    DATE_FORMAT(date, '%Y-%m') as month_key,
    COUNT(*) as orders, 
    SUM(quantity * price) as revenue 
    FROM sell_inventory 
    GROUP BY month_key 
    ORDER BY month_key DESC 
    LIMIT 6");
if ($salesByMonth && $salesByMonth->num_rows > 0) {
    while ($row = $salesByMonth->fetch_assoc()) {
        array_unshift($monthLabels, $row['month']);
        array_unshift($monthlyRevenue, floatval($row['revenue'] ?? 0));
        array_unshift($monthlySales, intval($row['orders'] ?? 0));
    }
}
// Ensure we have 6 months of data
while (count($monthLabels) < 6) {
    array_unshift($monthLabels, '');
    array_unshift($monthlyRevenue, 0);
    array_unshift($monthlySales, 0);
}

// Get product categories for pie chart
$categoryData = [];
$categoryLabels = [];
$categoryQuery = $conn->query("SELECT brand_name, COUNT(*) as count FROM inventory3 GROUP BY brand_name ORDER BY count DESC LIMIT 4");
if ($categoryQuery && $categoryQuery->num_rows > 0) {
    while ($row = $categoryQuery->fetch_assoc()) {
        $categoryLabels[] = $row['brand_name'] ?: 'Other';
        $categoryData[] = intval($row['count']);
    }
}
if (empty($categoryData)) {
    $categoryLabels = ['No Data'];
    $categoryData = [1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Analytics Overview</h1>
                <p class="page-subtitle">Monitor your business performance</p>
            </div>
            <div class="header-actions">
                <select class="form-input" style="width: auto; padding: 10px 20px;">
                    <option>Last 7 Days</option>
                    <option>Last 30 Days</option>
                    <option>Last 90 Days</option>
                    <option>This Year</option>
                </select>
                <button class="btn btn-primary">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>

        <!-- Main Stats -->
        <div class="stats-grid">
            <div class="stat-card large highlight-green">
                <div class="stat-header">
                    <span class="stat-label">Total Revenue</span>
                    <div class="stat-trend positive"><i class="fas fa-arrow-up"></i> 24.5%</div>
                </div>
                <span class="stat-value">$<?php echo number_format($salesStats['revenue'] ?? 0, 2); ?></span>
                <div class="stat-chart">
                    <canvas id="revenueSparkline" height="60"></canvas>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fas fa-box"></i></div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($inventoryStats['total'] ?? 0); ?></span>
                    <span class="stat-label">Items in Stock</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green"><i class="fas fa-shopping-cart"></i></div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($salesStats['total'] ?? 0); ?></span>
                    <span class="stat-label">Items Sold</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple"><i class="fas fa-tags"></i></div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $inventoryStats['count'] ?? 0; ?></span>
                    <span class="stat-label">Products</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fas fa-receipt"></i></div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $salesStats['count'] ?? 0; ?></span>
                    <span class="stat-label">Orders</span>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="card chart-card" style="flex: 2;">
                <div class="card-header">
                    <h3 class="card-title">Sales Overview</h3>
                    <div class="chart-legend">
                        <span class="legend-item"><span class="dot green"></span> Revenue</span>
                        <span class="legend-item"><span class="dot blue"></span> Orders</span>
                    </div>
                </div>
                <canvas id="salesChart" height="120"></canvas>
            </div>
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Product Categories</h3>
                </div>
                <canvas id="categoryChart" height="180"></canvas>
            </div>
        </div>

        <!-- Quick Reports -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Quick Reports</h3>
            </div>
            <div class="quick-reports">
                <a href="Sales_Report_Dashboard.php" class="report-card">
                    <div class="report-icon green"><i class="fas fa-chart-line"></i></div>
                    <div class="report-content">
                        <h4>Sales Report</h4>
                        <p>View detailed sales analytics and trends</p>
                    </div>
                    <i class="fas fa-chevron-right"></i>
                </a>
                <a href="inventory_report.php" class="report-card">
                    <div class="report-icon blue"><i class="fas fa-warehouse"></i></div>
                    <div class="report-content">
                        <h4>Inventory Report</h4>
                        <p>Check current stock levels and values</p>
                    </div>
                    <i class="fas fa-chevron-right"></i>
                </a>
                <a href="buy_report.php" class="report-card">
                    <div class="report-icon purple"><i class="fas fa-shopping-basket"></i></div>
                    <div class="report-content">
                        <h4>Purchase Report</h4>
                        <p>Track supplier orders and spending</p>
                    </div>
                    <i class="fas fa-chevron-right"></i>
                </a>
                <a href="payment_report.php" class="report-card">
                    <div class="report-icon orange"><i class="fas fa-credit-card"></i></div>
                    <div class="report-content">
                        <h4>Payment Report</h4>
                        <p>Monitor payment transactions and revenue</p>
                    </div>
                    <i class="fas fa-chevron-right"></i>
                </a>
            </div>
        </div>

        <!-- Performance Metrics -->
        <div class="metrics-row">
            <div class="card metric-card">
                <div class="metric-header">
                    <span class="metric-label">Inventory Turnover</span>
                    <span class="badge badge-success">Good</span>
                </div>
                <div class="metric-value">4.2x</div>
                <div class="metric-bar">
                    <div class="bar-fill" style="width: 70%;"></div>
                </div>
                <span class="metric-note">Industry avg: 3.5x</span>
            </div>
            <div class="card metric-card">
                <div class="metric-header">
                    <span class="metric-label">Stock Accuracy</span>
                    <span class="badge badge-success">Excellent</span>
                </div>
                <div class="metric-value">98.5%</div>
                <div class="metric-bar">
                    <div class="bar-fill green" style="width: 98.5%;"></div>
                </div>
                <span class="metric-note">Target: 95%</span>
            </div>
            <div class="card metric-card">
                <div class="metric-header">
                    <span class="metric-label">Order Fulfillment</span>
                    <span class="badge badge-warning">Average</span>
                </div>
                <div class="metric-value">89.2%</div>
                <div class="metric-bar">
                    <div class="bar-fill orange" style="width: 89.2%;"></div>
                </div>
                <span class="metric-note">Target: 95%</span>
            </div>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr 1fr;
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: flex-start;
            gap: 16px;
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #a3e635, #65a30d);
            opacity: 0;
            transition: opacity 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px var(--shadow-color);
        }
        .stat-card:hover::before {
            opacity: 1;
        }
        .stat-card.large {
            flex-direction: column;
            align-items: flex-start;
            grid-row: span 2;
        }
        .stat-card.highlight-green {
            background: linear-gradient(135deg, rgba(163, 230, 53, 0.15), rgba(101, 163, 13, 0.1));
            backdrop-filter: blur(20px);
        }
        .stat-card.highlight-green::before {
            opacity: 1;
        }
        .stat-card.highlight-green .stat-label { color: var(--accent-green); }
        .stat-card.highlight-green .stat-value { 
            color: var(--text-primary); 
            font-size: 32px; 
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }
        .stat-chart { width: 100%; margin-top: 10px; }
        .stat-icon {
            width: 50px;
            height: 50px;
            min-width: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: transform 0.3s ease;
        }
        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .stat-icon.blue { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .stat-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .stat-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .stat-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .stat-info { 
            display: flex; 
            flex-direction: column; 
            flex: 1;
            min-width: 0;
            gap: 4px;
        }
        .stat-value { 
            font-size: 22px; 
            font-weight: 700; 
            color: var(--text-primary); 
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-label { font-size: 12px; color: var(--text-muted); font-weight: 500; }
        .stat-trend {
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .stat-trend.positive { background: rgba(163, 230, 53, 0.2); color: #a3e635; }

        .charts-row {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
        }
        .chart-card { 
            padding: 24px; 
            flex: 1; 
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 20px var(--shadow-color);
            transition: all 0.3s ease;
        }
        .chart-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px var(--shadow-color);
        }
        .chart-legend { display: flex; gap: 16px; }
        .legend-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-muted); }
        .dot { width: 10px; height: 10px; border-radius: 50%; }
        .dot.green { background: #a3e635; }
        .dot.blue { background: #3b82f6; }

        .quick-reports {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 16px;
        }
        .report-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            background: var(--bg-card);
            backdrop-filter: blur(10px);
            border-radius: 14px;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border-color);
        }
        .report-card:hover {
            background: var(--bg-card-hover);
            transform: translateX(8px);
            box-shadow: 0 8px 25px var(--shadow-color);
            border-color: rgba(163, 230, 53, 0.3);
        }
        .report-icon {
            width: 50px;
            height: 50px;
            min-width: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: transform 0.3s ease;
        }
        .report-card:hover .report-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .report-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .report-icon.blue { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .report-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .report-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .report-content { flex: 1; min-width: 0; }
        .report-content h4 { font-size: 15px; font-weight: 600; margin-bottom: 4px; color: var(--text-primary); }
        .report-content p { font-size: 13px; color: var(--text-muted); }
        .report-card > i { color: var(--text-hint); transition: transform 0.3s; }
        .report-card:hover > i { transform: translateX(5px); color: #a3e635; }

        .metrics-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 25px;
        }
        .metric-card { 
            padding: 24px;
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 4px 20px var(--shadow-color);
            transition: all 0.3s ease;
        }
        .metric-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px var(--shadow-color);
        }
        .metric-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .metric-label { font-size: 14px; color: var(--text-muted); font-weight: 500; }
        .metric-value { 
            font-size: 28px; 
            font-weight: 700; 
            color: var(--text-primary); 
            margin-bottom: 12px;
            line-height: 1.2;
        }
        .metric-bar { height: 10px; background: var(--bg-input); border-radius: 5px; overflow: hidden; margin-bottom: 8px; }
        .bar-fill { height: 100%; border-radius: 5px; transition: width 0.5s ease; }
        .bar-fill.green { background: linear-gradient(90deg, #a3e635, #65a30d); box-shadow: 0 0 10px rgba(163, 230, 53, 0.4); }
        .bar-fill.orange { background: linear-gradient(90deg, #fbbf24, #f97316); box-shadow: 0 0 10px rgba(249, 115, 22, 0.4); }
        .metric-note { font-size: 12px; color: var(--text-muted); }

        @media (max-width: 1200px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .stat-card.large { grid-column: span 2; grid-row: span 1; }
            .charts-row { flex-direction: column; }
            .metrics-row { grid-template-columns: 1fr; }
            .stat-value { font-size: 20px; }
        }

        @media (max-width: 768px) {
            .stats-grid { grid-template-columns: 1fr; }
            .stat-card.large { grid-column: span 1; }
        }
    </style>

    <script>
        // Revenue Sparkline
        const sparklineData = <?php echo json_encode(array_slice($monthlyRevenue, -7)); ?>;
        new Chart(document.getElementById('revenueSparkline').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_slice($monthLabels, -7)); ?>,
                datasets: [{
                    data: sparklineData.length > 0 ? sparklineData : [0],
                    borderColor: '#a3e635',
                    borderWidth: 3,
                    fill: false,
                    tension: 0.4,
                    pointRadius: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: { x: { display: false }, y: { display: false } }
            }
        });

        // Sales Overview Chart
        new Chart(document.getElementById('salesChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($monthLabels); ?>,
                datasets: [
                    {
                        label: 'Revenue',
                        data: <?php echo json_encode($monthlyRevenue); ?>,
                        backgroundColor: '#a3e635',
                        borderRadius: 6
                    },
                    {
                        label: 'Orders',
                        data: <?php echo json_encode(array_map(function($v) { return $v * 100; }, $monthlySales)); ?>,
                        backgroundColor: '#3b82f6',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { display: false } },
                    x: { grid: { display: false } }
                }
            }
        });

        // Category Chart
        new Chart(document.getElementById('categoryChart').getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($categoryLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($categoryData); ?>,
                    backgroundColor: ['#a3e635', '#3b82f6', '#9333ea', '#f97316', '#22c55e', '#ef4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
