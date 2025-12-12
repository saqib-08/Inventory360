<?php
require_once 'auth_check.php';
require_once 'database.php';

// Get username for greeting
$username = $_SESSION['username'] ?? 'User';
$firstLetter = strtoupper(substr($username, 0, 1));

$totalProducts = 0;
$totalSales = 0;
$totalRevenue = 0;
$pendingOrders = 0;
$totalCustomers = 0;
$lowStockItems = 0;
$recentActivity = [];

if ($conn->connect_error === null) {
    // Get inventory stats
    $result = $conn->query("SELECT COUNT(*) as count, SUM(quantity) as total FROM inventory3");
    if ($result && $row = $result->fetch_assoc()) {
        $totalProducts = $row['count'] ?? 0;
    }
    
    // Get sales stats
    $result2 = $conn->query("SELECT COUNT(*) as count, SUM(price * quantity) as revenue FROM sell_inventory");
    if ($result2 && $row2 = $result2->fetch_assoc()) {
        $totalSales = $row2['count'] ?? 0;
        $totalRevenue = $row2['revenue'] ?? 0;
    }
    
    // Get pending dispatch orders
    $result3 = $conn->query("SELECT COUNT(*) as count FROM dispatch_orders WHERE status IN ('pending', 'processing')");
    if ($result3 && $row3 = $result3->fetch_assoc()) {
        $pendingOrders = $row3['count'] ?? 0;
    }
    
    // Get total customers
    $result4 = $conn->query("SELECT COUNT(*) as count FROM customers");
    if ($result4 && $row4 = $result4->fetch_assoc()) {
        $totalCustomers = $row4['count'] ?? 0;
    }
    
    // Get low stock items
    $result5 = $conn->query("SELECT COUNT(*) as count FROM inventory3 WHERE quantity < 10 AND quantity > 0");
    if ($result5 && $row5 = $result5->fetch_assoc()) {
        $lowStockItems = $row5['count'] ?? 0;
    }
    
    // Get recent inventory activity
    $result6 = $conn->query("SELECT brand_name, model, product, date FROM inventory3 ORDER BY date DESC LIMIT 4");
    if ($result6 && $result6->num_rows > 0) {
        while ($row = $result6->fetch_assoc()) {
            $recentActivity[] = $row;
        }
    }
    
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory360 - Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="page-header">
            <div>
                <h1 class="page-title">Hello <?php echo htmlspecialchars($username); ?> 👋</h1>
                <p class="page-subtitle">Here's what's happening with your inventory today</p>
            </div>
            <div class="header-actions">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" placeholder="Search anything..." class="form-control" style="padding-left: 45px;">
                </div>
            </div>
        </header>

        <!-- Quick Stats -->
        <div class="stats-grid">
            <div class="glass-card stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($totalProducts); ?></h3>
                    <p>Total Products</p>
                </div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> Active
                </div>
            </div>
            <div class="glass-card stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($totalSales); ?></h3>
                    <p>Total Sales</p>
                </div>
                <div class="stat-trend positive">
                    <i class="fas fa-arrow-up"></i> Growing
                </div>
            </div>
            <div class="glass-card stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-content">
                    <h3>$<?php echo number_format($totalRevenue, 0); ?></h3>
                    <p>Total Revenue</p>
                </div>
                <div class="stat-trend positive">
                    <i class="fas fa-chart-line"></i> On track
                </div>
            </div>
            <div class="glass-card stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="stat-content">
                    <h3><?php echo number_format($pendingOrders); ?></h3>
                    <p>Pending Orders</p>
                </div>
                <div class="stat-trend <?php echo $pendingOrders > 5 ? 'warning' : 'positive'; ?>">
                    <i class="fas fa-clock"></i> <?php echo $pendingOrders > 5 ? 'Busy' : 'Manageable'; ?>
                </div>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Sales Chart -->
            <div class="glass-card chart-card">
                <div class="card-header">
                    <div>
                        <h3>Sales Overview</h3>
                        <p>Monthly performance</p>
                    </div>
                    <div class="card-icon blue">
                        <i class="fas fa-chart-line"></i>
                    </div>
                </div>
                <div class="chart-container">
                    <div class="chart-bar" style="height: 60%;"><span>Jan</span></div>
                    <div class="chart-bar" style="height: 80%;"><span>Feb</span></div>
                    <div class="chart-bar" style="height: 45%;"><span>Mar</span></div>
                    <div class="chart-bar" style="height: 90%;"><span>Apr</span></div>
                    <div class="chart-bar" style="height: 70%;"><span>May</span></div>
                    <div class="chart-bar" style="height: 85%;"><span>Jun</span></div>
                    <div class="chart-bar" style="height: 65%;"><span>Jul</span></div>
                    <div class="chart-bar" style="height: 95%;"><span>Aug</span></div>
                    <div class="chart-bar" style="height: 75%;"><span>Sep</span></div>
                    <div class="chart-bar" style="height: 88%;"><span>Oct</span></div>
                    <div class="chart-bar" style="height: 55%;"><span>Nov</span></div>
                    <div class="chart-bar active" style="height: 100%;"><span>Dec</span></div>
                </div>
            </div>

            <!-- Progress Card -->
            <div class="glass-card progress-card">
                <div class="card-header">
                    <div>
                        <h3>Monthly Target</h3>
                        <p>Sales goal progress</p>
                    </div>
                    <div class="progress-value">78%</div>
                </div>
                <div class="progress-bar-wrapper">
                    <div class="progress-bar" style="width: 78%;"></div>
                </div>
                <div class="progress-labels">
                    <span>$0</span>
                    <span>$50,000</span>
                    <span>$100,000</span>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="glass-card activity-card">
                <div class="card-header">
                    <div>
                        <h3>Recent Activity</h3>
                        <p>Latest inventory updates</p>
                    </div>
                    <a href="dispatch_order.php" class="view-all-link">View All <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="activity-list">
                    <?php if (count($recentActivity) > 0): ?>
                        <?php foreach ($recentActivity as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="fas fa-car"></i>
                            </div>
                            <div class="activity-info">
                                <h4><?php echo htmlspecialchars($activity['brand_name'] . ' ' . $activity['model']); ?></h4>
                                <p><?php echo htmlspecialchars($activity['product']); ?> • <?php echo date('M d, Y', strtotime($activity['date'])); ?></p>
                            </div>
                            <div class="activity-status completed">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="activity-item" style="justify-content: center;">
                            <p class="text-muted">No recent activity</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="glass-card mini-stat-card">
                <div class="mini-stat-icon warning">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="mini-stat-content">
                    <h3><?php echo number_format($lowStockItems); ?></h3>
                    <p>Low Stock Alerts</p>
                </div>
                <span class="badge <?php echo $lowStockItems > 0 ? 'badge-warning' : 'badge-success'; ?>">
                    <?php echo $lowStockItems > 0 ? 'Needs attention' : 'All good'; ?>
                </span>
            </div>

            <div class="glass-card mini-stat-card">
                <div class="mini-stat-icon purple">
                    <i class="fas fa-users"></i>
                </div>
                <div class="mini-stat-content">
                    <h3><?php echo number_format($totalCustomers); ?></h3>
                    <p>Total Customers</p>
                </div>
                <span class="badge badge-success">
                    Active accounts
                </span>
            </div>
        </div>
    </main>

    <style>
        /* Dashboard Specific Styles */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 25px;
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
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .stat-icon.green { background: linear-gradient(135deg, rgba(34, 197, 94, 0.2), rgba(34, 197, 94, 0.1)); color: #4ade80; }
        .stat-icon.blue { background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(59, 130, 246, 0.1)); color: #60a5fa; }
        .stat-icon.purple { background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(139, 92, 246, 0.1)); color: #a78bfa; }
        .stat-icon.orange { background: linear-gradient(135deg, rgba(249, 115, 22, 0.2), rgba(249, 115, 22, 0.1)); color: #fb923c; }

        .stat-content h3 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
            line-height: 1.2;
        }

        .stat-content p {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .stat-trend {
            position: absolute;
            top: 20px;
            right: 20px;
            font-size: 12px;
            padding: 5px 10px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-trend.positive { background: rgba(34, 197, 94, 0.15); color: #4ade80; }
        .stat-trend.warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
        }

        .glass-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 25px;
        }

        .glass-card .card-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
        }

        .glass-card .card-header p {
            font-size: 13px;
            color: var(--text-muted);
            margin-top: 4px;
        }

        .card-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }

        .card-icon.blue { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }

        /* Chart Card */
        .chart-card {
            grid-column: span 2;
        }

        .chart-container {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            height: 180px;
            padding-top: 20px;
        }

        .chart-bar {
            flex: 1;
            background: linear-gradient(to top, rgba(59, 130, 246, 0.8), rgba(139, 92, 246, 0.8));
            border-radius: 8px 8px 0 0;
            min-height: 20px;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .chart-bar span {
            text-align: center;
            font-size: 10px;
            color: var(--text-muted);
            padding: 8px 0;
            position: absolute;
            bottom: -25px;
            left: 0;
            right: 0;
        }

        .chart-bar:hover, .chart-bar.active {
            background: linear-gradient(to top, #3b82f6, #8b5cf6);
            transform: scaleY(1.05);
            transform-origin: bottom;
            box-shadow: 0 -4px 20px rgba(59, 130, 246, 0.4);
        }

        /* Progress Card */
        .progress-card .progress-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .progress-bar-wrapper {
            height: 10px;
            background: var(--bg-input);
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6);
            border-radius: 10px;
            transition: width 1s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 0 15px rgba(59, 130, 246, 0.5);
        }

        .progress-labels {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Activity Card */
        .activity-card {
            grid-row: span 2;
        }

        .view-all-link {
            color: #60a5fa;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
        }

        .view-all-link:hover {
            color: #93c5fd;
            gap: 10px;
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 14px;
            background: var(--bg-card);
            border-radius: 12px;
            transition: all 0.3s ease;
        }

        .activity-item:hover {
            background: var(--bg-card-hover);
            transform: translateX(5px);
        }

        .activity-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(139, 92, 246, 0.2));
            display: flex;
            align-items: center;
            justify-content: center;
            color: #60a5fa;
            font-size: 18px;
        }

        .activity-info {
            flex: 1;
        }

        .activity-info h4 {
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 4px;
        }

        .activity-info p {
            font-size: 12px;
            color: var(--text-muted);
        }

        .activity-status {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
        }

        .activity-status.completed {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: var(--text-primary);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.4);
        }

        /* Mini Stat Cards */
        .mini-stat-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 30px 25px;
        }

        .mini-stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 20px;
        }

        .mini-stat-icon.warning { background: rgba(245, 158, 11, 0.15); color: #fbbf24; }
        .mini-stat-icon.purple { background: rgba(139, 92, 246, 0.15); color: #a78bfa; }

        .mini-stat-content h3 {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .mini-stat-content p {
            font-size: 14px;
            color: var(--text-muted);
            margin-top: 5px;
            margin-bottom: 15px;
        }

        /* Responsive */
        @media (max-width: 1400px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .dashboard-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .chart-card {
                grid-column: span 2;
            }
            .activity-card {
                grid-column: span 2;
                grid-row: span 1;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
            .chart-card, .activity-card {
                grid-column: span 1;
            }
            .page-header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            .header-actions {
                width: 100%;
            }
            .search-box {
                max-width: 100%;
                width: 100%;
            }
        }
    </style>

    <script>
        // Animate chart bars on load
        document.querySelectorAll('.chart-bar').forEach((bar, index) => {
            const height = bar.style.height;
            bar.style.height = '0';
            setTimeout(() => {
                bar.style.height = height;
            }, 100 * index);
        });

        // Animate progress bar
        const progressBar = document.querySelector('.progress-bar');
        if (progressBar) {
            const width = progressBar.style.width;
            progressBar.style.width = '0';
            setTimeout(() => {
                progressBar.style.width = width;
            }, 500);
        }
    </script>
</body>
</html>
