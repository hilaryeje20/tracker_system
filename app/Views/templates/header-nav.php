<?php
$navUserId     = $currentUser['id'] ?? session()->get('user_id');
$navOfficeName = $activeOfficeName ?? session()->get('activeOfficeName') ?? 'My Office';
$isSuperAdmin  = ($navUserId == 17);
$canViewUsage  = $isSuperAdmin || !empty($currentUser['can_view_system_usage']);
$canViewUsers  = $isSuperAdmin || !empty($currentUser['can_view_user_list']);
$canRegister   = $isSuperAdmin || !empty($currentUser['can_register_users']);
?>

<nav class="navbar navbar-expand-lg bg-body-tertiary">
    <div class="container-fluid">
        <a class="navbar-brand" href="<?= site_url('dashboard') ?>">
            <img src="<?= base_url('images/Manila_International_Airport_Authority_logo_(2025).png') ?>" alt="MIAA" width="50" height="60" class="d-inline-block align-text-center">
            Manila International Airport Authority
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0"></ul>

            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center">

                <?php if ($navUserId): ?>
                    <li class="nav-item d-flex align-items-center me-3">
                        <span class="badge bg-secondary p-2 shadow-sm" style="cursor: pointer; font-size: 0.85rem;" data-bs-toggle="modal" data-bs-target="#switchOfficeModal" title="Click to switch temporary office">
                            <i class="fa-solid fa-building me-1"></i>
                            Acting as: <span><?= esc($navOfficeName) ?></span>
                            <i class="fa-solid fa-repeat ms-2"></i>
                        </span>
                    </li>
                <?php endif; ?>

                <li class="nav-item dropdown me-3">
                    <a class="nav-link position-relative" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-bell fa-lg" id="bellIcon"></i>
                        <span id="artaNotifBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-light" style="display: none; font-size: 0.65rem; margin-top: 5px; margin-left: -5px;">
                            0
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-lg p-0 arta-dropdown" aria-labelledby="notifDropdown" style="width: 320px; overflow: hidden;">
                        <li>
                            <h6 class="dropdown-header text-primary fw-bold border-bottom py-3" style="background-color: var(--bs-tertiary-bg);"><i class="fa-solid fa-clipboard-list me-1"></i> ARTA Notifications</h6>
                        </li>
                        <li id="artaNotifContent" class="p-2" style="max-height: 300px; overflow-y: auto;">
                            <div class="text-center text-muted p-3 small">Loading...</div>
                        </li>
                        <li class="border-top">
                            <a class="dropdown-item text-center small text-primary fw-bold py-3 notif-footer-link"
                                style="background-color: var(--bs-tertiary-bg);"
                                href="<?= site_url('dashboard?action=1&fromDate=2000-01-01&toDate=' . date('Y-m-d')) ?>">
                                View all pending documents
                            </a>
                        </li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Menu
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="nav-item">
                            <a class="dropdown-item" href="<?= site_url('dashboard') ?>">
                                <i class="fa-solid fa-chart-line fa-fw me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#officeHistoryModal" onclick="fetchOfficeHistory()">
                                <i class="fa-solid fa-clock-rotate-left fa-fw me-2"></i> My Office History
                            </a>
                        </li>

                        <?php if ($canViewUsage): ?>
                            <li class="nav-item">
                                <a class="dropdown-item" href="<?= site_url('admin/system-usage') ?>">
                                    <i class="fa-solid fa-chart-pie fa-fw me-2"></i> System Usage Report
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($canViewUsers): ?>
                            <li class="nav-item">
                                <a class="dropdown-item" href="<?= site_url('users') ?>">
                                    <i class="fa-solid fa-users fa-fw me-2"></i> User List
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php if ($canRegister): ?>
                            <li class="nav-item">
                                <a class="dropdown-item" href="<?= site_url('register') ?>">
                                    <i class="fa-solid fa-user-plus fa-fw me-2"></i> Register New User
                                </a>
                            </li>
                        <?php endif; ?>

                        <li>
                            <hr class="dropdown-divider">
                        </li>

                        <li onclick="event.stopPropagation()">
                            <label class="dropdown-item d-flex justify-content-between align-items-center mb-0" for="themeSwitch" style="cursor: pointer;">
                                <span>
                                    <i class="fa-solid fa-moon fa-fw me-2" id="theme-icon"></i>
                                    Dark Mode
                                </span>
                                <div class="form-check form-switch ms-4 mb-0">
                                    <input class="form-check-input" type="checkbox" role="switch" id="themeSwitch" onchange="toggleThemeSwitch(event)" style="cursor: pointer;">
                                </div>
                            </label>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form action="<?= site_url('logout') ?>" method="get" style="margin: 0; padding: 0;">
                                <button type="submit" class="dropdown-item" style="width: 100%; text-align: left;">
                                    <i class="fa-solid fa-right-from-bracket fa-fw me-2 text-danger"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<?php if (isset($offices)): ?>
    <div class="modal fade" id="switchOfficeModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="<?= site_url('switch-office') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title"><i class="fa-solid fa-building-user me-2"></i>Switch Active Office</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info py-2 small">
                            <i class="fa-solid fa-circle-info"></i> Select the office you are temporarily assigned to today. You will need their authorization PIN.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Temporary Office</label>
                            <select class="form-select" name="newOfficeId" required>
                                <option value="" disabled selected>Select office...</option>
                                <?php foreach ($offices as $off): ?>
                                    <option value="<?= $off['id'] ?>"><?= esc($off['office']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Authorization PIN</label>
                            <input type="password" class="form-control" name="officePin" required placeholder="Enter PIN (Try 1234 for testing)">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Switch Office</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="modal fade" id="officeHistoryModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fa-solid fa-clock-rotate-left me-2"></i>My Office Switch History</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-hover table-striped mb-0" style="font-size: 0.9rem;">
                    <thead class="position-sticky top-0 shadow-sm" style="z-index: 1;">
                        <tr>
                            <th class="ps-3 py-3">Temporary Office</th>
                            <th class="py-3">Date & Time</th>
                        </tr>
                    </thead>
                    <tbody id="officeHistoryTableBody">
                        <tr>
                            <td colspan="2" class="text-center text-muted py-3">Loading history...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="officeUsageModal" data-bs-backdrop="static" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title"><i class="fa-solid fa-chart-pie me-2"></i>System Usage by Office</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0">
                <table class="table table-hover table-striped mb-0" style="font-size: 0.9rem;">
                    <thead class="position-sticky top-0 shadow-sm" style="z-index: 1;">
                        <tr>
                            <th class="ps-3 py-3">Office Name</th>
                            <th class="py-3 text-center">Total Transactions</th>
                        </tr>
                    </thead>
                    <tbody id="officeUsageTableBody">
                        <tr>
                            <td colspan="2" class="text-center text-muted py-3">Loading statistics...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
    function fetchOfficeHistory() {
        const tableBody = document.getElementById('officeHistoryTableBody');
        tableBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-3"><i class="fa-solid fa-spinner fa-spin me-2"></i>Loading history...</td></tr>';

        fetch('<?= site_url("api/my-office-history") ?>')
            .then(response => response.json())
            .then(data => {
                if (data.length === 0) {
                    tableBody.innerHTML = '<tr><td colspan="2" class="text-center text-muted py-4">No office switch history found.</td></tr>';
                    return;
                }

                let html = '';
                data.forEach(log => {
                    html += `<tr>
                                <td class="fw-bold ps-3 align-middle">${log.officeName}</td>
                                <td class="align-middle">${log.switchedAt}</td>
                             </tr>`;
                });
                tableBody.innerHTML = html;
            })
            .catch(error => {
                tableBody.innerHTML = '<tr><td colspan="2" class="text-center text-danger py-4">Failed to load history. Please try again.</td></tr>';
            });
    }
</script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        function fetchNotifications() {
            fetch('<?= site_url("api/arta-alerts") ?>?t=' + new Date().getTime(), {
                    credentials: 'same-origin',
                    cache: 'no-store'
                })
                .then(response => {
                    if (!response.ok)
                        throw new Error("Network response was not ok");
                    return response.json();
                })
                .then(data => {
                    const badge = document.getElementById('artaNotifBadge');
                    const content = document.getElementById('artaNotifContent');
                    const bell = document.getElementById('bellIcon');

                    if (data && data.total > 0) {
                        badge.innerText = data.total;
                        badge.style.display = 'block';
                        bell.classList.add('fa-shake', 'text-warning');

                        let html = '';
                        if (data.overdue > 0) {
                            html += `<div class="alert alert-danger d-flex align-items-center p-2 mb-2 shadow-sm border-0" style="font-size: 0.85rem;">
                                        <i class="fa-solid fa-circle-exclamation fa-lg me-2"></i>
                                        <div><strong>${data.overdue} OVERDUE</strong> document(s) in your office.</div>
                                     </div>`;
                        }
                        if (data.dueToday > 0) {
                            html += `<div class="alert alert-warning d-flex align-items-center p-2 mb-0 shadow-sm border-0" style="font-size: 0.85rem;">
                                        <i class="fa-solid fa-clock fa-lg me-2"></i>
                                        <div><strong>${data.dueToday} DUE TODAY.</strong> Process before end of day.</div>
                                     </div>`;
                        }
                        content.innerHTML = html;
                    } else {
                        badge.style.display = 'none';
                        bell.classList.remove('fa-shake', 'text-warning');
                        content.innerHTML = `<div class="text-center text-muted p-4"><i class="fa-regular fa-circle-check fa-2x mb-2 text-success"></i><br>You are all caught up!<br>No pending deadlines.</div>`;
                    }
                })
                .catch(err => console.log("Silent Notification Update Failed"));
        }

        fetchNotifications();
        setInterval(fetchNotifications, 30000);
    });
</script>

<script>
    function toggleThemeSwitch(event) {
        const isDark = event.target.checked;
        const newTheme = isDark ? 'dark' : 'light';

        document.documentElement.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeUI(newTheme);
    }

    function updateThemeUI(theme) {
        const themeIcon = document.getElementById('theme-icon');
        const themeSwitch = document.getElementById('themeSwitch');

        if (themeSwitch) {
            themeSwitch.checked = (theme === 'dark');
        }

        if (themeIcon) {
            if (theme === 'dark') {
                themeIcon.classList.replace('fa-sun', 'fa-moon');
            } else {
                themeIcon.classList.replace('fa-moon', 'fa-sun');
            }
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateThemeUI(document.documentElement.getAttribute('data-bs-theme'));
    });
</script>

<style>
    [data-bs-theme="dark"] .arta-dropdown {
        background-color: #2b3035 !important;
        border: 1px solid #495057 !important;
    }

    [data-bs-theme="dark"] .notif-footer-link:hover {
        background-color: #343a40 !important;
    }
</style>