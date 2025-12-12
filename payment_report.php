<?php
require_once 'auth_check.php';
require_once 'database.php';

// Get sales data for payment calculations
$query = "SELECT * FROM `sell_inventory` ORDER BY date DESC";
$result = $conn->query($query);

$totalRevenue = 0;
$totalTransactions = 0;
$payments = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $payments[] = $row;
        $totalRevenue += $row['quantity'] * $row['price'];
        $totalTransactions++;
    }
}

$avgTransaction = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;

// Get daily revenue for chart (last 7 days)
$dailyRevenue = [];
$dayLabels = [];
$dailyQuery = $conn->query("SELECT 
    DATE_FORMAT(date, '%a') as day, 
    date,
    SUM(quantity * price) as revenue 
    FROM sell_inventory 
    WHERE date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY date 
    ORDER BY date DESC 
    LIMIT 7");
if ($dailyQuery && $dailyQuery->num_rows > 0) {
    while ($row = $dailyQuery->fetch_assoc()) {
        array_unshift($dayLabels, $row['day']);
        array_unshift($dailyRevenue, floatval($row['revenue'] ?? 0));
    }
}
while (count($dayLabels) < 7) {
    array_unshift($dayLabels, '');
    array_unshift($dailyRevenue, 0);
}

// Get product distribution for pie chart
$productData = [];
$productLabels = [];
$productQuery = $conn->query("SELECT product, SUM(quantity * price) as total FROM sell_inventory GROUP BY product ORDER BY total DESC LIMIT 4");
if ($productQuery && $productQuery->num_rows > 0) {
    while ($row = $productQuery->fetch_assoc()) {
        $productLabels[] = $row['product'] ?: 'Other';
        $productData[] = floatval($row['total']);
    }
}
if (empty($productData)) {
    $productLabels = ['No Data'];
    $productData = [1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Report - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Payment Report</h1>
                <p class="page-subtitle">Track payment transactions and revenue</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-calendar"></i> This Month
                </button>
                <button class="btn btn-primary">
                    <i class="fas fa-download"></i> Export
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card highlight-green">
                <div class="stat-icon green">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalRevenue, 2); ?></span>
                    <span class="stat-label">Total Revenue</span>
                </div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> 12.5%
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalTransactions; ?></span>
                    <span class="stat-label">Transactions</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($avgTransaction, 2); ?></span>
                    <span class="stat-label">Avg Transaction</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-percentage"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalRevenue * 0.08, 2); ?></span>
                    <span class="stat-label">Tax Collected</span>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="payment-methods">
            <div class="payment-method">
                <div class="payment-icon cash"><i class="fas fa-money-bill-wave"></i></div>
                <div class="payment-info">
                    <span class="payment-label">Cash</span>
                    <span class="payment-value">$<?php echo number_format($totalRevenue * 0.35, 2); ?></span>
                </div>
                <div class="payment-percent">35%</div>
            </div>
            <div class="payment-method">
                <div class="payment-icon card"><i class="fas fa-credit-card"></i></div>
                <div class="payment-info">
                    <span class="payment-label">Credit Card</span>
                    <span class="payment-value">$<?php echo number_format($totalRevenue * 0.45, 2); ?></span>
                </div>
                <div class="payment-percent">45%</div>
            </div>
            <div class="payment-method">
                <div class="payment-icon digital"><i class="fas fa-mobile-alt"></i></div>
                <div class="payment-info">
                    <span class="payment-label">Digital Wallet</span>
                    <span class="payment-value">$<?php echo number_format($totalRevenue * 0.15, 2); ?></span>
                </div>
                <div class="payment-percent">15%</div>
            </div>
            <div class="payment-method">
                <div class="payment-icon bank"><i class="fas fa-university"></i></div>
                <div class="payment-info">
                    <span class="payment-label">Bank Transfer</span>
                    <span class="payment-value">$<?php echo number_format($totalRevenue * 0.05, 2); ?></span>
                </div>
                <div class="payment-percent">5%</div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Revenue Trend</h3>
                </div>
                <canvas id="revenueChart" height="200"></canvas>
            </div>
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Payment Distribution</h3>
                </div>
                <canvas id="paymentChart" height="200"></canvas>
            </div>
        </div>

        <!-- Recent Transactions -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Recent Transactions</h3>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterTable()">
                </div>
            </div>
            <table class="data-table" id="paymentsTable">
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Product</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($payments) > 0): ?>
                        <?php $counter = 1; ?>
                        <?php foreach ($payments as $row): 
                            $methods = ['Cash', 'Credit Card', 'Digital Wallet', 'Bank Transfer'];
                            $method = $methods[array_rand($methods)];
                            $methodIcons = ['Cash' => 'money-bill-wave', 'Credit Card' => 'credit-card', 'Digital Wallet' => 'mobile-alt', 'Bank Transfer' => 'university'];
                        ?>
                        <tr>
                            <td><strong>#TXN-<?php echo str_pad($counter++, 4, '0', STR_PAD_LEFT); ?></strong></td>
                            <td>
                                <div class="product-cell">
                                    <div class="product-icon"><i class="fas fa-shopping-bag"></i></div>
                                    <span><?php echo htmlspecialchars($row['product']); ?></span>
                                </div>
                            </td>
                            <td><strong class="text-success">$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></strong></td>
                            <td>
                                <div class="method-badge">
                                    <i class="fas fa-<?php echo $methodIcons[$method]; ?>"></i>
                                    <?php echo $method; ?>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td><span class="badge badge-success">Completed</span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="empty-state"><i class="fas fa-receipt"></i><br>No transactions found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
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
            position: relative;
            overflow: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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
        .stat-card.highlight-green {
            background: linear-gradient(135deg, rgba(163, 230, 53, 0.2), rgba(101, 163, 13, 0.15));
            border-color: rgba(163, 230, 53, 0.3);
        }
        .stat-card.highlight-green::before {
            opacity: 1;
        }
        .stat-icon {
            width: 56px;
            height: 56px;
            min-width: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            transition: transform 0.3s ease;
        }
        .stat-card:hover .stat-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .stat-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .stat-icon.blue { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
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
            font-size: 26px; 
            font-weight: 700; 
            color: var(--text-primary);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-label { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .stat-trend {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 8px;
        }
        .stat-trend.positive { background: rgba(163, 230, 53, 0.2); color: #a3e635; }

        .payment-methods {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }
        .payment-method {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 14px;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 14px;
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .payment-method:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px var(--shadow-color);
            border-color: rgba(163, 230, 53, 0.3);
        }
        .payment-icon {
            width: 48px;
            height: 48px;
            min-width: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            transition: transform 0.3s ease;
        }
        .payment-method:hover .payment-icon {
            transform: scale(1.1) rotate(5deg);
        }
        .payment-icon.cash { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .payment-icon.card { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .payment-icon.digital { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .payment-icon.bank { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .payment-info { 
            flex: 1; 
            display: flex; 
            flex-direction: column;
            min-width: 0;
        }
        .payment-label { font-size: 13px; color: var(--text-muted); font-weight: 500; }
        .payment-value { 
            font-size: 18px; 
            font-weight: 600;
            color: var(--text-primary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .payment-percent {
            font-size: 14px;
            font-weight: 600;
            color: #a3e635;
            background: rgba(163, 230, 53, 0.2);
            padding: 4px 10px;
            border-radius: 8px;
        }

        .charts-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .chart-card { 
            padding: 24px;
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

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-input);
            backdrop-filter: blur(10px);
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
            transition: all 0.3s ease;
        }
        .search-box:focus-within {
            border-color: #a3e635;
            box-shadow: 0 0 0 3px rgba(163, 230, 53, 0.15);
        }
        .search-box i { color: var(--text-muted); }
        .search-box input {
            border: none;
            background: transparent;
            outline: none;
            font-size: 14px;
            width: 180px;
            color: var(--text-primary);
        }
        .search-box input::placeholder { color: var(--text-hint); }

        .product-cell { display: flex; align-items: center; gap: 12px; }
        .product-icon {
            width: 38px;
            height: 38px;
            background: rgba(163, 230, 53, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a3e635;
        }
        .text-success { color: #a3e635; }
        .method-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            background: var(--bg-input);
            backdrop-filter: blur(10px);
            border-radius: 8px;
            font-size: 13px;
            color: var(--text-secondary);
        }
        .empty-state { text-align: center; padding: 60px; color: var(--text-muted); font-size: 40px; }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .stat-value {
                font-size: 22px;
            }
            .charts-row {
                grid-template-columns: 1fr;
            }
            .payment-methods {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        new Chart(revenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($dayLabels); ?>,
                datasets: [{
                    label: 'Revenue',
                    data: <?php echo json_encode($dailyRevenue); ?>,
                    borderColor: '#65a30d',
                    backgroundColor: 'rgba(163, 230, 53, 0.1)',
                    fill: true,
                    tension: 0.4,
                    borderWidth: 3
                }]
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

        // Payment Distribution Chart
        const paymentCtx = document.getElementById('paymentChart').getContext('2d');
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($productLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($productData); ?>,
                    backgroundColor: ['#2563eb', '#65a30d', '#9333ea', '#d97706', '#22c55e', '#ef4444'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        function filterTable() {
            const term = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('#paymentsTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
