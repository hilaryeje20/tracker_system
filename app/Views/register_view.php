<?php

/**
 * @var array $offices
 */
?>
<?= view('templates/head', ['title' => 'Register New User']) ?>

<style>
    .loading-screen {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.8);
        z-index: 1050;
        justify-content: center;
        align-items: center;
    }

    [data-bs-theme="dark"] .loading-screen {
        background: rgba(33, 37, 41, 0.85);
    }
</style>

<div id="loading-screen" class="loading-screen" style="display: none;">
    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
        <span class="visually-hidden">Loading...</span>
    </div>
</div>

<div class="container mt-5 mb-5" id="register-form">
    <div class="card shadow-lg" style="max-width: 600px; margin: 0 auto;">
        <div class="card-body p-4">
            <h2 class="text-center mb-4">Register New User</h2>

            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger py-2" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i><?= esc(session()->getFlashdata('error')) ?>
                </div>
            <?php endif; ?>

            <form action="<?= site_url('register') ?>" method="post" onsubmit="showLoadingScreen(event)">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="firstName" class="form-label">First Name</label>
                    <input type="text" class="form-control" id="firstName" name="first_name" placeholder="Enter First Name" required />
                </div>

                <div class="mb-3">
                    <label for="lastName" class="form-label">Last Name</label>
                    <input type="text" class="form-control" id="lastName" name="last_name" placeholder="Enter Last Name" required />
                </div>

                <div class="mb-3">
                    <label for="office" class="form-label">Office</label>
                    <select class="form-select" id="office" name="office_id" required>
                        <?php foreach ($offices as $office): ?>
                            <option value="<?= esc($office['id']) ?>"><?= esc($office['office']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="employeeNo" class="form-label">Employee Number</label>
                    <input type="text" class="form-control" id="employeeNo" name="employee_no" placeholder="Enter Employee Number (e.g. 1234-56789)" required />
                    <small id="employeeNoWarning" class="text-danger d-none">This Employee No. already exists.</small>
                </div>

                <div class="mb-3 position-relative">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control pe-5" id="password" name="passkey" placeholder="Enter Password" required />
                        <button type="button" class="btn btn-outline-secondary btn-sm position-absolute top-50 end-0 translate-middle-y me-2"
                            onclick="togglePassword('password', 'newPasswordIcon')" style="z-index: 2;" tabindex="-1">
                            <i class="fa-solid fa-eye-slash" id="newPasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-4 position-relative">
                    <label for="confirmPassword" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control pe-5" id="confirmPassword" placeholder="Confirm Password" required />
                        <button type="button" class="btn btn-outline-secondary btn-sm position-absolute top-50 end-0 translate-middle-y me-2"
                            onclick="togglePassword('confirmPassword', 'confirmPasswordIcon')" style="z-index: 2;" tabindex="-1">
                            <i class="fa-solid fa-eye-slash" id="confirmPasswordIcon"></i>
                        </button>
                    </div>
                    <small id="passwordMismatchWarning" class="text-danger d-none mt-1">Passwords do not match.</small>
                </div>

                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-primary fw-semibold" id="submitBtn" disabled>Register</button>
                    <a href="<?= site_url('dashboard') ?>" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    function togglePassword(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);

        if (input.type === "password") {
            input.type = "text";
            icon.classList.replace("fa-eye-slash", "fa-eye");
        } else {
            input.type = "password";
            icon.classList.replace("fa-eye", "fa-eye-slash");
        }
    }

    function showLoadingScreen(event) {
        const form = event.target;
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        if (!form.checkValidity() || password !== confirmPassword) {
            event.preventDefault();
            if (password !== confirmPassword) alert('Passwords do not match!');
            return;
        }

        event.preventDefault();
        document.getElementById('register-form').style.display = 'none';
        document.getElementById('loading-screen').style.display = 'flex';

        setTimeout(function() {
            form.submit();
        }, 1000);
    }

    const employeeNoInput = document.getElementById('employeeNo');
    const warningText = document.getElementById('employeeNoWarning');
    const submitBtn = document.getElementById('submitBtn');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirmPassword');
    const checkEmployeeNoUrl = '<?= site_url("check-employeeNo") ?>';

    employeeNoInput.addEventListener('input', function() {
        const rawValue = this.value.replace(/\D/g, '');
        let formatted = rawValue;
        if (rawValue.length > 4) {
            formatted = rawValue.slice(0, 4) + '-' + rawValue.slice(4, 9);
        }
        this.value = formatted;

        if (rawValue.length === 9) {
            checkEmployeeNoExists(formatted);
        } else {
            hideEmployeeNoWarning();
        }
    });

    function checkEmployeeNoExists(employeeNo) {
        $.ajax({
            url: checkEmployeeNoUrl,
            method: 'GET',
            data: {
                employeeNo: employeeNo
            },
            dataType: 'json',
            success: function(exists) {
                if (exists === true) {
                    warningText.classList.remove('d-none');
                    submitBtn.disabled = true;
                } else {
                    warningText.classList.add('d-none');
                    validateForm();
                }
            },
            error: function(xhr) {
                console.error("AJAX error:", xhr.responseText);
                submitBtn.disabled = true;
            }
        });
    }

    function hideEmployeeNoWarning() {
        warningText.classList.add('d-none');
        submitBtn.disabled = true;
    }

    function validateForm() {
        const password = passwordInput.value;
        const confirmPassword = confirmPasswordInput.value;
        const employeeNoValid = warningText.classList.contains('d-none') && employeeNoInput.value.length === 10;
        const mismatchWarning = document.getElementById('passwordMismatchWarning');

        if (password && confirmPassword && password !== confirmPassword) {
            mismatchWarning.classList.remove('d-none');
        } else {
            mismatchWarning.classList.add('d-none');
        }

        submitBtn.disabled = !(password && confirmPassword && password === confirmPassword && employeeNoValid);
    }

    passwordInput.addEventListener('input', validateForm);
    confirmPasswordInput.addEventListener('input', validateForm);
</script>
</body>

</html>