<?php 
require_once 'auth_check.php';
require_once 'database.php';

// Handle AJAX DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM `purchase_orders` WHERE `id` = ?");
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

// Handle AJAX STATUS UPDATE request
if (isset($_GET['action']) && $_GET['action'] === 'update_status' && isset($_GET['id']) && isset($_GET['status'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $status = trim($_GET['status']);
    $stmt = $conn->prepare("UPDATE `purchase_orders` SET `status` = ? WHERE `id` = ?");
    $stmt->bind_param('si', $status, $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

$message = '';
$messageType = '';

// Handle form-based EDIT request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_order'])) {
    $id = intval($_POST['order_id'] ?? 0);
    $supplier = trim($_POST['supplier'] ?? '');
    $order_date = trim($_POST['order_date'] ?? date('Y-m-d'));
    $expected_delivery = trim($_POST['expected_delivery'] ?? '');
    $items_count = intval($_POST['items_count'] ?? 1);
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $status = trim($_POST['status'] ?? 'pending');
    $notes = trim($_POST['notes'] ?? '');

    if ($id > 0 && $supplier !== '') {
        $stmt = $conn->prepare("UPDATE `purchase_orders` SET `supplier`=?, `items_count`=?, `total_amount`=?, `order_date`=?, `expected_delivery`=?, `notes`=?, `status`=? WHERE `id`=?");
        $stmt->bind_param('sidsssssi', $supplier, $items_count, $total_amount, $order_date, $expected_delivery, $notes, $status, $id);
        if ($stmt->execute()) {
            $message = 'Purchase order updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating order: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle form submission for adding purchase order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_order'])) {
    $supplier = trim($_POST['supplier'] ?? '');
    $order_date = trim($_POST['order_date'] ?? date('Y-m-d'));
    $expected_delivery = trim($_POST['expected_delivery'] ?? '');
    $items_count = intval($_POST['items_count'] ?? 1);
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    // Generate order number
    $order_number = 'PO-' . date('Y') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);

    if ($supplier === '') {
        $message = 'Please select a supplier.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO `purchase_orders` (`order_number`, `supplier`, `items_count`, `total_amount`, `order_date`, `expected_delivery`, `notes`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param('ssidsss', $order_number, $supplier, $items_count, $total_amount, $order_date, $expected_delivery, $notes);
        
        if ($stmt->execute()) {
            $message = 'Purchase order created successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error creating order: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Fetch purchase orders
$query = "SELECT * FROM `purchase_orders` ORDER BY order_date DESC";
$result = $conn->query($query);

// Fetch suppliers for dropdown
$suppliersQuery = "SELECT * FROM `suppliers` WHERE status = 'active' ORDER BY name";
$suppliersResult = $conn->query($suppliersQuery);
$suppliers = [];
if ($suppliersResult && $suppliersResult->num_rows > 0) {
    while ($row = $suppliersResult->fetch_assoc()) {
        $suppliers[] = $row;
    }
}

// Calculate statistics
$totalOrders = 0;
$pendingOrders = 0;
$completedOrders = 0;
$totalValue = 0;
$orders = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
        $totalOrders++;
        $totalValue += $row['total_amount'];
        if ($row['status'] === 'pending') $pendingOrders++;
        if ($row['status'] === 'completed') $completedOrders++;
    }
}

// Helper function to get badge class
function getOrderBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'badge-warning';
        case 'approved': return 'badge-info';
        case 'ordered': return 'badge-info';
        case 'received': return 'badge-info';
        case 'completed': return 'badge-success';
        case 'cancelled': return 'badge-danger';
        default: return 'badge-info';
    }
}

// Helper function to get supplier icon color
function getSupplierColor($index) {
    $colors = [
        ['bg' => '#ecfccb', 'color' => '#65a30d'],
        ['bg' => '#dbeafe', 'color' => '#2563eb'],
        ['bg' => '#f3e8ff', 'color' => '#9333ea'],
        ['bg' => '#fef3c7', 'color' => '#d97706'],
        ['bg' => '#fce7f3', 'color' => '#db2777'],
    ];
    return $colors[$index % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Orders - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Purchase Orders</h1>
                <p class="page-subtitle">Manage supplier orders and procurement</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-file-export"></i> Export
                </button>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> New Order
                </button>
            </div>
        </div>

        <?php if ($message): ?>
        <div class="alert alert-<?php echo $messageType; ?>">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
            <?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-file-invoice"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($totalOrders); ?></span>
                    <span class="stat-label">Total Orders</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($pendingOrders); ?></span>
                    <span class="stat-label">Pending Approval</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($completedOrders); ?></span>
                    <span class="stat-label">Completed</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalValue, 2); ?></span>
                    <span class="stat-label">Total Value</span>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs-container">
            <button class="tab active" onclick="filterByStatus('all')">All Orders</button>
            <button class="tab" onclick="filterByStatus('pending')">Pending</button>
            <button class="tab" onclick="filterByStatus('approved')">Approved</button>
            <button class="tab" onclick="filterByStatus('completed')">Completed</button>
        </div>

        <!-- Orders Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Purchase Orders (<?php echo $totalOrders; ?>)</h3>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search orders..." onkeyup="filterTable()">
                </div>
            </div>
            <table class="data-table" id="ordersTable">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Supplier</th>
                        <th>Items</th>
                        <th>Total Amount</th>
                        <th>Order Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($orders) > 0): ?>
                        <?php foreach ($orders as $index => $order): ?>
                        <?php $color = getSupplierColor($index); ?>
                        <tr data-id="<?php echo $order['id']; ?>" data-status="<?php echo htmlspecialchars($order['status']); ?>">
                            <td><strong>#<?php echo htmlspecialchars($order['order_number']); ?></strong></td>
                            <td>
                                <div class="supplier-cell">
                                    <div class="supplier-icon" style="background: <?php echo $color['bg']; ?>; color: <?php echo $color['color']; ?>;">
                                        <i class="fas fa-building"></i>
                                    </div>
                                    <div>
                                        <div class="supplier-name"><?php echo htmlspecialchars($order['supplier']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo number_format($order['items_count']); ?> items</td>
                            <td><strong>$<?php echo number_format($order['total_amount'], 2); ?></strong></td>
                            <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td><span class="badge <?php echo getOrderBadgeClass($order['status']); ?>"><?php echo ucfirst($order['status']); ?></span></td>
                            <td class="action-buttons">
                                <button class="action-btn" title="Edit" onclick="editOrder(<?php echo $order['id']; ?>, '<?php echo htmlspecialchars($order['supplier'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($order['order_date'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($order['expected_delivery'] ?? '', ENT_QUOTES); ?>', <?php echo $order['items_count']; ?>, <?php echo $order['total_amount']; ?>, '<?php echo htmlspecialchars($order['status'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($order['notes'] ?? '', ENT_QUOTES); ?>')"><i class="fas fa-edit"></i></button>
                                <?php if ($order['status'] === 'pending'): ?>
                                <button class="action-btn approve" title="Approve" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'approved')"><i class="fas fa-check"></i></button>
                                <?php elseif ($order['status'] === 'approved'): ?>
                                <button class="action-btn" title="Mark Ordered" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'ordered')"><i class="fas fa-shipping-fast"></i></button>
                                <?php elseif ($order['status'] === 'ordered'): ?>
                                <button class="action-btn success" title="Mark Received" onclick="updateOrderStatus(<?php echo $order['id']; ?>, 'completed')"><i class="fas fa-box-open"></i></button>
                                <?php endif; ?>
                                <button class="action-btn delete" title="Delete" onclick="deleteOrder(<?php echo $order['id']; ?>)"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 40px; color: #888;">
                                <i class="fas fa-file-invoice" style="font-size: 48px; margin-bottom: 16px; display: block; opacity: 0.3;"></i>
                                No purchase orders found. Click "New Order" to create your first order.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- New Order Modal -->
    <div class="modal-overlay" id="orderModal">
        <div class="modal" style="max-width: 700px;">
            <div class="modal-header">
                <h2>Create Purchase Order</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Supplier *</label>
                        <select name="supplier" class="form-input" required>
                            <option value="">Select Supplier</option>
                            <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo htmlspecialchars($supplier['name']); ?>"><?php echo htmlspecialchars($supplier['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Order Date *</label>
                        <input type="date" name="order_date" class="form-input" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Expected Delivery</label>
                        <input type="date" name="expected_delivery" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Number of Items</label>
                        <input type="number" name="items_count" class="form-input" min="1" value="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Total Amount ($)</label>
                    <input type="number" name="total_amount" class="form-input" step="0.01" min="0" placeholder="0.00">
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-input" rows="3" placeholder="Additional notes..."></textarea>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Order</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .alert {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .alert-success { background: rgba(163, 230, 53, 0.15); color: #a3e635; border: 1px solid rgba(163, 230, 53, 0.3); }
        .alert-error { background: rgba(239, 68, 68, 0.15); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.3); }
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
        .stat-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .stat-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .stat-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 13px; color: var(--text-muted); }

        .tabs-container {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            background: var(--bg-card);
            padding: 8px;
            border-radius: 14px;
            box-shadow: 0 4px 20px var(--shadow-color);
            border: 1px solid var(--border-color);
        }
        .tab {
            padding: 12px 24px;
            border: none;
            background: transparent;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s;
        }
        .tab:hover { color: var(--text-primary); }
        .tab.active {
            background: linear-gradient(135deg, #a3e635, #65a30d);
            color: var(--text-primary);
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
            width: 200px;
            color: var(--text-primary);
        }
        .search-box input::placeholder { color: var(--text-hint); }

        .supplier-cell { display: flex; align-items: center; gap: 12px; }
        .supplier-icon {
            width: 40px;
            height: 40px;
            background: rgba(163, 230, 53, 0.2);
            color: #a3e635;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .supplier-name { font-weight: 500; color: var(--text-primary); }
        .supplier-email { font-size: 12px; color: var(--text-muted); }

        .action-buttons { display: flex; gap: 8px; }
        .action-btn {
            width: 32px;
            height: 32px;
            border: none;
            background: var(--bg-input);
            border-radius: 8px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        .action-btn:hover { background: var(--bg-card-hover); color: var(--text-primary); }
        .action-btn.approve:hover { background: rgba(163, 230, 53, 0.3); color: #a3e635; }

        .items-container { display: flex; flex-direction: column; gap: 10px; }
        .item-row { display: flex; gap: 10px; align-items: center; }
        .btn-remove {
            width: 36px;
            height: 36px;
            border: none;
            background: rgba(239, 68, 68, 0.15);
            color: #f87171;
            border-radius: 8px;
            cursor: pointer;
        }

        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.7);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
            backdrop-filter: blur(8px);
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--bg-card);
            border-radius: 20px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px var(--shadow-color);
            animation: modalSlide 0.3s ease;
            border: 1px solid var(--border-color);
        }
        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px;
            border-bottom: 1px solid var(--border-color);
        }
        .modal-header h2 { font-size: 20px; font-weight: 600; color: var(--text-primary); }
        .modal-close {
            width: 36px; height: 36px;
            border: none;
            background: var(--bg-input);
            border-radius: 10px;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.2s;
        }
        .modal-close:hover { background: var(--bg-card-hover); color: var(--text-primary); }
        .modal form { padding: 24px; }
        .modal .form-label { color: var(--text-secondary); font-weight: 500; margin-bottom: 8px; display: block; }
        .modal .form-input {
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            color: var(--text-primary);
            border-radius: 10px;
            padding: 12px 16px;
            width: 100%;
            font-size: 14px;
            transition: all 0.2s;
        }
        .modal .form-input:focus {
            outline: none;
            border-color: #a3e635;
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 3px rgba(163, 230, 53, 0.15);
        }
        .modal .form-input::placeholder { color: var(--text-hint); }
        .modal .form-input option { background: var(--bg-card); color: var(--text-primary); }
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }
        textarea.form-input { resize: vertical; min-height: 60px; }
    </style>

    <script>
        function openModal() { document.getElementById('orderModal').classList.add('active'); }
        function closeModal() { document.getElementById('orderModal').classList.remove('active'); }
        document.getElementById('orderModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        let currentFilter = 'all';

        function filterByStatus(status) {
            currentFilter = status;
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            event.target.classList.add('active');
            filterTable();
        }

        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('ordersTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent.toLowerCase();
                const status = row.getAttribute('data-status') || '';
                
                const matchesSearch = text.includes(searchInput);
                const matchesStatus = currentFilter === 'all' || status === currentFilter;
                
                row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
            }
        }
        
        // Edit Modal Functions
        function openEditModal() {
            document.getElementById('editOrderModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editOrderModal').classList.remove('active');
        }
        document.getElementById('editOrderModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });
        
        // Edit Order
        function editOrder(id, supplier, orderDate, expectedDelivery, itemsCount, totalAmount, status, notes) {
            document.getElementById('edit_order_id').value = id;
            document.getElementById('edit_supplier').value = supplier;
            document.getElementById('edit_order_date').value = orderDate;
            document.getElementById('edit_expected_delivery').value = expectedDelivery;
            document.getElementById('edit_items_count').value = itemsCount;
            document.getElementById('edit_total_amount').value = totalAmount;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_notes').value = notes;
            openEditModal();
        }
        
        // Delete Order
        function deleteOrder(id) {
            if (confirm('Are you sure you want to delete this purchase order?')) {
                fetch('purchase_order.php?action=delete&id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const row = document.querySelector(`tr[data-id="${id}"]`);
                            if (row) {
                                row.style.animation = 'fadeOut 0.3s ease forwards';
                                setTimeout(() => row.remove(), 300);
                            }
                        } else {
                            alert('Failed to delete order');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting order');
                    });
            }
        }
        
        // Update Order Status
        function updateOrderStatus(id, newStatus) {
            if (confirm(`Are you sure you want to update the status to "${newStatus}"?`)) {
                fetch(`purchase_order.php?action=update_status&id=${id}&status=${newStatus}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to update status');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error updating status');
                    });
            }
        }
    </script>
    
    <!-- Edit Order Modal -->
    <div class="modal-overlay" id="editOrderModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Purchase Order</h2>
                <button class="modal-close" onclick="closeEditModal()">×</button>
            </div>
            <form method="POST" action="purchase_order.php">
                <input type="hidden" name="edit_order" value="1">
                <input type="hidden" name="order_id" id="edit_order_id">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Supplier *</label>
                        <input type="text" name="supplier" id="edit_supplier" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Items Count</label>
                        <input type="number" name="items_count" id="edit_items_count" class="form-input" min="1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Total Amount</label>
                        <input type="number" name="total_amount" id="edit_total_amount" class="form-input" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-input">
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="ordered">Ordered</option>
                            <option value="received">Received</option>
                            <option value="completed">Completed</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Order Date</label>
                        <input type="date" name="order_date" id="edit_order_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expected Delivery</label>
                        <input type="date" name="expected_delivery" id="edit_expected_delivery" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" id="edit_notes" class="form-input" rows="2"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                </div>
            </form>
        </div>
    </div>
    
    <style>
        @keyframes fadeOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(-20px); }
        }
        .action-btn.delete:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.4);
            color: #ef4444;
        }
        .action-btn.success:hover {
            background: rgba(34, 197, 94, 0.2);
            border-color: rgba(34, 197, 94, 0.4);
            color: #22c55e;
        }
        .action-btn.approve:hover {
            background: rgba(59, 130, 246, 0.2);
            border-color: rgba(59, 130, 246, 0.4);
            color: #3b82f6;
        }
    </style>
</body>
</html>
