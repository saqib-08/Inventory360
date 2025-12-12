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

$message = '';
$messageType = '';

// Handle form-based EDIT request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'])) {
    $id = intval($_POST['product_id'] ?? 0);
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
            $message = 'Product updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating product: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle DELETE request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM `inventory3` WHERE `id` = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $message = 'Product deleted successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error deleting product: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Handle UPDATE request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = intval($_POST['id'] ?? 0);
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
            $message = 'Product updated successfully!';
            $messageType = 'success';
        } else {
            $message = 'Error updating product: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}

// Fetch inventory data
$query = "SELECT * FROM `inventory3` ORDER BY date DESC";
$result = $conn->query($query);

// Handle ADD request (existing code)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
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
        $message = 'Quantity and Price must be numbers.';
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("INSERT INTO `inventory3` (`brand_name`, `model`, `product`, `quantity`, `price`, `date`) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('sssids', $brand_name, $model, $product, $quantity, $price, $date);
        
        if ($stmt->execute()) {
            $message = 'Product added successfully!';
            $messageType = 'success';
            $result = $conn->query($query);
        } else {
            $message = 'Error adding product: ' . $stmt->error;
            $messageType = 'error';
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog - INVENTORY360</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
    <?php include 'sidebar.php'; ?>

    <div class="main-content">
        <div class="page-header">
            <div>
                <h1 class="page-title">Product Catalog</h1>
                <p class="page-subtitle">Manage your product catalog and inventory</p>
            </div>
            <div class="header-actions">
                <button class="btn btn-secondary" onclick="toggleFilters()">
                    <i class="fas fa-filter"></i> Filters
                </button>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add Product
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
            <?php
            $totalProducts = $result ? $result->num_rows : 0;
            $totalValue = 0;
            $lowStock = 0;
            $products = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $products[] = $row;
                    $totalValue += $row['quantity'] * $row['price'];
                    if ($row['quantity'] < 10) $lowStock++;
                }
            }
            ?>
            <div class="stat-card">
                <div class="stat-icon green">
                    <i class="fas fa-box"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $totalProducts; ?></span>
                    <span class="stat-label">Total Products</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value">$<?php echo number_format($totalValue, 2); ?></span>
                    <span class="stat-label">Total Value</span>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="stat-info">
                    <span class="stat-value"><?php echo $lowStock; ?></span>
                    <span class="stat-label">Low Stock Items</span>
                </div>
            </div>
        </div>

        <!-- Filters Card -->
        <div class="card" id="filtersCard" style="display: none;">
            <div class="card-header">
                <h3 class="card-title">Search & Filters</h3>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Search Products</label>
                    <input type="text" class="form-input" id="searchInput" placeholder="Search by name, brand, model..." onkeyup="filterTable()">
                </div>
                <div class="form-group">
                    <label class="form-label">Brand</label>
                    <select class="form-input" id="brandFilter" onchange="filterTable()">
                        <option value="">All Brands</option>
                        <?php
                        $brands = array_unique(array_column($products, 'brand_name'));
                        foreach ($brands as $brand):
                            if ($brand):
                        ?>
                        <option value="<?php echo htmlspecialchars($brand); ?>"><?php echo htmlspecialchars($brand); ?></option>
                        <?php endif; endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Stock Status</label>
                    <select class="form-input" id="stockFilter" onchange="filterTable()">
                        <option value="">All Status</option>
                        <option value="in-stock">In Stock</option>
                        <option value="low-stock">Low Stock</option>
                        <option value="out-of-stock">Out of Stock</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">All Products</h3>
                <span class="badge badge-info"><?php echo count($products); ?> items</span>
            </div>
            <table class="data-table" id="productsTable">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Brand</th>
                        <th>Model</th>
                        <th>Quantity</th>
                        <th>Price</th>
                        <th>Total Value</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($products) > 0): ?>
                        <?php foreach ($products as $row): 
                            $qty = $row['quantity'];
                            $status = $qty > 10 ? 'in-stock' : ($qty > 0 ? 'low-stock' : 'out-of-stock');
                            $statusLabel = $qty > 10 ? 'In Stock' : ($qty > 0 ? 'Low Stock' : 'Out of Stock');
                            $statusClass = $qty > 10 ? 'success' : ($qty > 0 ? 'warning' : 'danger');
                        ?>
                        <tr data-id="<?php echo $row['id']; ?>" data-brand="<?php echo htmlspecialchars($row['brand_name']); ?>" data-stock="<?php echo $status; ?>">
                            <td>
                                <div class="product-cell">
                                    <div class="product-icon"><i class="fas fa-cube"></i></div>
                                    <span><?php echo htmlspecialchars($row['product']); ?></span>
                                </div>
                            </td>
                            <td><?php echo htmlspecialchars($row['brand_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['model']); ?></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td>$<?php echo number_format($row['price'], 2); ?></td>
                            <td>$<?php echo number_format($row['quantity'] * $row['price'], 2); ?></td>
                            <td><span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusLabel; ?></span></td>
                            <td><?php echo htmlspecialchars($row['date']); ?></td>
                            <td class="action-buttons">
                                <button class="action-btn" title="Edit" onclick="editProduct(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['brand_name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['model'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['product'], ENT_QUOTES); ?>', <?php echo $row['quantity']; ?>, <?php echo $row['price']; ?>, '<?php echo htmlspecialchars($row['date'], ENT_QUOTES); ?>')"><i class="fas fa-edit"></i></button>
                                <button class="action-btn delete" title="Delete" onclick="deleteProduct(<?php echo $row['id']; ?>)"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="9" class="empty-state"><i class="fas fa-inbox"></i><br>No products found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div class="modal-overlay" id="addProductModal">
        <div class="modal">
            <div class="modal-header">
                <h2>Add New Product</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Brand Name</label>
                        <input type="text" name="brand_name" class="form-input" placeholder="Enter brand name">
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
                        <label class="form-label">Price *</label>
                        <input type="number" name="price" class="form-input" placeholder="0.00" step="0.01" min="0" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Product</button>
                </div>
            </form>
        </div>
    </div>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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
            box-shadow: 0 8px 32px var(--shadow-color);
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
        .stat-icon.orange { background: linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(245, 158, 11, 0.1)); color: #fcd34d; }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 24px; font-weight: 700; color: var(--text-primary); }
        .stat-label { font-size: 13px; color: var(--text-muted); }
        
        .product-cell { display: flex; align-items: center; gap: 12px; }
        .product-icon { width: 40px; height: 40px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--text-muted); }
        .empty-state { text-align: center; padding: 60px; color: var(--text-hint); font-size: 40px; }
        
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
            background: var(--bg-glass-light);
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
        .modal-close:hover { background: rgba(239, 68, 68, 0.15); border-color: rgba(239, 68, 68, 0.3); color: #f87171; }
        .modal form { padding: 28px 32px; }
        .modal .form-group { margin-bottom: 20px; }
        .modal .form-label { display: block; color: var(--text-secondary); font-size: 14px; font-weight: 600; margin-bottom: 10px; }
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
            background: var(--bg-input-focus);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.15);
        }
        .modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
            padding-top: 24px;
            border-top: 1px solid var(--border-color);
        }
    </style>

    <!-- Edit Product Modal -->
    <div class="modal-overlay" id="editProductModal">
        <div class="modal">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Product</h2>
                <button class="modal-close" onclick="closeEditModal()">×</button>
            </div>
            <form id="editProductForm" method="POST" action="catalog.php">
                <input type="hidden" name="edit_product" value="1">
                <input type="hidden" name="product_id" id="edit_product_id">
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

    <script>
        function openModal() { document.getElementById('addProductModal').classList.add('active'); }
        function closeModal() { document.getElementById('addProductModal').classList.remove('active'); }
        function toggleFilters() {
            const card = document.getElementById('filtersCard');
            card.style.display = card.style.display === 'none' ? 'block' : 'none';
        }
        function filterTable() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const brandFilter = document.getElementById('brandFilter').value;
            const stockFilter = document.getElementById('stockFilter').value;
            document.querySelectorAll('#productsTable tbody tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                const brand = row.dataset.brand;
                const stock = row.dataset.stock;
                const show = text.includes(searchTerm) && (!brandFilter || brand === brandFilter) && (!stockFilter || stock === stockFilter);
                row.style.display = show ? '' : 'none';
            });
        }
        document.getElementById('addProductModal').addEventListener('click', function(e) {
            if (e.target === this) closeModal();
        });
        
        // Edit Modal Functions
        function openEditModal() {
            document.getElementById('editProductModal').classList.add('active');
        }
        function closeEditModal() {
            document.getElementById('editProductModal').classList.remove('active');
        }
        document.getElementById('editProductModal').addEventListener('click', function(e) {
            if (e.target === this) closeEditModal();
        });
        
        // Edit Product
        function editProduct(id, brand, model, product, quantity, price, date) {
            document.getElementById('edit_product_id').value = id;
            document.getElementById('edit_brand_name').value = brand;
            document.getElementById('edit_model').value = model;
            document.getElementById('edit_product').value = product;
            document.getElementById('edit_quantity').value = quantity;
            document.getElementById('edit_price').value = price;
            document.getElementById('edit_date').value = date;
            openEditModal();
        }
        
        // Delete Product
        function deleteProduct(id) {
            if (confirm('Are you sure you want to delete this product?')) {
                fetch('catalog.php?action=delete&id=' + id)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Remove row from table
                            const row = document.querySelector(`tr[data-id="${id}"]`);
                            if (row) {
                                row.style.animation = 'fadeOut 0.3s ease forwards';
                                setTimeout(() => row.remove(), 300);
                            }
                        } else {
                            alert('Failed to delete product');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Error deleting product');
                    });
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
<?php $conn->close(); ?>
