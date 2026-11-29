<?php
/**
 * Shared Footer Component
 * Laundry Management System
 * Theme: "Fresh Laundry / Premium Clean"
 */

$appRoot = getAppRootPath();
?>
        </main>
        <!-- Main Page Content Ends -->

        <!-- Application Footer -->
        <footer class="app-footer">
            <div class="d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
                <div>
                    &copy; <?= date('Y') ?> <strong class="text-main">Laundry Management</strong>. Operations Portal.
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="status-pill status-pill-active" style="padding: 2px 8px; font-size: 0.72rem;">
                        <span class="status-dot"></span> System Live
                    </span>
                    <span class="text-muted small">&bull; v1.2</span>
                </div>
            </div>
        </footer>
    </div>
    <!-- App Main Ends -->
</div>
<!-- App Container Ends -->

<!-- Bootstrap 5.3.3 JS Bundle CDN -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- Application Core JS -->
<script src="<?= $appRoot ?>assets/js/script.js"></script>

</body>
</html>
