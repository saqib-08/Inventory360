<?php 
require_once 'auth_check.php';
require_once 'database.php';

// Handle AJAX DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM `dispatch_orders` WHERE `id` = ?");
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
    $stmt = $conn->prepare("UPDATE `dispatch_orders` SET `status` = ? WHERE `id` = ?");
    $stmt->bind_param('si', $status, $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

$message = '';
$messageType = '';

// Handle form-based EDIT request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_dispatch'])) {
    $id = intval($_POST['dispatch_id'] ?? 0);
    $customer_name = trim($_POST['customer_name'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $carrier = trim($_POST['carrier'] ?? '');
    $delivery_date = trim($_POST['delivery_date'] ?? '');
    $items_count = intval($_POST['items_count'] ?? 1);
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $status = trim($_POST['status'] ?? 'pending');
    $notes = trim($_POST['notes'] ?? '');

    if ($id > 0 && $customer_name !== '') {
        $stmt = $conn->prepare("UPDATE `dispatch_orders` SET `customer_name`=?, `items_count`=?, `total_amount`=?, `shipping_address`=?, `carrier`=?, `delivery_date`=?, `notes`=?, `status`=? WHERE `id`=?");
        $stmt->bind_param('sidsssssi', $customer_name, $items_count, $total_amount, $shipping_address, $carrier, $delivery_date, $notes, $status, $id);
        if ($stmt->execute()) {
            $message = 'Dispatch order updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating dispatch: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle form submission for adding dispatch order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_dispatch'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $shipping_address = trim($_POST['shipping_address'] ?? '');
    $carrier = trim($_POST['carrier'] ?? '');
    $delivery_date = trim($_POST['delivery_date'] ?? '');
    $items_count = intval($_POST['items_count'] ?? 1);
    $total_amount = floatval($_POST['total_amount'] ?? 0);
    $notes = trim($_POST['notes'] ?? '');
    
    // Generate order number
    $order_number = 'DO-' . date('Y') . '-' . str_pad(rand(1, 999), 3, '0', STR_PAD_LEFT);
    $order_date = date('Y-m-d');

    if ($customer_name === '' || $shipping_address === '') {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO `dispatch_orders` (`order_number`, `customer_name`, `items_count`, `total_amount`, `shipping_address`, `carrier`, `order_date`, `delivery_date`, `notes`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
        $stmt->bind_param('ssidsssss', $order_number, $customer_name, $items_count, $total_amount, $shipping_address, $carrier, $order_date, $delivery_date, $notes);
        
        if ($stmt->execute()) {
            $message = 'Dispatch order created successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error creating dispatch: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Fetch dispatch orders
$query = "SELECT * FROM `dispatch_orders` ORDER BY order_date DESC";
$result = $conn->query($query);

// Calculate statistics
$pendingCount = 0;
$processingCount = 0;
$inTransitCount = 0;
$deliveredCount = 0;
$dispatches = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $dispatches[] = $row;
        switch ($row['status']) {
            case 'pending': $pendingCount++; break;
            case 'processing': $processingCount++; break;
            case 'shipped':
            case 'in_transit': $inTransitCount++; break;
            case 'delivered': $deliveredCount++; break;
        }
    }
}

// Helper function to get initials
function getDispatchInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) $initials .= strtoupper($word[0]);
    }
    return substr($initials, 0, 2);
}

// Helper function to get avatar color based on index
function getDispatchAvatarColor($index) {
    $colors = [
        'linear-gradient(135deg, #a3e635, #65a30d)',
        'linear-gradient(135deg, #60a5fa, #3b82f6)',
        'linear-gradient(135deg, #f472b6, #ec4899)',
        'linear-gradient(135deg, #facc15, #eab308)',
        'linear-gradient(135deg, #34d399, #10b981)',
    ];
    return $colors[$index % count($colors)];
}

// Helper function to get badge class
function getDispatchBadgeClass($status) {
    switch ($status) {
        case 'pending': return 'badge-danger';
        case 'processing': return 'badge-warning';
        case 'shipped': return 'badge-info';
        case 'in_transit': return 'badge-info';
        case 'delivered': return 'badge-success';
        case 'cancelled': return 'badge-danger';
        default: return 'badge-info';
    }
}

// Helper function to format status
function formatStatus($status) {
    return ucwords(str_replace('_', ' ', $status));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dispatch Orders - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Dispatch Orders</h1>
                <p class="page-subtitle">Manage shipping and deliveries</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-print"></i> Print Labels
                </button>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> New Dispatch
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
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($pendingCount); ?></span>
                    <span class="stat-label">Pending</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($processingCount); ?></span>
                    <span class="stat-label">Processing</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-truck"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($inTransitCount); ?></span>
                    <span class="stat-label">In Transit</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($deliveredCount); ?></span>
                    <span class="stat-label">Delivered</span>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="card">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label">Search Orders</label>
                    <input type="text" class="form-input" id="searchInput" placeholder="Search by order ID, customer, tracking..." onkeyup="filterTable()">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-input" id="statusFilter" onchange="filterTable()">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="processing">Processing</option>
                        <option value="shipped">Shipped</option>
                        <option value="in_transit">In Transit</option>
                        <option value="delivered">Delivered</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Dispatch Queue (<?php echo count($dispatches); ?>)</h3>
                <div class="header-actions">
                    <button class="btn btn-secondary" style="padding: 8px 12px;"><i class="fas fa-filter"></i></button>
                    <button class="btn btn-secondary" style="padding: 8px 12px;"><i class="fas fa-download"></i></button>
                </div>
            </div>
            <table class="data-table" id="dispatchTable">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Items</th>
                        <th>Shipping Address</th>
                        <th>Carrier</th>
                        <th>Status</th>
                        <th>Expected</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($dispatches) > 0): ?>
                        <?php foreach ($dispatches as $index => $dispatch): ?>
                        <tr data-id="<?php echo $dispatch['id']; ?>" data-status="<?php echo htmlspecialchars($dispatch['status']); ?>">
                            <td><strong>#<?php echo htmlspecialchars($dispatch['order_number']); ?></strong></td>
                            <td>
                                <div class="customer-cell">
                                    <div class="customer-avatar" style="background: <?php echo getDispatchAvatarColor($index); ?>;">
                                        <?php echo getDispatchInitials($dispatch['customer_name']); ?>
                                    </div>
                                    <span><?php echo htmlspecialchars($dispatch['customer_name']); ?></span>
                                </div>
                            </td>
                            <td><?php echo number_format($dispatch['items_count']); ?> items</td>
                            <td class="address-cell"><?php echo htmlspecialchars($dispatch['shipping_address']); ?></td>
                            <td>
                                <?php if ($dispatch['carrier']): ?>
                                <span class="carrier-badge <?php echo strtolower($dispatch['carrier']); ?>"><?php echo htmlspecialchars($dispatch['carrier']); ?></span>
                                <?php else: ?>
                                <span style="color: #888;">Not assigned</span>
                                <?php endif; ?>
                            </td>
                            <td><span class="badge <?php echo getDispatchBadgeClass($dispatch['status']); ?>"><?php echo formatStatus($dispatch['status']); ?></span></td>
                            <td><?php echo $dispatch['delivery_date'] ? date('M d, Y', strtotime($dispatch['delivery_date'])) : 'TBD'; ?></td>
                            <td class="action-buttons">
                                <?php if ($dispatch['tracking_number']): ?>
                                <button class="action-btn" title="Track"><i class="fas fa-map-marker-alt"></i></button>
                                <?php endif; ?>
                                <button class="action-btn" title="Edit" onclick="editDispatch(<?php echo $dispatch['id']; ?>, '<?php echo htmlspecialchars($dispatch['customer_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dispatch['shipping_address'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dispatch['carrier'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dispatch['delivery_date'], ENT_QUOTES); ?>', <?php echo $dispatch['items_count']; ?>, <?php echo $dispatch['total_amount']; ?>, '<?php echo htmlspecialchars($dispatch['status'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dispatch['notes'] ?? '', ENT_QUOTES); ?>')"><i class="fas fa-edit"></i></button>
                                <?php if ($dispatch['status'] === 'pending' || $dispatch['status'] === 'processing'): ?>
                                <button class="action-btn ship" title="Ship" onclick="updateStatus(<?php echo $dispatch['id']; ?>, 'shipped')"><i class="fas fa-truck"></i></button>
                                <?php elseif ($dispatch['status'] === 'shipped' || $dispatch['status'] === 'in_transit'): ?>
                                <button class="action-btn success" title="Mark Delivered" onclick="updateStatus(<?php echo $dispatch['id']; ?>, 'delivered')"><i class="fas fa-check"></i></button>
                                <?php endif; ?>
                                <button class="action-btn delete" title="Delete" onclick="deleteDispatch(<?php echo $dispatch['id']; ?>)"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #888;">
                                <i class="fas fa-truck" style="font-size: 48px; margin-bottom: 16px; display: block; opacity: 0.3;"></i>
                                No dispatch orders found. Click "New Dispatch" to create your first order.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- New Dispatch Modal -->
    <div class="modal-overlay" id="dispatchModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Create New Dispatch</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Name *</label>
                        <input type="text" name="customer_name" class="form-input" placeholder="Customer name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-input" placeholder="Phone number">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Shipping Address *</label>
                    <textarea name="shipping_address" class="form-input" rows="3" placeholder="Enter full shipping address" required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Carrier</label>
                        <select name="carrier" class="form-input">
                            <option value="">Select Carrier</option>
                            <option value="FedEx">FedEx</option>
                            <option value="UPS">UPS</option>
                            <option value="DHL">DHL</option>
                            <option value="USPS">USPS</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Expected Delivery</label>
                        <input type="date" name="delivery_date" class="form-input">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Number of Items</label>
                        <input type="number" name="items_count" class="form-input" min="1" value="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Amount ($)</label>
                        <input type="number" name="total_amount" class="form-input" step="0.01" min="0" placeholder="0.00">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Notes</label>
                    <textarea name="notes" class="form-input" rows="2" placeholder="Special instructions..."></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Dispatch</button>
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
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
        .stat-icon.purple { background: rgba(192, 132, 252, 0.2); color: #c084fc; }
        .stat-icon.green { background: rgba(163, 230, 53, 0.2); color: #a3e635; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 13px; color: var(--text-muted); }

        .customer-cell { display: flex; align-items: center; gap: 10px; }
        .customer-avatar {
            width: 36px;
            height: 36px;
            background: linear-gradient(135deg, #a3e635, #65a30d);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 12px;
        }

        .address-cell {
            max-width: 200px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .carrier-badge {
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
        }
        .carrier-badge.fedex { background: #4d1979; color: #fff; }
        .carrier-badge.ups { background: #351c15; color: #ffb500; }
        .carrier-badge.dhl { background: #ffcc00; color: #d40511; }
        .carrier-badge.usps { background: #004b87; color: #fff; }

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
        .action-btn.ship:hover { background: rgba(96, 165, 250, 0.3); color: #60a5fa; }
        .action-btn.success:hover { background: rgba(163, 230, 53, 0.3); color: #a3e635; }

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
        function openModal() { document.getElementById('dispatchModal').classList.add('active'); }
        function closeModal() { document.getElementById('dispatchModal').classList.remove('active'); }
        document.getElementById('dispatchModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const table = document.getElementById('dispatchTable');
            const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const text = row.textContent.toLowerCase();
                const status = row.getAttribute('data-status') || '';
                
                const matchesSearch = text.includes(searchInput);
                const matchesStatus = statusFilter === '' || status === statusFilter;
                
                row.style.display = (matchesSearch && matchesStatus) ? '' : 'none';
            }
        }
        
        // Edit Modal Functions
        function openEditModal() {
            document.getElementById('editDispatchModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editDispatchModal').classList.remove('active');
        }
        document.getElementById('editDispatchModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });
        
        // Edit Dispatch
        function editDispatch(id, customerName, shippingAddress, carrier, deliveryDate, itemsCount, totalAmount, status, notes) {
            document.getElementById('edit_dispatch_id').value = id;
            document.getElementById('edit_customer_name').value = customerName;
            document.getElementById('edit_shipping_address').value = shippingAddress;
            document.getElementById('edit_carrier').value = carrier;
            document.getElementById('edit_delivery_date').value = deliveryDate;
            document.getElementById('edit_items_count').value = itemsCount;
            document.getElementById('edit_total_amount').value = totalAmount;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_notes').value = notes;
            openEditModal();
        }
        
        // Delete Dispatch
        function deleteDispatch(id) {
            if (confirm('Are you sure you want to delete this dispatch order?')) {
                fetch('dispatch_order.php?action=delete&id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const row = document.querySelector(`tr[data-id="${id}"]`);
                            if (row) {
                                row.style.animation = 'fadeOut 0.3s ease forwards';
                                setTimeout(() => row.remove(), 300);
                            }
                        } else {
                            alert('Failed to delete dispatch order');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting dispatch');
                    });
            }
        }
        
        // Update Status
        function updateStatus(id, newStatus) {
            const statusText = newStatus === 'shipped' ? 'ship' : 'mark as delivered';
            if (confirm(`Are you sure you want to ${statusText} this order?`)) {
                fetch(`dispatch_order.php?action=update_status&id=${id}&status=${newStatus}`)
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
    
    <!-- Edit Dispatch Modal -->
    <div class="modal-overlay" id="editDispatchModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Dispatch Order</h2>
                <button class="modal-close" onclick="closeEditModal()">×</button>
            </div>
            <form method="POST" action="dispatch_order.php">
                <input type="hidden" name="edit_dispatch" value="1">
                <input type="hidden" name="dispatch_id" id="edit_dispatch_id">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Customer Name *</label>
                        <input type="text" name="customer_name" id="edit_customer_name" class="form-input" required>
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
                        <label class="form-label">Carrier</label>
                        <select name="carrier" id="edit_carrier" class="form-input">
                            <option value="">Select Carrier</option>
                            <option value="FedEx">FedEx</option>
                            <option value="UPS">UPS</option>
                            <option value="DHL">DHL</option>
                            <option value="USPS">USPS</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Expected Delivery Date</label>
                        <input type="date" name="delivery_date" id="edit_delivery_date" class="form-input">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="edit_status" class="form-input">
                            <option value="pending">Pending</option>
                            <option value="processing">Processing</option>
                            <option value="shipped">Shipped</option>
                            <option value="in_transit">In Transit</option>
                            <option value="delivered">Delivered</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Shipping Address *</label>
                    <textarea name="shipping_address" id="edit_shipping_address" class="form-input" rows="2" required></textarea>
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
    </style>
</body>
</html>
