<?php

/**
 * @var array $users
 * @var string|null $query
 */
?>
<?= view('templates/head', ['title' => 'Users']) ?>

<div class="container mt-5 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0 fw-bold"><i class="fa-solid fa-users me-2 text-primary"></i>Users</h2>
        <a href="<?= site_url('dashboard') ?>" class="btn btn-sm btn-outline-secondary">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Dashboard
        </a>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
            <i class="fa-solid fa-check-circle me-2"></i><?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i><?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form class="d-flex mb-3 justify-content-end" method="get" action="<?= site_url('users') ?>">
        <input class="form-control me-2" type="search" name="query"
            value="<?= esc($query ?? '') ?>" placeholder="Search by employee no. or name"
            aria-label="Search" style="max-width: 300px;" />
        <button type="submit" class="btn btn-outline-secondary">Search</button>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>Employee Number</th>
                    <th>Full Name</th>
                    <th>Office</th>
                    <th class="text-center">System Usage</th>
                    <th class="text-center">User List</th>
                    <th class="text-center">Register Users</th>
                    <th class="text-center">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No users found</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $uid = $user['id'];
                        $isSuperAdmin = ($uid == 17);
                        $officeName = $user['office_name'] ?? $user['office'] ?? 'No Office';
                        ?>
                        <tr>
                            <td><?= esc($user['employee_no'] ?? '') ?></td>
                            <td><?= esc(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></td>
                            <td><?= esc($officeName) ?></td>

                            <!-- 1. System Usage Toggle -->
                            <td class="text-center">
                                <div class="form-check form-switch d-flex justify-content-center m-0">
                                    <?php if (!$isSuperAdmin): ?>
                                        <input class="form-check-input usage-toggle shadow-sm" type="checkbox" role="switch"
                                            style="cursor: pointer; transform: scale(1.3);"
                                            id="toggle-usage-<?= esc($uid) ?>"
                                            data-user-id="<?= esc($uid) ?>"
                                            data-tab="usage"
                                            <?= !empty($user['can_view_system_usage']) ? 'checked' : '' ?>>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- 2. User List Toggle -->
                            <td class="text-center">
                                <div class="form-check form-switch d-flex justify-content-center m-0">
                                    <?php if (!$isSuperAdmin): ?>
                                        <input class="form-check-input usage-toggle shadow-sm" type="checkbox" role="switch"
                                            style="cursor: pointer; transform: scale(1.3);"
                                            id="toggle-users-<?= esc($uid) ?>"
                                            data-user-id="<?= esc($uid) ?>"
                                            data-tab="users"
                                            <?= !empty($user['can_view_user_list']) ? 'checked' : '' ?>>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <!-- 3. Register Users Toggle -->
                            <td class="text-center">
                                <div class="form-check form-switch d-flex justify-content-center m-0">
                                    <?php if (!$isSuperAdmin): ?>
                                        <input class="form-check-input usage-toggle shadow-sm" type="checkbox" role="switch"
                                            style="cursor: pointer; transform: scale(1.3);"
                                            id="toggle-register-<?= esc($uid) ?>"
                                            data-user-id="<?= esc($uid) ?>"
                                            data-tab="register"
                                            <?= !empty($user['can_register_users']) ? 'checked' : '' ?>>
                                    <?php else: ?>
                                        <span class="badge bg-primary">Admin</span>
                                    <?php endif; ?>
                                </div>
                            </td>

                            <td class="text-center">
                                <a href="<?= site_url('users/' . $uid . '/change-password') ?>"
                                    class="btn btn-warning btn-sm">
                                    <i class="fa-solid fa-key me-1"></i>Change Password
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center mt-3">
        <?= isset($pager) ? $pager->links() : '' ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const toggleAccessUrl = '<?= site_url("admin/toggle-access") ?>';
        const csrfTokenName = '<?= csrf_token() ?>';

        document.querySelectorAll('.usage-toggle').forEach(toggle => {
            toggle.addEventListener('change', function() {
                const userId = this.getAttribute('data-user-id');
                const isChecked = this.checked;
                const originalState = !isChecked;
                const tabToToggle = this.getAttribute('data-tab');

                const csrfMeta = document.querySelector(`meta[name="${csrfTokenName}"]`);
                const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
                const csrfHeader = document.querySelector('meta[name="_csrf_header"]')?.getAttribute('content');

                const headers = {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                };

                if (csrfHeader && csrfToken) {
                    headers[csrfHeader] = csrfToken;
                }

                const bodyParams = new URLSearchParams({
                    userId: userId,
                    tab: tabToToggle,
                    status: isChecked ? 'true' : 'false'
                });

                if (csrfToken) {
                    bodyParams.append(csrfTokenName, csrfToken);
                }

                fetch(toggleAccessUrl, {
                        method: 'POST',
                        headers: headers,
                        credentials: 'same-origin',
                        body: bodyParams
                    })
                    .then(response => {
                        if (!response.ok) throw new Error('Permission Denied');
                        return response.json();
                    })
                    .then(data => {
                        // Update CSRF meta tag if your controller returns a refreshed token
                        if (data && data.csrf_hash && csrfMeta) {
                            csrfMeta.setAttribute('content', data.csrf_hash);
                        }
                    })
                    .catch(error => {
                        console.error(error);
                        alert('Failed to update permission. Check server logs.');
                        this.checked = originalState;
                    });
            });
        });
    });
</script>
</body>

</html>