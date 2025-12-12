<?php
require_once 'auth_check.php';
require_once 'database.php';

// Handle AJAX DELETE request
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['id']);
    $stmt = $conn->prepare("DELETE FROM `inventory3` WHERE `id` = ?");
    $stmt->bind_param('i', $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

// Handle AJAX EDIT request
if (isset($_GET['action']) && $_GET['action'] === 'edit') {
    header('Content-Type: application/json');
    $id = intval($_GET['id'] ?? 0);
    $brand_name = trim($_GET['brand_name'] ?? '');
    $model = trim($_GET['model'] ?? '');
    $product = trim($_GET['product'] ?? '');
    $quantity = intval($_GET['quantity'] ?? 0);
    $price = floatval($_GET['price'] ?? 0);
    $date = trim($_GET['date'] ?? date('Y-m-d'));

    $stmt = $conn->prepare("UPDATE `inventory3` SET `brand_name`=?, `model`=?, `product`=?, `quantity`=?, `price`=?, `date`=? WHERE `id`=?");
    $stmt->bind_param('sssidsi', $brand_name, $model, $product, $quantity, $price, $date, $id);
    $success = $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => $success]);
    exit;
}

// Fetch inventory data
$query = "SELECT * FROM `inventory3` ORDER BY date DESC";
$result = $conn->query($query);

$message = '';
$messageType = '';

// Handle form-based EDIT request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $id = intval($_POST['item_id'] ?? 0);
    $brand_name = trim($_POST['brand_name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $product = trim($_POST['product'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $date = trim($_POST['date'] ?? date('Y-m-d'));

    if ($id > 0 && $product !== '') {
        $stmt = $conn->prepare("UPDATE `inventory3` SET `brand_name`=?, `model`=?, `product`=?, `quantity`=?, `price`=?, `date`=? WHERE `id`=?");
        $stmt->bind_param('sssidsi', $brand_name, $model, $product, $quantity, $price, $date, $id);
        if ($stmt->execute()) {
            $message = 'Inventory item updated successfully!';
            $messageType = 'success';
            $result = $conn->query($query);
        } else {
            $message = 'Error updating item: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle form submission for new item
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['edit_item'])) {
    $brand_name = trim($_POST['brand_name'] ?? '');
    $model = trim($_POST['model'] ?? '');
    $product = trim($_POST['product'] ?? '');
    $quantity = $_POST['quantity'] ?? null;
    $price = $_POST['price'] ?? null;
    $date = trim($_POST['date'] ?? date('Y-m-d'));

    if ($product === '' || $quantity === null || $price === null) {
        $message = 'Please fill in all required fields.';
        $messageType = 'error';
    } elseif (!is_numeric($quantity) || !is_numeric($price)) {
        $message = 'Quantity and Price must be valid numbers.';
        $messageType = 'error';
    } elseif ($quantity < 0) {
        $message = 'Quantity cannot be negative.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO `inventory3` (`brand_name`, `model`, `product`, `quantity`, `price`, `date`) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssids', $brand_name, $model, $product, $quantity, $price, $date);
        
        if ($stmt->execute()) {
            $message = 'Inventory item added successfully!';
            $messageType = 'success';
            $result = $conn->query($query);
        } else {
            $message = 'Error: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Calculate statistics
$totalItems = 0;
$totalValue = 0;
$lowStock = 0;
$outOfStock = 0;
$products = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
        $totalItems += $row['quantity'];
        $totalValue += $row['quantity'] * $row['price'];
        if ($row['quantity'] == 0) $outOfStock++;
        elseif ($row['quantity'] < 10) $lowStock++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Report - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Inventory Report</h1>
                <p class="page-subtitle">Monitor and manage your stock levels</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary">
                    <i class="fas fa-download"></i> Export Report
                </button>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add Stock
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
                    <i class="fas fa-boxes"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo number_format($totalItems); ?></span>
                    <span class="stat-label">Total Items in Stock</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalValue, 2); ?></span>
                    <span class="stat-label">Total Inventory Value</span>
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
            <div class="stat-card">
                <div class="stat-icon red">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $outOfStock; ?></span>
                    <span class="stat-label">Out of Stock</span>
                </div>
            </div>
        </div>

        <!-- Inventory Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Inventory Items</h3>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search inventory..." onkeyup="filterTable()">
                </div>
            </div>
            <table class="data-table" id="inventoryTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Model</th>
                        <th>Quantity</th>
                        <th>Unit Price</th>
                        <th>Total Value</th>
                        <th>Status</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $row): 
                            $qty = $row['quantity'];
                            $statusLabel = $qty > 10 ? 'In Stock' : ($qty > 0 ? 'Low Stock' : 'Out of Stock');
                            $statusClass = $qty > 10 ? 'success' : ($qty > 0 ? 'warning' : 'danger');
                        ?>
                        <tr data-id="<?php echo $row['id']; ?>">
                            <td>
                                <div class="product-cell">
                                    <div class="product-icon"><i class="fas fa-box"></i></div>
                                    <span><?php echo htmlspecialchars($row['product']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['brand_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['model']); ?></td>
                            <td>
                                <div class="quantity-cell">
                                    <span class="qty-value"><?php echo $row['quantity']; ?></span>
                                    <div class="qty-bar">
                                        <div class="qty-fill <?php echo $statusClass; ?>" style="width: <?php echo min(100, $row['quantity'] * 2); ?>%"></div>
                                    </div>
                                </div>
                            </td>
                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                            <td><strong>$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></strong></td>
                            <td><span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td class="action-buttons">
                                <button class="action-btn" title="Edit" onclick="editItem(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['brand_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['model'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['product'], ENT_QUOTES); ?>', <?php echo $row['quantity']; ?>, <?php echo $row['price']; ?>, '<?php echo htmlspecialchars($row['date'], ENT_QUOTES); ?>')"><i class="fas fa-edit"></i></button>
                                <button class="action-btn delete" title="Delete" onclick="deleteItem(<?php echo $row['id']; ?>)"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="empty-state"><i class="fas fa-inbox"></i><br>No inventory items found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Stock Modal -->
    <div class="modal-overlay" id="stockModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Add Inventory Stock</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Brand Name</label>
                        <input type="text" name="brand_name" class="form-input" placeholder="Enter brand">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Model</label>
                        <input type="text" name="model" class="form-input" placeholder="Enter model">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Product Name *</label>
                    <input type="text" name="product" class="form-input" placeholder="Enter product name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Quantity *</label>
                        <input type="number" name="quantity" class="form-input" placeholder="0" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Unit Price *</label>
                        <input type="number" name="price" class="form-input" placeholder="0.00" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add to Inventory</button>
                </div>
            </form>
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
            background: linear-gradient(90deg, #a3e635, #65a30d);
            opacity: 0;
            transition: opacity 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.4);
        }
        .stat-card:hover::before {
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
        .stat-icon.orange { background: rgba(251, 191, 36, 0.2); color: #fbbf24; }
        .stat-icon.red { background: rgba(248, 113, 113, 0.2); color: #f87171; }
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
            width: 200px;
            color: var(--text-primary);
        }
        .search-box input::placeholder { color: var(--text-hint); }

        .product-cell { display: flex; align-items: center; gap: 12px; }
        .product-icon {
            width: 40px;
            height: 40px;
            background: var(--bg-input);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
        }

        .quantity-cell { display: flex; flex-direction: column; gap: 6px; min-width: 80px; }
        .qty-value { font-weight: 600; font-size: 15px; color: var(--text-primary); }
        .qty-bar {
            width: 100%;
            height: 6px;
            background: var(--bg-input);
            border-radius: 3px;
            overflow: hidden;
        }
        .qty-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 0.3s;
        }
        .qty-fill.success { background: linear-gradient(90deg, #a3e635, #65a30d); }
        .qty-fill.warning { background: linear-gradient(90deg, #fbbf24, #f59e0b); }
        .qty-fill.danger { background: linear-gradient(90deg, #f87171, #ef4444); }

        .empty-state { text-align: center; padding: 60px; color: var(--text-muted); font-size: 40px; }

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
            backdrop-filter: blur(20px);
            border-radius: 24px;
            width: 90%;
            max-width: 600px;
            box-shadow: 0 25px 60px var(--shadow-color);
            animation: modalSlide 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 1px solid var(--border-color);
        }
        @keyframes modalSlide {
            from { opacity: 0; transform: translateY(-30px) scale(0.95); }
            to { opacity: 1; transform: translateY(0) scale(1); }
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
            transition: all 0.2s ease;
        }
        .modal-close:hover {
            background: #ef4444;
            color: var(--text-primary);
        }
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
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .stat-value {
                font-size: 22px;
            }
        }
    </style>

    <script>
        function openModal() { document.getElementById('stockModal').classList.add('active'); }
        function closeModal() { document.getElementById('stockModal').classList.remove('active'); }
        document.getElementById('stockModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });

        function filterTable() {
            const term = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('#inventoryTable tbody tr').forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            });
        }
        
        // Edit Modal Functions
        function openEditModal() {
            document.getElementById('editItemModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editItemModal').classList.remove('active');
        }
        document.getElementById('editItemModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });
        
        // Edit Item
        function editItem(id, brand, model, product, quantity, price, date) {
            document.getElementById('edit_item_id').value = id;
            document.getElementById('edit_brand_name').value = brand;
            document.getElementById('edit_model').value = model;
            document.getElementById('edit_product').value = product;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_date').value = date;
            openEditModal();
        }
        
        // Delete Item
        function deleteItem(id) {
            if (confirm('Are you sure you want to delete this inventory item?')) {
                fetch('inventory_report.php?action=delete&id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            const row = document.querySelector(`tr[data-id="${id}"]`);
                            if (row) {
                                row.style.animation = 'fadeOut 0.3s ease forwards';
                                setTimeout(() => row.remove(), 300);
                            }
                        } else {
                            alert('Failed to delete item');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting item');
                    });
            }
        }
    </script>
    
    <!-- Edit Item Modal -->
    <div class="modal-overlay" id="editItemModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Inventory Item</h2>
                <button class="modal-close" onclick="closeEditModal()">×</button>
            </div>
            <form method="POST" action="inventory_report.php">
                <input type="hidden" name="edit_item" value="1">
                <input type="hidden" name="item_id" id="edit_item_id">
                <div class="form-group">
                    <label class="form-label">Brand Name</label>
                    <input type="text" name="brand_name" id="edit_brand_name" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Model</label>
                    <input type="text" name="model" id="edit_model" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Product</label>
                    <input type="text" name="product" id="edit_product" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" id="edit_quantity" class="form-input" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Price</label>
                    <input type="number" name="price" id="edit_price" class="form-input" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" id="edit_date" class="form-input" required>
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
        .action-buttons {
            display: flex;
            gap: 8px;
            justify-content: center;
        }
        .action-btn {
            padding: 8px 12px;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            background: var(--bg-input);
            color: var(--text-secondary);
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .action-btn:hover {
            background: rgba(59, 130, 246, 0.2);
            border-color: rgba(59, 130, 246, 0.4);
            color: #3b82f6;
        }
        .action-btn.delete:hover {
            background: rgba(239, 68, 68, 0.2);
            border-color: rgba(239, 68, 68, 0.4);
            color: #ef4444;
        }
    </style>
</body>
</html>
<?php $conn->close(); ?>
