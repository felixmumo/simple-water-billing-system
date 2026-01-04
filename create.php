<?php
require_once '../includes/auth.php';
require_once '../includes/config/db.php';
requireRole(['admin']);

$edit_mode = false;
$customer = null;
$error = '';
$success = '';

// Check if editing
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_mode = true;
    $customer_id = (int)$_GET['edit'];
    
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
    $stmt->execute([$customer_id]);
    $customer = $stmt->fetch();
    
    if (!$customer) {
        header('Location: index.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $gender = $_POST['gender'] ?? 'Male';
    $phone_number = trim($_POST['phone_number'] ?? '');
    
    // Validate
    if (empty($full_name) || empty($phone_number)) {
        $error = "Please fill all required fields";
    } elseif (!preg_match('/^[0-9+\-\s]+$/', $phone_number)) {
        $error = "Invalid phone number format";
    } else {
        // Check for duplicate phone number (only if not editing the same customer)
        if ($edit_mode) {
            $check = $pdo->prepare("SELECT id FROM customers WHERE phone_number = ? AND id != ?");
            $check->execute([$phone_number, $customer_id]);
        } else {
            $check = $pdo->prepare("SELECT id FROM customers WHERE phone_number = ?");
            $check->execute([$phone_number]);
        }
        
        if ($check->fetch()) {
            $error = "Phone number already exists for another customer";
        } else {
            if ($edit_mode) {
                // Update customer
                $update = $pdo->prepare("
                    UPDATE customers 
                    SET full_name = ?, gender = ?, phone_number = ?, is_active = ?
                    WHERE id = ?
                ");
                $update->execute([
                    $full_name,
                    $gender,
                    $phone_number,
                    $_POST['is_active'] ?? 1,
                    $customer_id
                ]);
                
                $_SESSION['success'] = "Customer updated successfully";
                header('Location: index.php');
                exit();
            } else {
                // Insert new customer
                $insert = $pdo->prepare("
                    INSERT INTO customers (full_name, gender, phone_number) 
                    VALUES (?, ?, ?)
                ");
                $insert->execute([$full_name, $gender, $phone_number]);
                
                $_SESSION['success'] = "Customer added successfully";
                header('Location: index.php');
                exit();
            }
        }
    }
}

// If there was an error and we're editing, reload customer data
if ($error && $edit_mode && $customer) {
    // Data is already loaded
}
?>

<?php include '../includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2>
        <i class="fas <?php echo $edit_mode ? 'fa-user-edit' : 'fa-user-plus'; ?> me-2"></i>
        <?php echo $edit_mode ? 'Edit Customer' : 'Add New Customer'; ?>
    </h2>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to List
    </a>
</div>

<div class="row">
    <div class="col-md-8 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Customer Information</h5>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="full_name" 
                                   value="<?php echo htmlspecialchars($customer['full_name'] ?? ''); ?>" 
                                   required>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Gender</label>
                            <select class="form-select" name="gender">
                                <option value="Male" <?php echo ($customer['gender'] ?? 'Male') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                <option value="Female" <?php echo ($customer['gender'] ?? 'Male') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                <option value="Other" <?php echo ($customer['gender'] ?? 'Male') === 'Other' ? 'selected' : ''; ?>>Other</option>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" name="phone_number" 
                                   value="<?php echo htmlspecialchars($customer['phone_number'] ?? ''); ?>" 
                                   required>
                            <div class="form-text">Format: +254700000000 or 0700000000</div>
                        </div>
                        
                        <?php if ($edit_mode): ?>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Status</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" 
                                       value="1" id="isActive" <?php echo ($customer['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="isActive">
                                    Active Customer
                                </label>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-save me-2"></i>
                                <?php echo $edit_mode ? 'Update Customer' : 'Save Customer'; ?>
                            </button>
                        </div>
                        <div class="col-md-6">
                            <a href="index.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-times me-2"></i>Cancel
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <?php if ($edit_mode && $customer): ?>
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0">Customer Statistics</h5>
            </div>
            <div class="card-body">
                <?php
                // Get customer statistics
                $stats = [];
                
                // Total bills
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM water_bills WHERE customer_id = ?");
                $stmt->execute([$customer['id']]);
                $stats['total_bills'] = $stmt->fetchColumn();
                
                // Total units consumed
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(units_used), 0) FROM water_bills WHERE customer_id = ?");
                $stmt->execute([$customer['id']]);
                $stats['total_units'] = $stmt->fetchColumn();
                
                // Total amount paid
                $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid), 0) FROM water_bills WHERE customer_id = ? AND payment_status = 'Paid'");
                $stmt->execute([$customer['id']]);
                $stats['total_paid'] = $stmt->fetchColumn();
                
                // Last bill date
                $stmt = $pdo->prepare("SELECT MAX(bill_month) FROM water_bills WHERE customer_id = ?");
                $stmt->execute([$customer['id']]);
                $stats['last_bill'] = $stmt->fetchColumn();
                ?>
                
                <div class="row text-center">
                    <div class="col-md-3 mb-3">
                        <div class="bg-light p-3 rounded">
                            <h3 class="text-primary mb-1"><?php echo $stats['total_bills']; ?></h3>
                            <p class="text-muted mb-0">Total Bills</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="bg-light p-3 rounded">
                            <h3 class="text-success mb-1"><?php echo number_format($stats['total_units'], 2); ?></h3>
                            <p class="text-muted mb-0">Total Units (m³)</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="bg-light p-3 rounded">
                            <h3 class="text-warning mb-1">KES <?php echo number_format($stats['total_paid'], 2); ?></h3>
                            <p class="text-muted mb-0">Total Paid</p>
                        </div>
                    </div>
                    <div class="col-md-3 mb-3">
                        <div class="bg-light p-3 rounded">
                            <h3 class="text-info mb-1">
                                <?php echo $stats['last_bill'] ? date('M Y', strtotime($stats['last_bill'])) : 'N/A'; ?>
                            </h3>
                            <p class="text-muted mb-0">Last Bill</p>
                        </div>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <a href="../bills/?customer_id=<?php echo $customer['id']; ?>" class="btn btn-outline-primary">
                        <i class="fas fa-file-invoice-dollar me-2"></i>View All Bills
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
// Auto-format phone number
document.querySelector('input[name="phone_number"]').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    
    if (value.startsWith('0')) {
        value = '+254' + value.substring(1);
    } else if (value.startsWith('254')) {
        value = '+' + value;
    }
    
    e.target.value = value;
});

// Form validation
document.querySelector('form').addEventListener('submit', function(e) {
    const name = document.querySelector('input[name="full_name"]').value.trim();
    const phone = document.querySelector('input[name="phone_number"]').value.trim();
    
    if (!name) {
        e.preventDefault();
        alert('Please enter customer name');
        document.querySelector('input[name="full_name"]').focus();
        return false;
    }
    
    if (!phone || !/^\+?[0-9\s\-]+$/.test(phone)) {
        e.preventDefault();
        alert('Please enter a valid phone number');
        document.querySelector('input[name="phone_number"]').focus();
        return false;
    }
    
    return true;
});
</script>

<?php include '../includes/footer.php'; ?>