        </div> <!-- /.content -->
    </div> <!-- /.row -->
</div> <!-- /.container-fluid -->

<footer class="footer mt-auto">
    <div class="container-fluid">
        <div class="row align-items-center py-3">
            <!-- Left -->
            <div class="col-md-6 text-center text-md-start mb-2 mb-md-0">
                <span class="text-muted">
                    <i class="fas fa-tint me-1 text-primary"></i>
                    © <?= date('Y') ?> Water Billing System
                </span>
            </div>

            <!-- Center -->
            <div class="col-md-3 text-center mb-2 mb-md-0">
                <span class="badge bg-success">
                    <i class="fas fa-circle me-1"></i> System Online
                </span>
            </div>

            <!-- Right -->
            <div class="col-md-3 text-center text-md-end">
                <small class="text-muted">
                    <i class="fas fa-clock me-1"></i>
                    <?= date('l, g:i A') ?>
                </small>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<!-- Optional DataTables -->
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<style>
/* =========================
   FOOTER STYLING
========================= */
.footer {
    background: #ffffff;
    border-top: 1px solid #e5e5e5;
    position: relative;
    z-index: 10;
}

/* Sticky footer support */
html, body {
    height: 100%;
}

body {
    display: flex;
    flex-direction: column;
}

.container-fluid {
    flex: 1;
}

/* Print mode */
@media print {
    .footer {
        display: none !important;
    }
}
</style>
