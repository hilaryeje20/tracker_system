<?php

/**
 * @var array $user
 */
?>
<?= view('templates/head', ['title' => 'Change Password']) ?>

<div class="container mt-5 mb-5">
    <div class="card shadow-lg" style="max-width: 500px; margin: 0 auto;">
        <div class="card-body p-4">
            <h3 class="fw-bold mb-1"><i class="fa-solid fa-key me-2 text-primary"></i>Change Password</h3>
            <p class="text-muted small mb-4">Updating credentials for employee: <strong class="text-primary"><?= esc($user['employee_no']) ?></strong></p>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger py-2" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i><?= session()->getFlashdata('error') ?>
                </div>
            <?php endif; ?>

            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success py-2" role="alert">
                    <i class="fa-solid fa-check-circle me-2"></i><?= session()->getFlashdata('success') ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('users/' . $user['id'] . '/change-password') ?>" method="post">
                <?= csrf_field() ?>

                <div class="form-floating position-relative mt-3">
                    <input type="password" class="form-control" id="newPassword" name="newPassword" placeholder="New Password" required>
                    <label for="newPassword" class="form-label text-muted">New Password</label>
                    <button type="button" class="btn btn-outline-secondary btn-sm position-absolute top-50 end-0 translate-middle-y me-2"
                        onclick="togglePasswordVisibility('newPassword', 'newPasswordIcon')" style="z-index: 2;" tabindex="-1">
                        <i class="fa-solid fa-eye-slash" id="newPasswordIcon"></i>
                    </button>
                </div>

                <div class="form-floating position-relative mt-3">
                    <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" placeholder="Confirm New Password" required>
                    <label for="confirmPassword" class="form-label text-muted">Confirm New Password</label>
                    <button type="button" class="btn btn-outline-secondary btn-sm position-absolute top-50 end-0 translate-middle-y me-2"
                        onclick="togglePasswordVisibility('confirmPassword', 'confirmPasswordIcon')" style="z-index: 2;" tabindex="-1">
                        <i class="fa-solid fa-eye-slash" id="confirmPasswordIcon"></i>
                    </button>
                </div>

                <div class="mt-4 d-flex justify-content-between align-items-center">
                    <a href="<?= site_url('users') ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
                    <button type="submit" class="btn btn-primary fw-semibold"><i class="fa-solid fa-save me-2"></i>Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        if (input.type === "password") {
            input.type = "text";
            icon.classList.remove("fa-eye-slash");
            icon.classList.add("fa-eye");
        } else {
            input.type = "password";
            icon.classList.remove("fa-eye");
            icon.classList.add("fa-eye-slash");
        }
    }
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>