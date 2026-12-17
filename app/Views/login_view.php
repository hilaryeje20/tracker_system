<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | MIAA</title>
    <link rel="stylesheet" href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('vendor/fontawesome/css/all.min.css') ?>">

    <!-- Dark Mode Initializer (runs before paint to prevent white flash) -->
    <script>
        const getPreferredTheme = () => {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme) return savedTheme;
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        };
        document.documentElement.setAttribute('data-bs-theme', getPreferredTheme());
    </script>

    <style>
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            z-index: 2000;
            justify-content: center;
            align-items: center;
        }

        [data-bs-theme="dark"] .loading-screen {
            background: rgba(33, 37, 41, 0.85);
        }

        .form-floating>label {
            width: 100%;
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .password-wrapper .form-control {
            padding-right: 3rem;
        }

        @media (max-width: 576px) {
            .form-floating>label {
                font-size: 0.85rem;
            }

            .login-card,
            .card {
                padding-left: 1.25rem;
                padding-right: 1.25rem;
            }
        }
    </style>
</head>

<body>
    <div class="position-absolute top-0 end-0 p-3">
        <button type="button" class="btn btn-outline-secondary rounded-circle" id="theme-toggle-btn" onclick="toggleTheme()" title="Toggle Dark/Light Mode">
            <i class="fa-solid fa-moon" id="theme-icon"></i>
        </button>
    </div>

    <div class="modal fade" id="loginSuccessModal" tabindex="-1" aria-labelledby="loginSuccessModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="loginSuccessModalLabel">Logout Successful</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Successfully Logged Out. Have a great day!
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="loginErrorModal" tabindex="-1" aria-labelledby="loginErrorModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="loginErrorModalLabel"><i class="fa-solid fa-triangle-exclamation me-2"></i>Login Error</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p id="loginErrorMessage">Please check your credentials.</p>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Screen -->
    <div id="loading-screen" class="loading-screen" style="display:none;">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>

    <!-- Login Card -->
    <div class="container p-5">
        <div class="row">
            <div class="col-md-6 offset-md-3">
                <div class="card shadow-lg mt-5" id="login-card">
                    <div class="card-body p-4">
                        <form action="<?= site_url('login/authenticate') ?>" method="post" onsubmit="showLoadingScreen(event)">
                            <?= csrf_field() ?>
                            <div class="text-center mb-4">
                                <img src="<?= base_url('images/Manila_International_Airport_Authority_logo_(2025).png') ?>" alt="MIAA Logo" width="100" height="120">
                            </div>
                            <h2 class="text-center mb-4">Login</h2>

                            <div class="form-floating mb-3">
                                <input type="text" name="employee_no" id="username" class="form-control" placeholder="Employee Number or Email Address" required oninput="formatInput(this)">
                                <label for="username">Employee No. or Email Address</label>
                            </div>

                            <div class="form-floating position-relative mb-3">
                                <input type="password" name="passkey" id="passkey" class="form-control" placeholder="Enter Password" required>
                                <label for="passkey">Password</label>
                                <button type="button" class="btn btn-outline-secondary btn-sm position-absolute top-50 end-0 translate-middle-y me-2"
                                    onclick="togglePasswordVisibility()" tabindex="-1" style="z-index: 2;">
                                    <i class="fa-solid fa-eye-slash" id="togglePasswordIcon"></i>
                                </button>
                            </div>

                            <button class="w-100 btn btn-lg btn-primary fw-semibold" type="submit">Sign in</button>
                        </form>
                    </div>
                </div>
                <p class="mt-5 mb-3 text-muted text-center" id="copyright">&copy; Manila International Airport Authority <?= date('Y') ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        window.addEventListener("pageshow", function(event) {
            var historyTraversal = event.persisted ||
                (typeof window.performance != "undefined" && window.performance.navigation.type === 2);
            if (historyTraversal) {
                window.location.reload();
            }
        });

        function toggleTheme() {
            const currentTheme = document.documentElement.getAttribute('data-bs-theme');
            const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

            document.documentElement.setAttribute('data-bs-theme', newTheme);
            localStorage.setItem('theme', newTheme);
            updateThemeIcon(newTheme);
        }

        function updateThemeIcon(theme) {
            const themeIcon = document.getElementById('theme-icon');
            if (themeIcon) {
                if (theme === 'dark') {
                    themeIcon.classList.replace('fa-moon', 'fa-sun');
                } else {
                    themeIcon.classList.replace('fa-sun', 'fa-moon');
                }
            }
        }

        function formatInput(input) {
            if (/[a-zA-Z@]/.test(input.value)) {
                return;
            }

            let value = input.value.replace(/\D/g, '');
            if (value.length > 4) {
                value = value.slice(0, 4) + '-' + value.slice(4, 9);
            }
            input.value = value;
        }

        function togglePasswordVisibility() {
            const passwordField = document.getElementById("passkey");
            const icon = document.getElementById("togglePasswordIcon");
            if (passwordField.type === "password") {
                passwordField.type = "text";
                icon.classList.replace("fa-eye-slash", "fa-eye");
            } else {
                passwordField.type = "password";
                icon.classList.replace("fa-eye", "fa-eye-slash");
            }
        }

        function showLoadingScreen(event) {
            const form = event.target;
            if (!form.checkValidity()) return;

            document.getElementById('login-card').style.display = 'none';
            document.getElementById('copyright').style.display = 'none';
            document.getElementById('loading-screen').style.display = 'flex';
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateThemeIcon(document.documentElement.getAttribute('data-bs-theme'));

            const params = new URLSearchParams(window.location.search);
            const errorParam = params.get('error');

            if (errorParam) {
                const errorModal = new bootstrap.Modal(document.getElementById('loginErrorModal'));
                const message = document.getElementById('loginErrorMessage');

                if (errorParam === 'badcredentials') {
                    message.textContent = 'Invalid employee number or password. Please try again.';
                } else if (errorParam === 'usernotfound') {
                    message.textContent = 'User does not exist.';
                } else if (errorParam === 'sessionexpired') {
                    message.textContent = 'Your session has expired. Please log in again.';
                } else if (errorParam === 'unauthorized') {
                    message.textContent = 'You must log in to access this page.';
                } else if (errorParam === 'userinvalid') {
                    message.textContent = 'This account is inactive or unauthorized. Please contact the administrator.';
                } else {
                    message.textContent = 'Please check your credentials.';
                }

                errorModal.show();
                history.replaceState(null, '', window.location.pathname);

            } else if (params.has('logout')) {
                const successModal = new bootstrap.Modal(document.getElementById('loginSuccessModal'));
                successModal.show();
                history.replaceState(null, '', window.location.pathname);
            }
        });
    </script>
</body>

</html>