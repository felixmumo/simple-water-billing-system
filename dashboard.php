<?php
require_once 'includes/auth.php';
require_once 'includes/config/db.php';
requireRole(['admin']);

// Get dashboard statistics
$stats = [];

// Total Customers
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM customers WHERE is_active = 1");
$stmt->execute();
$stats['total_customers'] = $stmt->fetchColumn();

// Active Bills this month
$currentMonth = date('Y-m-01');
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM water_bills WHERE bill_month = ?");
$stmt->execute([$currentMonth]);
$stats['current_month_bills'] = $stmt->fetchColumn();

// Total Revenue this month
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid), 0) as total FROM water_bills WHERE bill_month = ? AND payment_status = 'Paid'");
$stmt->execute([$currentMonth]);
$stats['current_month_revenue'] = $stmt->fetchColumn();

// Pending Payments
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM water_bills WHERE payment_status IN ('Unpaid', 'Partial')");
$stmt->execute();
$stats['pending_payments'] = $stmt->fetchColumn();

// Get recent bills
$recentBills = $pdo->query("
    SELECT wb.*, c.full_name 
    FROM water_bills wb 
    JOIN customers c ON wb.customer_id = c.id 
    ORDER BY wb.created_at DESC 
    LIMIT 10
")->fetchAll();

// Get monthly revenue for chart
$monthlyRevenue = $pdo->query("
    SELECT 
        DATE_FORMAT(bill_month, '%b') as month,
        SUM(amount_paid) as revenue
    FROM water_bills 
    WHERE payment_status = 'Paid'
    AND YEAR(bill_month) = YEAR(CURDATE())
    GROUP BY DATE_FORMAT(bill_month, '%Y-%m'), DATE_FORMAT(bill_month, '%b')
    ORDER BY DATE_FORMAT(bill_month, '%Y-%m')
")->fetchAll();
?>

<?php include 'includes/header.php'; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="fas fa-tachometer-alt me-2"></i>Dashboard</h2>
    <div class="text-muted">
        <i class="fas fa-calendar-alt me-1"></i>
        <?php echo date('l, F j, Y'); ?>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Total Customers</h6>
                        <h3 class="mb-0"><?php echo $stats['total_customers']; ?></h3>
                    </div>
                    <div class="bg-primary bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-users fa-2x text-primary"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-success">
                        <i class="fas fa-arrow-up me-1"></i> Active
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Current Month Bills</h6>
                        <h3 class="mb-0"><?php echo $stats['current_month_bills']; ?></h3>
                    </div>
                    <div class="bg-success bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-file-invoice-dollar fa-2x text-success"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-info">
                        <i class="fas fa-calendar me-1"></i> <?php echo date('F Y'); ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Monthly Revenue</h6>
                        <h3 class="mb-0">KES <?php echo number_format($stats['current_month_revenue'], 2); ?></h3>
                    </div>
                    <div class="bg-warning bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-money-bill-wave fa-2x text-warning"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-success">
                        <i class="fas fa-chart-line me-1"></i> Revenue
                    </span>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-1">Pending Payments</h6>
                        <h3 class="mb-0"><?php echo $stats['pending_payments']; ?></h3>
                    </div>
                    <div class="bg-danger bg-opacity-10 p-3 rounded-circle">
                        <i class="fas fa-clock fa-2x text-danger"></i>
                    </div>
                </div>
                <div class="mt-3">
                    <span class="text-danger">
                        <i class="fas fa-exclamation-triangle me-1"></i> Requires Action
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Bills -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Water Bills</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Bill ID</th>
                                <th>Customer</th>
                                <th>Month</th>
                                <th>Units</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentBills as $bill): ?>
                            <tr>
                                <td>WB<?php echo str_pad($bill['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo htmlspecialchars($bill['full_name']); ?></td>
                                <td><?php echo date('M Y', strtotime($bill['bill_month'])); ?></td>
                                <td><?php echo number_format($bill['units_used'], 2); ?> m³</td>
                                <td>KES <?php echo number_format($bill['units_used'] * $bill['unit_cost'], 2); ?></td>
                                <td>
                                    <span class="status-badge badge-<?php echo strtolower($bill['payment_status']); ?>">
                                        <?php echo $bill['payment_status']; ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center mt-3">
                    <a href="bills/" class="btn btn-outline-primary">
                        <i class="fas fa-list me-1"></i> View All Bills
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3">
                    <a href="bills/create.php" class="btn btn-success">
                        <i class="fas fa-plus-circle me-2"></i>Create New Bill
                    </a>
                    
                    <a href="customers/create.php" class="btn btn-primary">
                        <i class="fas fa-user-plus me-2"></i>Add New Customer
                    </a>
                    
                    <a href="reports/" class="btn btn-warning">
                        <i class="fas fa-chart-pie me-2"></i>View Reports
                    </a>
                    
                    <a href="bills/?status=unpaid" class="btn btn-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i>Pending Payments
                    </a>
                </div>
                
                <div class="mt-4 pt-3 border-top">
                    <h6 class="text-muted mb-3"><i class="fas fa-info-circle me-2"></i>System Info</h6>
                    <div class="list-group list-group-flush">
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>Last Login</span>
                            <span class="text-muted">
                                <?php 
                                $lastLogin = $pdo->query("SELECT last_login FROM users WHERE id = " . $_SESSION['user_id'])->fetchColumn();
                                echo $lastLogin ? date('M j, g:i A', strtotime($lastLogin)) : 'Never';
                                ?>
                            </span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>System Time</span>
                            <span class="text-muted"><?php echo date('g:i A'); ?></span>
                        </div>
                        <div class="list-group-item d-flex justify-content-between px-0">
                            <span>Total Bills</span>
                            <span class="text-muted">
                                <?php 
                                $totalBills = $pdo->query("SELECT COUNT(*) FROM water_bills")->fetchColumn();
                                echo $totalBills;
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script>
$(document).ready(function() {
    $('table').DataTable({
        pageLength: 10,
        responsive: true
    });
});
</script>

<?php include 'includes/footer.php'; ?>