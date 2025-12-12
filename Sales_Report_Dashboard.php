<?php
require_once 'auth_check.php';
require_once 'database.php';

// Update inventory based on sales
$query_update = "UPDATE inventory3 i
LEFT JOIN sell_inventory s ON i.model = s.model
SET i.quantity = i.quantity - IFNULL(s.quantity, 0)
WHERE i.quantity >= IFNULL(s.quantity, 0)";

// Fetch stock data
$query = "SELECT * FROM `inventory3` ORDER BY date DESC";
$result = $conn->query($query);

// Get sales data for comparison
$query_sales = "SELECT * FROM `sell_inventory` ORDER BY date DESC";
$result_sales = $conn->query($query_sales);

// Calculate statistics
$totalStock = 0;
$totalStockValue = 0;
$totalSalesValue = 0;
$lowStock = 0;
$outOfStock = 0;
$products = [];
$sales = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
        $totalStock += $row['quantity'];
        $totalStockValue += $row['quantity'] * $row['price'];
        if ($row['quantity'] == 0) $outOfStock++;
        elseif ($row['quantity'] < 10) $lowStock++;
    }
}

if ($result_sales && $result_sales->num_rows > 0) {
    while ($row = $result_sales->fetch_assoc()) {
        $sales[] = $row;
        $totalSalesValue += $row['quantity'] * $row['price'];
    }
}

// Get weekly sales data for current month
$weeklyData = [0, 0, 0, 0];
$query_weekly = "SELECT 
    WEEK(date, 1) - WEEK(DATE_SUB(date, INTERVAL DAYOFMONTH(date)-1 DAY), 1) + 1 as week_num,
    SUM(quantity * price) as total
    FROM sell_inventory 
    WHERE MONTH(date) = MONTH(CURRENT_DATE()) AND YEAR(date) = YEAR(CURRENT_DATE())
    GROUP BY week_num
    ORDER BY week_num";
$result_weekly = $conn->query($query_weekly);
if ($result_weekly) {
    while ($row = $result_weekly->fetch_assoc()) {
        $weekNum = min(4, max(1, (int)$row['week_num']));
        $weeklyData[$weekNum - 1] = (float)$row['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Dashboard - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Reports Dashboard</h1>
                <p class="page-subtitle">Comprehensive overview of stock and sales</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-calendar"></i> Last 30 Days
                </button>
                <button class="btn btn-primary">
                    <i class="fas fa-download"></i> Export Report
                </button>
            </div>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($totalStock); ?></span>
                    <span class="stat-label">Total Stock Units</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-warehouse"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalStockValue, 2); ?></span>
                    <span class="stat-label">Stock Value</span>
                </div>
            </div>
            <div class="stat-card highlight">
                <div class="stat-icon purple">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalSalesValue, 2); ?></span>
                    <span class="stat-label">Total Sales</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $lowStock; ?></span>
                    <span class="stat-label">Low Stock Alerts</span>
                </div>
            </div>
        </div>

        <!-- Report Links -->
        <div class="report-links">
            <a href="sell_dashboard.php" class="report-link">
                <div class="report-icon green"><i class="fas fa-dollar-sign"></i></div>
                <div class="report-info">
                    <h4>Sales Report</h4>
                    <p>View detailed sales transactions</p>
                </div>
                <i class="fas fa-arrow-right"></i>
            </a>
            <a href="inventory_report.php" class="report-link">
                <div class="report-icon blue"><i class="fas fa-box"></i></div>
                <div class="report-info">
                    <h4>Inventory Report</h4>
                    <p>Check current stock levels</p>
                </div>
                <i class="fas fa-arrow-right"></i>
            </a>
            <a href="buy_report.php" class="report-link">
                <div class="report-icon purple"><i class="fas fa-shopping-basket"></i></div>
                <div class="report-info">
                    <h4>Purchase Report</h4>
                    <p>Track incoming purchases</p>
                </div>
                <i class="fas fa-arrow-right"></i>
            </a>
            <a href="payment_report.php" class="report-link">
                <div class="report-icon orange"><i class="fas fa-credit-card"></i></div>
                <div class="report-info">
                    <h4>Payment Report</h4>
                    <p>View payment transactions</p>
                </div>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Charts Row -->
        <div class="charts-row">
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Stock Overview</h3>
                </div>
                <canvas id="stockChart" height="200"></canvas>
            </div>
            <div class="card chart-card">
                <div class="card-header">
                    <h3 class="card-title">Sales Performance</h3>
                </div>
                <canvas id="salesChart" height="200"></canvas>
            </div>
        </div>

        <!-- Stock Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Current Stock Status</h3>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search..." onkeyup="filterTable()">
                </div>
            </div>
            <table class="data-table" id="stockTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Model</th>
                        <th>In Stock</th>
                        <th>Unit Price</th>
                        <th>Total Value</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $row): 
                            $qty = $row['quantity'];
                            $statusLabel = $qty > 10 ? 'Good' : ($qty > 0 ? 'Low' : 'Out');
                            $statusClass = $qty > 10 ? 'success' : ($qty > 0 ? 'warning' : 'danger');
                        ?>
                        <tr>
                            <td>
                                <div class="product-cell">
                                    <div class="product-icon"><i class="fas fa-cube"></i></div>
                                    <span><?php echo htmlspecialchars($row['product']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['brand_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['model']); ?></td>
                            <td><strong><?php echo $row['quantity']; ?></strong></td>
                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                            <td>$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></td>
                            <td><span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="empty-state"><i class="fas fa-inbox"></i><br>No data available</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
            backdrop-filter: blur(10px);
        }
        .stat-card.highlight {
            background: linear-gradient(135deg, rgba(147, 51, 234, 0.2), rgba(124, 58, 237, 0.15));
            border-color: rgba(147, 51, 234, 0.3);
        }
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .stat-icon.blue { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .stat-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .stat-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .stat-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 13px; color: var(--text-muted); }

        .report-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .report-link {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 20px;
            background: var(--bg-card);
            border-radius: 16px;
            text-decoration: none;
            color: var(--text-primary);
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
            transition: all 0.3s;
        }
        .report-link:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px var(--shadow-color);
            border-color: rgba(163, 230, 53, 0.3);
        }
        .report-icon {
            width: 50px;
            height: 50px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
        }
        .report-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .report-icon.blue { background: rgba(96, 165, 250, 0.2); color: #60a5fa; }
        .report-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .report-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .report-info { flex: 1; }
        .report-info h4 { font-size: 15px; font-weight: 600; margin-bottom: 4px; color: var(--text-primary); }
        .report-info p { font-size: 13px; color: var(--text-muted); }
        .report-link > i { color: var(--text-hint); transition: all 0.3s; }
        .report-link:hover > i { color: #a3e635; }

        .charts-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .chart-card {
            padding: 24px;
        }

        .search-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--bg-input);
            padding: 10px 16px;
            border-radius: 10px;
            border: 1px solid var(--border-color);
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
            background: var(--bg-input);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
        }
        .empty-state { text-align: center; padding: 60px; color: var(--text-muted); font-size: 40px; }
    </style>

    <script>
        // Stock Chart
        const stockCtx = document.getElementById('stockChart').getContext('2d');
        new Chart(stockCtx, {
            type: 'doughnut',
            data: {
                labels: ['In Stock', 'Low Stock', 'Out of Stock'],
                datasets: [{
                    data: [<?php echo count($products) - $lowStock - $outOfStock; ?>, <?php echo $lowStock; ?>, <?php echo $outOfStock; ?>],
                    backgroundColor: ['#65a30d', '#d97706', '#dc2626'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Sales Chart - Dynamic weekly data
        const weeklyData = <?php echo json_encode($weeklyData); ?>;
        const salesCtx = document.getElementById('salesChart').getContext('2d');
        new Chart(salesCtx, {
            type: 'bar',
            data: {
                labels: ['Week 1', 'Week 2', 'Week 3', 'Week 4'],
                datasets: [{
                    label: 'Sales',
                    data: weeklyData,
                    backgroundColor: '#a3e635',
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            display: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                }
            }
        });

        function filterTable() {
            const term = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('#stockTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
