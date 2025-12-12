<?php 
require_once 'auth_check.php';
require_once 'database.php';

// Handle AJAX DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM `customers` WHERE `id` = ?");
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

$message = '';
$messageType = '';

// Handle DELETE request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM `customers` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $message = 'Customer deleted successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error deleting customer: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle UPDATE request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip_code = trim($_POST['zip_code'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if ($id > 0 && $name !== '' && $email !== '') {
        $stmt = $conn->prepare("UPDATE `customers` SET `name`=?, `email`=?, `phone`=?, `address`=?, `city`=?, `state`=?, `zip_code`=?, `status`=? WHERE `id`=?");
        $stmt->bind_param('ssssssssi', $name, $email, $phone, $address, $city, $state, $zip_code, $status, $id);
        if ($stmt->execute()) {
            $message = 'Customer updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating customer: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle ADD request (existing code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    $name = trim($_POST['first_name'] ?? '') . ' ' . trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $zip_code = trim($_POST['zip_code'] ?? '');
    $status = $_POST['status'] ?? 'active';

    if ($name === ' ' || $email === '') {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO `customers` (`name`, `email`, `phone`, `address`, `city`, `state`, `zip_code`, `status`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssssss', $name, $email, $phone, $address, $city, $state, $zip_code, $status);
        
        if ($stmt->execute()) {
            $message = 'Customer added successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error adding customer: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Fetch customers data
$query = "SELECT * FROM `customers` ORDER BY created_at DESC";
$result = $conn->query($query);

// Calculate statistics
$totalCustomers = 0;
$vipCustomers = 0;
$activeCustomers = 0;
$totalRevenue = 0;
$newThisMonth = 0;
$customers = [];

$currentMonth = date('Y-m');

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
        $totalCustomers++;
        $totalRevenue += $row['total_spent'];
        if ($row['status'] === 'vip') $vipCustomers++;
        if ($row['status'] === 'active') $activeCustomers++;
        if (substr($row['created_at'], 0, 7) === $currentMonth) $newThisMonth++;
    }
}

// Helper function to get initials
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word)) $initials .= strtoupper($word[0]);
    }
    return substr($initials, 0, 2);
}

// Helper function to get avatar color based on status
function getAvatarColor($status) {
    switch ($status) {
        case 'vip': return 'linear-gradient(135deg, #a3e635, #65a30d)';
        case 'active': return 'linear-gradient(135deg, #60a5fa, #3b82f6)';
        case 'inactive': return 'linear-gradient(135deg, #facc15, #eab308)';
        default: return 'linear-gradient(135deg, #a3e635, #65a30d)';
    }
}

// Helper function to get badge class
function getBadgeClass($status) {
    switch ($status) {
        case 'vip': return 'badge-success';
        case 'active': return 'badge-info';
        case 'inactive': return 'badge-warning';
        default: return 'badge-info';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Customers</h1>
                <p class="page-subtitle">Manage your customer relationships</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-file-export"></i> Export
                </button>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add Customer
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
                <div class="stat-icon green">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($totalCustomers); ?></span>
                    <span class="stat-label">Total Customers</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($newThisMonth); ?></span>
                    <span class="stat-label">New This Month</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon purple">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($vipCustomers); ?></span>
                    <span class="stat-label">VIP Customers</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalRevenue, 2); ?></span>
                    <span class="stat-label">Total Revenue</span>
                </div>
            </div>
        </div>

        <!-- Search Box -->
        <div class="card">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label">Search Customers</label>
                    <input type="text" class="form-input" id="searchCustomer" placeholder="Search by name, email, or phone..." onkeyup="filterTable()">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-input" id="statusFilter" onchange="filterTable()">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="vip">VIP</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Customers Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">All Customers (<?php echo $totalCustomers; ?>)</h3>
            </div>
            <table class="data-table" id="customersTable">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Location</th>
                        <th>Orders</th>
                        <th>Total Spent</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($customers) > 0): ?>
                        <?php foreach ($customers as $customer): ?>
                        <tr data-id="<?php echo $customer['id']; ?>" data-status="<?php echo htmlspecialchars($customer['status']); ?>">
                            <td>
                                <div class="customer-cell">
                                    <div class="customer-avatar" style="background: <?php echo getAvatarColor($customer['status']); ?>;">
                                        <?php echo getInitials($customer['name']); ?>
                                    </div>
                                    <div>
                                        <div class="customer-name"><?php echo htmlspecialchars($customer['name']); ?></div>
                                        <div class="customer-id">#CUS-<?php echo str_pad($customer['id'], 3, '0', STR_PAD_LEFT); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td><?php echo htmlspecialchars($customer['phone'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(($customer['city'] ?? '') . ($customer['state'] ? ', ' . $customer['state'] : '')); ?></td>
                            <td><?php echo number_format($customer['total_orders']); ?></td>
                            <td>$<?php echo number_format($customer['total_spent'], 2); ?></td>
                            <td><span class="badge <?php echo getBadgeClass($customer['status']); ?>"><?php echo ucfirst($customer['status']); ?></span></td>
                            <td class="action-buttons">
                                <button class="action-btn" title="View" onclick="viewCustomer(<?php echo $customer['id']; ?>)"><i class="fas fa-eye"></i></button>
                                <button class="action-btn" title="Edit" onclick="editCustomer(<?php echo htmlspecialchars(json_encode($customer)); ?>)"><i class="fas fa-edit"></i></button>
                                <button class="action-btn delete" title="Delete" onclick="deleteCustomer(<?php echo $customer['id']; ?>, '<?php echo htmlspecialchars($customer['name'], ENT_QUOTES); ?>')"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 40px; color: #888;">
                                <i class="fas fa-users" style="font-size: 48px; margin-bottom: 16px; display: block; opacity: 0.3;"></i>
                                No customers found. Click "Add Customer" to add your first customer.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            <div class="table-pagination">
                <span>Showing <?php echo count($customers); ?> of <?php echo $totalCustomers; ?> customers</span>
            </div>
        </div>
    </div>

    <!-- Add Customer Modal -->
    <div class="modal-overlay" id="addCustomerModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Customer</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-input" placeholder="Enter first name" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-input" placeholder="Enter last name" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-input" placeholder="Enter email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" class="form-input" placeholder="Enter phone number">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" class="form-input" rows="2" placeholder="Enter street address"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-input" placeholder="City">
                    </div>
                    <div class="form-group">
                        <label class="form-label">State</label>
                        <input type="text" name="state" class="form-input" placeholder="State">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ZIP Code</label>
                        <input type="text" name="zip_code" class="form-input" placeholder="ZIP">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input">
                        <option value="active">Active</option>
                        <option value="vip">VIP</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Customer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Customer Modal -->
    <div class="modal-overlay" id="editCustomerModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Edit Customer</h2>
                <button class="modal-close" onclick="closeEditModal()">&times;</button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" id="edit_id">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" id="edit_name" class="form-input" placeholder="Enter full name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" id="edit_email" class="form-input" placeholder="Enter email" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="phone" id="edit_phone" class="form-input" placeholder="Enter phone number">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea name="address" id="edit_address" class="form-input" rows="2" placeholder="Enter street address"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" id="edit_city" class="form-input" placeholder="City">
                    </div>
                    <div class="form-group">
                        <label class="form-label">State</label>
                        <input type="text" name="state" id="edit_state" class="form-input" placeholder="State">
                    </div>
                    <div class="form-group">
                        <label class="form-label">ZIP Code</label>
                        <input type="text" name="zip_code" id="edit_zip_code" class="form-input" placeholder="ZIP">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="edit_status" class="form-input">
                        <option value="active">Active</option>
                        <option value="vip">VIP</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Customer</button>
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
        .alert-success { 
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.15), rgba(34, 197, 94, 0.1));
            color: #86efac;
            border: 1px solid rgba(34, 197, 94, 0.25);
        }
        .alert-error { 
            background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(239, 68, 68, 0.1));
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.25);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        .stat-card {
            background: var(--bg-card);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 16px;
            border: 1px solid var(--border-color);
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            position: relative;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 48px rgba(0,0,0,0.3);
        }
        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        .stat-icon.green { background: linear-gradient(135deg, rgba(34, 197, 94, 0.2), rgba(34, 197, 94, 0.1)); color: #86efac; }
        .stat-icon.blue { background: linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(59, 130, 246, 0.1)); color: #93c5fd; }
        .stat-icon.purple { background: linear-gradient(135deg, rgba(139, 92, 246, 0.2), rgba(139, 92, 246, 0.1)); color: #c4b5fd; }
        .stat-icon.orange { background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(245, 158, 11, 0.1)); color: #fcd34d; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 13px; color: var(--text-muted); }
        .stat-trend {
            position: absolute;
            top: 16px;
            right: 16px;
            font-size: 12px;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 8px;
        }
        .stat-trend.positive { background: rgba(34, 197, 94, 0.15); color: #86efac; }
        .stat-trend.negative { background: rgba(239, 68, 68, 0.15); color: #fca5a5; }

        .customer-cell { display: flex; align-items: center; gap: 12px; }
        .customer-avatar {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-primary);
            font-weight: 600;
            font-size: 14px;
        }
        .customer-name { font-weight: 500; color: var(--text-primary); }
        .customer-id { font-size: 12px; color: var(--text-hint); }

        .action-buttons { display: flex; gap: 8px; }
        .action-btn {
            width: 36px;
            height: 36px;
            border: none;
            background: var(--bg-input);
            border-radius: 10px;
            cursor: pointer;
            color: var(--text-secondary);
            transition: all 0.2s;
            border: 1px solid var(--border-color);
        }
        .action-btn:hover { background: var(--bg-card-hover); color: var(--text-primary); }
        .action-btn.delete:hover { background: rgba(239, 68, 68, 0.15); color: #fca5a5; border-color: rgba(239, 68, 68, 0.3); }

        .table-pagination {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 0;
            border-top: 1px solid var(--border-color);
            margin-top: 16px;
            color: var(--text-muted);
            font-size: 14px;
        }
        .pagination-buttons { display: flex; gap: 8px; }
        .pagination-buttons .btn { padding: 8px 14px; }

        .modal-overlay {
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.85);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            backdrop-filter: blur(10px);
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: var(--bg-card);
            backdrop-filter: blur(30px);
            border-radius: 24px;
            width: 90%;
            max-width: 600px;
            border: 1px solid var(--border-color);
            box-shadow: 0 35px 70px var(--shadow-color);
            animation: modalSlide 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 28px 32px;
            border-bottom: 1px solid var(--border-color);
        }
        .modal-header h2 { font-size: 22px; font-weight: 700; color: var(--text-primary); }
        .modal-close {
            width: 42px; height: 42px;
            border: 1px solid var(--border-color);
            background: var(--bg-input);
            border-radius: 12px;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-muted);
            transition: all 0.3s ease;
        }
        .modal-close:hover {
            background: rgba(239, 68, 68, 0.15);
            border-color: rgba(239, 68, 68, 0.3);
            color: #f87171;
        }
        .modal form { padding: 28px 32px; }
        .modal .form-group { margin-bottom: 20px; }
        .modal .form-label { 
            display: block; 
            color: var(--text-secondary); 
            font-size: 14px; 
            font-weight: 600; 
            margin-bottom: 10px; 
        }
        .modal .form-input {
            width: 100%;
            padding: 16px 20px;
            background: var(--bg-input);
            border: 1px solid var(--border-color);
            border-radius: 14px;
            color: var(--text-primary);
            font-size: 15px;
            font-family: 'Inter', sans-serif;
            transition: all 0.3s ease;
        }
        .modal .form-input::placeholder { color: var(--text-hint); }
        .modal .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            background: var(--bg-card-hover);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }
        .modal select.form-input {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='rgba(255,255,255,0.6)' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10l-5 5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 16px center;
        }
        .modal select.form-input option { background: var(--bg-card); color: var(--text-primary); }
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }
        textarea.form-input { resize: vertical; min-height: 80px; }
    </style>

    <script>
        function openModal() { document.getElementById('addCustomerModal').classList.add('active'); }
        function closeModal() { document.getElementById('addCustomerModal').classList.remove('active'); }
        function openEditModal() { document.getElementById('editCustomerModal').classList.add('active'); }
        function closeEditModal() { document.getElementById('editCustomerModal').classList.remove('active'); }
        
        document.getElementById('addCustomerModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        document.getElementById('editCustomerModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });

        function deleteCustomer(id, name) {
            if (confirm('Are you sure you want to delete customer "' + name + '"? This action cannot be undone.')) {
                fetch('customers.php?action=delete&id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const row = document.querySelector(`tr[data-id="${id}"]`);
                            if (row) {
                                row.style.animation = 'fadeOut 0.3s ease forwards';
                                setTimeout(() => row.remove(), 300);
                            }
                        } else {
                            alert('Failed to delete customer');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting customer');
                    });
            }
        }

        function editCustomer(customer) {
            document.getElementById('edit_id').value = customer.id;
            document.getElementById('edit_name').value = customer.name;
            document.getElementById('edit_email').value = customer.email;
            document.getElementById('edit_phone').value = customer.phone || '';
            document.getElementById('edit_address').value = customer.address || '';
            document.getElementById('edit_city').value = customer.city || '';
            document.getElementById('edit_state').value = customer.state || '';
            document.getElementById('edit_zip_code').value = customer.zip_code || '';
            document.getElementById('edit_status').value = customer.status;
            openEditModal();
        }

        function viewCustomer(id) {
            alert('View customer details - ID: ' + id + '\n\nThis feature will show a detailed view of the customer.');
        }

        function filterTable() {
            const searchInput = document.getElementById('searchCustomer').value.toLowerCase();
            const statusFilter = document.getElementById('statusFilter').value.toLowerCase();
            const table = document.getElementById('customersTable');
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
    </script>
    <style>
        @keyframes fadeOut {
            from { opacity: 1; transform: translateX(0); }
            to { opacity: 0; transform: translateX(-20px); }
        }
    </style>
</body>
</html>
