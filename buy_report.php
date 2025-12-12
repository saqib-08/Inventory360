<?php
require_once 'auth_check.php';
require_once 'database.php';

// Fetch inventory data as purchase data
$query = "SELECT * FROM `inventory3` ORDER BY date DESC";
$result = $conn->query($query);

// Calculate statistics
$totalPurchases = 0;
$totalSpent = 0;
$products = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
        $totalPurchases++;
        $totalSpent += $row['quantity'] * $row['price'];
    }
}

// Get monthly purchase data for chart
$monthlyPurchases = [];
$monthLabels = [];
$purchasesByMonth = $conn->query("SELECT 
    DATE_FORMAT(date, '%b') as month, 
    DATE_FORMAT(date, '%Y-%m') as month_key,
    SUM(quantity * price) as total 
    FROM inventory3 
    GROUP BY month_key 
    ORDER BY month_key DESC 
    LIMIT 6");
if ($purchasesByMonth && $purchasesByMonth->num_rows > 0) {
    while ($row = $purchasesByMonth->fetch_assoc()) {
        array_unshift($monthLabels, $row['month']);
        array_unshift($monthlyPurchases, floatval($row['total'] ?? 0));
    }
}
while (count($monthLabels) < 6) {
    array_unshift($monthLabels, '');
    array_unshift($monthlyPurchases, 0);
}

// Get brand distribution for pie chart
$brandData = [];
$brandLabels = [];
$brandQuery = $conn->query("SELECT brand_name, SUM(quantity * price) as total FROM inventory3 GROUP BY brand_name ORDER BY total DESC LIMIT 4");
if ($brandQuery && $brandQuery->num_rows > 0) {
    while ($row = $brandQuery->fetch_assoc()) {
        $brandLabels[] = $row['brand_name'] ?: 'Other';
        $brandData[] = floatval($row['total']);
    }
}
if (empty($brandData)) {
    $brandLabels = ['No Data'];
    $brandData = [1];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Report - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Purchase Report</h1>
                <p class="page-subtitle">Track all incoming stock purchases</p>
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
            <div class="stat-card highlight">
                <div class="stat-icon blue">
                    <i class="fas fa-shopping-basket"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalSpent, 2); ?></span>
                    <span class="stat-label">Total Purchases</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalPurchases; ?></span>
                    <span class="stat-label">Purchase Orders</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-building"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo count(array_unique(array_column($products, 'brand_name'))); ?></span>
                    <span class="stat-label">Suppliers</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo $totalPurchases > 0 ? number_format($totalSpent / $totalPurchases, 2) : '0.00'; ?></span>
                    <span class="stat-label">Avg Order Value</span>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Purchase Trends</h3>
                </div>
                <canvas id="purchaseChart" height="200"></canvas>
            </div>
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Top Suppliers</h3>
                </div>
                <canvas id="supplierChart" height="200"></canvas>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards">
            <div class="summary-card">
                <div class="summary-header">
                    <span>Net Sales</span>
                    <span class="summary-value">$<?php echo number_format($totalSpent * 0.7, 2); ?></span>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-header">
                    <span>Gross Sales</span>
                    <span class="summary-value">$<?php echo number_format($totalSpent * 0.85, 2); ?></span>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-header">
                    <span>Discounts</span>
                    <span class="summary-value negative">-$<?php echo number_format($totalSpent * 0.05, 2); ?></span>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-header">
                    <span>Tax Amount</span>
                    <span class="summary-value">$<?php echo number_format($totalSpent * 0.08, 2); ?></span>
                </div>
            </div>
        </div>

        <!-- Purchase Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Purchase History</h3>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterTable()">
                </div>
            </div>
            <table class="data-table" id="purchaseTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Quantity</th>
                        <th>Unit Cost</th>
                        <th>Total Cost</th>
                        <th>Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $row): ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <div class="product-icon"><i class="fas fa-box"></i></div>
                                    <span><?php echo htmlspecialchars($row['product']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['brand_name']); ?></td>
                            <td><?php echo $row['quantity']; ?> units</td>
                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                            <td><strong>$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td><span class="badge badge-success">Received</span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="empty-state"><i class="fas fa-inbox"></i><br>No purchases found</td></tr>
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
            background: linear-gradient(90deg, #60a5fa, #3b82f6);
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
        .stat-card.highlight {
            background: linear-gradient(135deg, rgba(96, 165, 250, 0.2), rgba(59, 130, 246, 0.15));
            border-color: rgba(96, 165, 250, 0.3);
        }
        .stat-card.highlight::before {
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
            font-size: 26px; 
            font-weight: 700; 
            color: var(--text-primary);
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .stat-label { font-size: 13px; color: var(--text-muted); font-weight: 500; }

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

        .summary-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }
        .summary-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 14px;
            padding: 20px;
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
            border-top: 3px solid #a3e635;
            transition: all 0.3s ease;
        }
        .summary-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px var(--shadow-color);
        }
        .summary-header {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .summary-header span:first-child {
            font-size: 13px;
            color: var(--text-muted);
            font-weight: 500;
        }
        .summary-value {
            font-size: 22px;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }
        .summary-value.negative { color: #f87171; }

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
            border-color: #60a5fa;
            box-shadow: 0 0 0 3px rgba(96, 165, 250, 0.15);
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
            background: rgba(96, 165, 250, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #60a5fa;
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
        }
    </style>

    <script>
        // Purchase Trends Chart
        const purchaseCtx = document.getElementById('purchaseChart').getContext('2d');
        new Chart(purchaseCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthLabels); ?>,
                datasets: [{
                    label: 'Purchases',
                    data: <?php echo json_encode($monthlyPurchases); ?>,
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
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

        // Supplier Chart
        const supplierCtx = document.getElementById('supplierChart').getContext('2d');
        new Chart(supplierCtx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($brandLabels); ?>,
                datasets: [{
                    data: <?php echo json_encode($brandData); ?>,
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
            document.querySelectorAll('#purchaseTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
