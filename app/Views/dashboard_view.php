<?php

/**
 * @var array $currentUser
 * @var array $documents
 * @var array $offices
 * @var array $actions
 * @var array $statuses
 * @var array $types
 */

$userId  = session()->get('user_id');
$isAdmin = ($userId == 17);
$isBoss  = ($userId == 26);
$today   = date('Y-m-d');
?>

<?= view('templates/head', ['title' => 'Document Tracker']) ?>

<!-- Required Libraries for QR Scanning & PDF Slip Generation -->
<script src="<?= base_url('vendor/html5-qrcode/html5-qrcode.min.js') ?>"></script>
<script src="<?= base_url('vendor/pdf-lib/pdf-lib.min.js') ?>"></script>

<style>
    .pagination {
        gap: 4px;
    }

    .pagination li {
        margin: 0 4px;
    }

    #new-doc-alert {
        animation: fadeIn 0.5s ease-in-out;
        border-radius: 5px;
        padding: 15px;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }

        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideDown {
        from {
            transform: translate(-50%, -20px);
            opacity: 0;
        }

        to {
            transform: translate(-50%, 0);
            opacity: 1;
        }
    }

    .clickable-card {
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
    }

    .clickable-card:hover {
        transform: scale(1.03);
        box-shadow: 0 6px 15px rgba(0, 0, 0, 0.15);
    }

    /* TIMELINE STYLES */
    .timeline {
        position: relative;
        padding-left: 30px;
        border-left: 3px solid #e9ecef;
    }

    .timeline-item {
        position: relative;
        margin-bottom: 30px;
    }

    .timeline-icon {
        position: absolute;
        left: -41px;
        top: 0;
        width: 25px;
        height: 25px;
        border-radius: 50%;
        background-color: #fff;
        border: 3px solid #0d6efd;
        z-index: 1;
    }

    .timeline-icon.void {
        border-color: #dc3545;
        background-color: #dc3545;
    }

    .timeline-icon.resolved {
        border-color: #198754;
        background-color: #198754;
    }

    .timeline-content {
        background: #f8f9fa;
        border-radius: 6px;
        padding: 15px;
        position: relative;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .timeline-date {
        font-size: 0.85em;
        color: #6c757d;
        margin-bottom: 5px;
    }

    .timeline-title {
        font-weight: bold;
        font-size: 1.1em;
        margin-bottom: 5px;
        color: #343a40;
    }

    .row-closed {
        background-color: rgba(25, 135, 84, 0.03) !important;
    }

    /* DARK MODE TIMELINE STYLES */
    [data-bs-theme="dark"] .timeline-content {
        background-color: #212529 !important;
        border: 1px solid #495057;
        color: #dee2e6 !important;
    }

    [data-bs-theme="dark"] .timeline-title {
        color: #ffffff !important;
    }

    [data-bs-theme="dark"] .timeline-content .text-muted,
    [data-bs-theme="dark"] .timeline-content .text-dark {
        color: #adb5bd !important;
    }

    [data-bs-theme="dark"] .timeline-content .badge.bg-light {
        background-color: #343a40 !important;
        color: #f8f9fa !important;
        border-color: #6c757d !important;
    }

    [data-bs-theme="dark"] .timeline {
        border-left-color: #495057 !important;
    }

    [data-bs-theme="dark"] .timeline-icon {
        background-color: #2b3035 !important;
    }

    [data-bs-theme="dark"] #trackDocSubject {
        color: #6ea8fe !important;
    }

    [data-bs-theme="dark"] #printHistoryBtn {
        color: #dee2e6 !important;
        border-color: #6c757d !important;
    }

    [data-bs-theme="dark"] #printHistoryBtn:hover {
        background-color: #495057 !important;
        color: #ffffff !important;
    }

    [data-bs-theme="dark"] .modal-header .btn-close {
        filter: invert(1) grayscale(100%) brightness(200%) !important;
    }

    [data-bs-theme="dark"] .timeline-content .badge.bg-info,
    [data-bs-theme="dark"] .timeline-content .badge.bg-warning {
        color: #212529 !important;
    }
</style>

<?php if (isset($_GET['duplicateError']) || session()->getFlashdata('duplicateError')): ?>
    <div class="alert alert-warning m-3" role="alert">
        A document with the same QRIL number already exists.
    </div>
<?php endif; ?>

<div id="global-spinner" class="d-none justify-content-center align-items-center position-fixed top-0 start-0 w-100 h-100 bg-white bg-opacity-75" style="z-index: 10060;">
    <div class="text-center">
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="mt-2 fw-bold text-primary">Processing...</p>
    </div>
</div>

<div class="container">
    <!-- SUMMARY CARDS -->
    <div class="col-md-12">
        <div class="container">
            <?php if (!$isAdmin): ?>
                <div class="row">
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <a href="<?= site_url('dashboard?fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card-body text-decoration-none text-reset">
                                <h3>Total Documents</h3>
                                <p class="display-4"><?= esc($totalDocuments ?? 0) ?></p>
                            </a>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <a href="<?= site_url('dashboard?status=1&fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card text-center clickable-card text-decoration-none text-reset">
                            <div class="card-body">
                                <h3>Incoming Documents</h3>
                                <p class="display-4"><?= esc($notDeployedDocuments ?? 0) ?></p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mt-3">
                        <a href="<?= site_url('dashboard?status=2&fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card text-center clickable-card text-decoration-none text-reset">
                            <div class="card-body">
                                <h3>Outgoing Documents</h3>
                                <p class="display-4"><?= esc($deployedDocuments ?? 0) ?></p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mt-3">
                        <a href="<?= site_url('dashboard?action=2&fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card text-center clickable-card text-decoration-none text-reset">
                            <div class="card-body">
                                <h3>Processed Documents</h3>
                                <p class="display-4"><?= esc($resolvedDocuments ?? 0) ?></p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mt-3">
                        <a href="<?= site_url('dashboard?action=1&fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card text-center clickable-card text-decoration-none text-reset">
                            <div class="card-body">
                                <h3>Pending Documents</h3>
                                <p class="display-4"><?= esc($unresolvedDocuments ?? 0) ?></p>
                            </div>
                        </a>
                    </div>
                    <div class="col-md-4 mt-3">
                        <a href="<?= site_url('dashboard?voided=true&fromDate=' . esc($fromDate ?? '') . '&toDate=' . esc($toDate ?? '')) ?>" class="card text-center clickable-card text-decoration-none text-reset">
                            <div class="card-body">
                                <h3>Voided Documents</h3>
                                <p class="display-4"><?= esc($voidedDocuments ?? 0) ?></p>
                            </div>
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Total Documents</h3>
                                <p class="display-4"><?= esc($totalDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Incoming Documents</h3>
                                <p class="display-4"><?= esc($notDeployedDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Outgoing Documents</h3>
                                <p class="display-4"><?= esc($deployedDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Processed Documents</h3>
                                <p class="display-4"><?= esc($resolvedDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Pending Documents</h3>
                                <p class="display-4"><?= esc($unresolvedDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mt-3">
                        <div class="card text-center clickable-card">
                            <div class="card-body">
                                <h3>Voided Documents</h3>
                                <p class="display-4"><?= esc($voidedDocuments ?? 0) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ARTA DEADLINES ALERT BANNER -->
    <?php if (!empty($dueTodayCount) || !empty($overdueCount)): ?>
        <div class="alert alert-danger shadow-sm alert-dismissible fade show mt-4" role="alert" style="border-left: 5px solid #dc3545;">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-bell fa-shake fa-2x me-3"></i>
                <div>
                    <strong class="fs-5">Action Required: ARTA Deadlines</strong><br>
                    <span>
                        You have
                        <?php if (!empty($dueTodayCount) && $dueTodayCount > 0): ?>
                            <strong><?= esc($dueTodayCount) ?> document(s) due TODAY</strong>
                        <?php endif; ?>
                        <?php if (!empty($dueTodayCount) && $dueTodayCount > 0 && !empty($overdueCount) && $overdueCount > 0): ?>
                            and
                        <?php endif; ?>
                        <?php if (!empty($overdueCount) && $overdueCount > 0): ?>
                            <strong><?= esc($overdueCount) ?> OVERDUE document(s)</strong>
                        <?php endif; ?>
                        pending in your office. Please process them immediately.
                    </span>
                </div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- SEARCH BAR -->
    <form class="d-flex mt-5 justify-content-end" onsubmit="event.preventDefault();">
        <input class="form-control me-2" id="searchInput" type="search" name="query"
            value="<?= esc($query ?? '') ?>" placeholder="Search" aria-label="Search"
            oninput="submitOnInputChange()" style="max-width: 300px;" />
    </form>

    <!-- ACTION BUTTONS & DATE FILTER -->
    <div class="row mt-4 align-items-center justify-content-between">
        <div class="col-auto ms-2">
            <?php if (!$isAdmin && !$isBoss): ?>
                <button class="btn btn-primary clickable-card" id="addButton" data-bs-toggle="modal" data-bs-target="#addDocumentModal">
                    <i class="fa-solid fa-plus"></i> Add Document
                </button>
                <button class="btn btn-success clickable-card" data-bs-toggle="modal" data-bs-target="#qrScannerModal" onclick="openQrScannerModal()">
                    <i class="fa-solid fa-qrcode"></i> Scan QR Code
                </button>
            <?php endif; ?>
        </div>

        <div class="col-auto me-2">
            <form class="form-inline d-flex align-items-center" method="get" action="<?= site_url('dashboard') ?>">
                <label for="fromDate" class="me-1">From:</label>
                <input type="date" class="form-control me-2" id="fromDate" name="fromDate" value="<?= esc($fromDate ?? '') ?>" />
                <label for="toDate" class="me-1">To:</label>
                <input type="date" class="form-control me-2" id="toDate" name="toDate" value="<?= esc($toDate ?? '') ?>" />
                <button type="submit" class="btn btn-outline-secondary btn-sm">Search</button>
            </form>
        </div>
    </div>

    <!-- DOCUMENTS TABLE -->
    <div class="card mt-5 mb-5">
        <div class="card-body">
            <h2><?= esc($tableTitle ?? 'Documents') ?></h2>
            <div class="table-responsive">
                <table class="table table-bordered" id="documentsTable" style="table-layout: auto; width: 100%;">
                    <thead>
                        <tr>
                            <th style="min-width: 160px;">Date Received</th>
                            <th>Subject</th>
                            <th>Office</th>
                            <th>Concerned Staff</th>
                            <th>Direction</th>
                            <th>Due Date</th>
                            <th>History</th>
                            <?php if (!$isAdmin): ?>
                                <th>Edit</th>
                                <?php if (!$isBoss): ?>
                                    <th>Void</th>
                                <?php endif; ?>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($documents)): ?>
                            <tr>
                                <td colspan="9" class="text-center p-5 text-muted">
                                    <div style="padding: 30px;">
                                        <i class="fa-regular fa-folder-open fa-3x mb-3" aria-hidden="true"></i>
                                        <h4>No documents found</h4>
                                        <p>There are no documents matching your selection or date range.</p>
                                        <a href="<?= site_url('dashboard') ?>" class="btn btn-outline-secondary btn-sm mt-2">Clear Filters</a>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($documents as $row): ?>
                                <?php $isVoided = !empty($row['if_voided']) && $row['if_voided'] == 1; ?>
                                <tr class="<?= $isVoided ? 'table-secondary text-muted' : '' ?>">
                                    <td>
                                        <?php if (!empty($row['received_at']) && $row['received_at'] !== '0000-00-00 00:00:00'): ?>
                                            <?= date('m-d-Y', strtotime($row['received_at'])) ?>
                                        <?php elseif (!empty($row['outgoing_dt']) && $row['outgoing_dt'] !== '0000-00-00 00:00:00'): ?>
                                            <?= date('m-d-Y', strtotime($row['outgoing_dt'])) ?>
                                        <?php elseif (!empty($row['created_at'])): ?>
                                            <?= date('m-d-Y', strtotime($row['created_at'])) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= esc($row['subject'] ?? '') ?></td>
                                    <td><?= esc($row['office'] ?: ($row['external_office'] ?? 'N/A')) ?></td>
                                    <td><?= esc($row['concerned_staff'] ?? '') ?></td>

                                    <td>
                                        <?php if ($isVoided): ?>
                                            <span class="text-danger fw-bold">Voided</span>
                                        <?php else: ?>
                                            <span class="<?= ($row['status_id'] ?? 0) == 3 ? 'text-success fw-bold' : '' ?>">
                                                <?= esc($row['status'] ?? '') ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <?php if (!empty($row['due_date']) && $row['due_date'] !== '0000-00-00'): ?>
                                            <?php $isOverdue = date('Y-m-d', strtotime($row['due_date'])) < $today; ?>
                                            <span class="badge <?= $isOverdue ? 'bg-danger' : 'bg-primary' ?>" title="ARTA Deadline">
                                                <?= date('m-d-Y', strtotime($row['due_date'])) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">N/A</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <button class="btn btn-info text-white btn-sm" title="Document History"
                                            onclick="openTrackingModal(this)"
                                            data-id="<?= esc($row['document_id']) ?>"
                                            data-subject="<?= esc($row['subject'] ?? '') ?>">
                                            <i class="fa-solid fa-clock-rotate-left"></i>
                                        </button>
                                    </td>

                                    <?php if (!$isAdmin): ?>
                                        <td>
                                            <?php if (!$isVoided): ?>
                                                <a href="#" class="btn btn-sm eBtn edit-btn <?= ($isBoss || ($row['status_id'] ?? 0) == 3) ? 'btn-outline-secondary' : 'btn-primary' ?>"
                                                    data-id="<?= esc($row['document_id']) ?>"
                                                    data-source="<?= esc($row['docu_source_id'] ?? '') ?>"
                                                    data-type="<?= esc($row['docu_type_id'] ?? '') ?>"
                                                    data-doc-id="<?= esc($row['qril_no'] ?? '') ?>"
                                                    data-docu-name="<?= esc($row['subject'] ?? '') ?>"
                                                    data-subject="<?= esc($row['subject'] ?? '') ?>"
                                                    data-office="<?= esc($row['office_id'] ?? '') ?>"
                                                    data-to-office="<?= esc($row['to_office'] ?? '') ?>"
                                                    data-received-at="<?= esc($row['received_at'] ?? '') ?>"
                                                    data-action="<?= esc($row['action_id'] ?? '') ?>"
                                                    data-concerned-staff="<?= esc($row['concerned_staff'] ?? '') ?>"
                                                    data-staff="<?= esc($row['concerned_staff'] ?? '') ?>"
                                                    data-external-office="<?= esc($row['external_office'] ?? '') ?>"
                                                    data-docu-status="<?= esc($row['status_id'] ?? '') ?>"
                                                    data-status="<?= esc($row['status_id'] ?? '') ?>"
                                                    data-attachment="<?= esc($row['attachment'] ?? '') ?>"
                                                    data-outgoing-date="<?= esc($row['outgoing_dt'] ?? '') ?>"
                                                    data-qr-code-path="<?= esc($row['qr_code_path'] ?? '') ?>"
                                                    data-remarks="<?= esc($row['remarks'] ?? '') ?>"
                                                    data-reference-no="<?= esc($row['reference_no'] ?? '') ?>"
                                                    data-is-boss="<?= $isBoss ? 'true' : 'false' ?>"
                                                    data-processing-days="<?= esc($row['processing_days'] ?? '') ?>"
                                                    data-actions-taken="<?= esc($row['actions_taken'] ?? '') ?>"
                                                    data-due-date="<?= esc($row['due_date'] ?? '') ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#updateDocumentModal">
                                                    <i class="<?= ($isBoss || ($row['status_id'] ?? 0) == 3) ? 'fa-solid fa-eye' : 'fa-solid fa-pen-to-square' ?>" title="Update Document"></i>
                                                </a>
                                            <?php else: ?>
                                                <button class="btn btn-sm btn-secondary" disabled><i class="fa-solid fa-ban"></i></button>
                                            <?php endif; ?>
                                        </td>

                                        <?php if (!$isBoss): ?>
                                            <td>
                                                <?php if (!$isVoided): ?>
                                                    <form action="<?= site_url('document/void') ?>" method="post"
                                                        onsubmit="return confirm('Are you sure you want to void this document for YOUR office? The originating office will not be affected.') ? (showGlobalSpinner(event), true) : false;">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="id" value="<?= esc($row['document_id']) ?>" />
                                                        <input type="hidden" name="officeId" value="<?= esc(session()->get('activeOfficeId') ?? session()->get('office_id')) ?>" />
                                                        <input type="hidden" name="remarks" value="Voided" />
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Void Document for this Office">
                                                            <i class="fa-solid fa-ban"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Voided</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- CODEIGNITER PAGINATION -->
            <div class="d-flex justify-content-center mt-3">
                <?= isset($pager) ? $pager->links() : '' ?>
            </div>
        </div>
    </div>
</div>

<!-- TRACKING MODAL -->
<div class="modal fade" id="trackingModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title mb-0"><i class="fa-solid fa-clock-rotate-left"></i> Document History</h5>
                <div class="ms-auto d-flex align-items-center">
                    <button type="button" class="btn btn-outline-secondary btn-sm me-3" id="printHistoryBtn" onclick="handlePrintClick()">
                        <i class="fa-solid fa-print"></i> Print Slip
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <h5 id="trackDocSubject" class="text-primary mb-4 fw-bold"></h5>
                <div class="timeline" id="timelineContainer"></div>
            </div>
        </div>
    </div>
</div>

<!-- QR SCANNER MODAL -->
<div class="modal fade" id="qrScannerModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="qrScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header d-flex justify-content-between align-items-center">
                <h5 class="modal-title">Scan QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" onclick="stopQrScanner()"></button>
            </div>
            <div class="modal-body">
                <div id="qr-reader" style="width: 100%"></div>
            </div>
        </div>
    </div>
</div>

<div id="printQrContainer" class="d-none">
    <div style="text-align: right; padding: 20px;">
        <img id="qrPrintImage" alt="QR Code" style="width: 150px;" />
    </div>
</div>

<!-- VOID SUCCESS MODAL -->
<div class="modal fade" id="voidSuccessModal" tabindex="-1" aria-labelledby="voidSuccessModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title text-danger fw-bold" id="voidSuccessModalLabel">
                    <i class="fa-solid fa-ban me-2"></i>Document Voided
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-3">
                <p class="mb-0">The document has been voided for your office.</p>
            </div>
            <div class="modal-footer border-0 justify-content-center">
                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

<!-- MODALS -->
<?= view('add_view') ?>
<?= view('update_view') ?>

<script src="<?= base_url('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>

<script>
    document.addEventListener("DOMContentLoaded", function() {
        const updateSuccess = <?= json_encode(session()->getFlashdata('updateSuccess') ? true : false) ?>;
        if (updateSuccess) {
            const updateModalEl = document.getElementById('updateSuccessModal');
            if (updateModalEl) new bootstrap.Modal(updateModalEl).show();
        }

        const voidSuccess = <?= json_encode(session()->getFlashdata('voidSuccess') ? true : false) ?>;
        if (voidSuccess) {
            const voidModalEl = document.getElementById('voidSuccessModal');
            if (voidModalEl) new bootstrap.Modal(voidModalEl).show();
        }

        const errorMsg = <?= json_encode(session()->getFlashdata('error') ?? null) ?>;
        const updateErrorMsg = <?= json_encode(session()->getFlashdata('updateError') ?? null) ?>;
        const finalError = errorMsg || updateErrorMsg;

        if (finalError && typeof finalError === 'string' && finalError !== 'true' && finalError !== '1') {
            const alertDiv = document.createElement('div');
            alertDiv.className = 'alert alert-danger alert-dismissible fade show shadow-lg';
            alertDiv.style.cssText = 'position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 9999; min-width: 400px; border-left: 5px solid #dc3545; animation: slideDown 0.4s ease-out;';
            alertDiv.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-triangle-exclamation fa-2x me-3 text-danger"></i>
                    <div>
                        <strong>Action Failed!</strong><br>
                        <span>${finalError}</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
            document.body.appendChild(alertDiv);

            setTimeout(() => {
                if (alertDiv && document.body.contains(alertDiv)) {
                    new bootstrap.Alert(alertDiv).close();
                }
            }, 8000);
        }

        // --- REAL-TIME ACTIVITY POLLING ---
        let localLatestId = <?= (int) ($currentMaxId ?? 0) ?>;

        function checkForNewDocuments() {
            fetch('<?= site_url("dashboard/latest-document-id") ?>?t=' + new Date().getTime(), {
                    credentials: 'same-origin',
                    cache: 'no-store'
                })
                .then(r => r.ok ? r.json() : null)
                .then(data => {
                    if (data && data.latestId > localLatestId) showNewDocumentAlert();
                })
                .catch(e => console.error(e));
        }

        function showNewDocumentAlert() {
            if (!document.getElementById('new-doc-alert')) {
                const alertDiv = document.createElement('div');
                alertDiv.id = 'new-doc-alert';
                alertDiv.className = 'alert alert-info shadow-lg';
                alertDiv.style.cssText = 'position: fixed; bottom: 20px; right: 20px; z-index: 9999; min-width: 300px; border-left: 5px solid #0dcaf0; animation: slideIn 0.5s ease-out;';
                alertDiv.innerHTML = `
                    <div class="d-flex justify-content-between align-items-center">
                        <div><strong>New Activity!</strong><br><small>A document has been added or updated.</small></div>
                        <button onclick="location.reload()" class="btn btn-sm btn-primary ms-3"><i class="fa-solid fa-arrows-rotate"></i> Refresh</button>
                    </div>`;
                document.body.appendChild(alertDiv);
            }
        }
        setInterval(checkForNewDocuments, 5000);

        // --- SESSION WATCHDOG ---
        setInterval(() => {
            fetch('<?= site_url("auth/session-check") ?>', {
                    credentials: 'same-origin'
                })
                .then(r => {
                    if (r.status === 401) showSessionExpiredModal();
                })
                .catch(console.error);
        }, 10000);

        window.showSessionExpiredModal = function() {
            alert("Session Expired. Please login again.");
            window.location.href = '<?= site_url("login") ?>';
        };

        // --- LIVE SEARCH ---
        const tbody = document.querySelector('#documentsTable tbody');

        window.submitOnInputChange = function() {
            const query = document.getElementById('searchInput').value.trim();
            const currentUrl = new URL(window.location.href);
            if (query !== "") currentUrl.searchParams.set('query', query);
            else currentUrl.searchParams.delete('query');

            fetch(currentUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, "text/html");
                    const newTbody = doc.querySelector('#documentsTable tbody');
                    if (tbody && newTbody) {
                        tbody.innerHTML = newTbody.innerHTML;
                        if (typeof attachUpdateButtonListeners === 'function') attachUpdateButtonListeners();
                    }
                })
                .catch(err => console.error('Search failed', err));
        };

        // --- TRACKING HISTORY MODAL ---
        window.openTrackingModal = function(button) {
            const docId = button.getAttribute('data-id');
            const subject = button.getAttribute('data-subject');

            document.getElementById('printHistoryBtn').setAttribute('data-doc-id', docId);
            document.getElementById('trackDocSubject').textContent = subject;
            const container = document.getElementById('timelineContainer');
            container.innerHTML = '<div class="text-center"><div class="spinner-border text-primary"></div></div>';

            new bootstrap.Modal(document.getElementById('trackingModal')).show();

            fetch('<?= site_url("document/track/") ?>' + docId)
                .then(response => response.json())
                .then(data => {
                    container.innerHTML = '';
                    if (!data || data.length === 0) {
                        container.innerHTML = '<p class="text-muted">No history found.</p>';
                        return;
                    }

                    data.forEach((step) => {
                        let displayAction = step.action;
                        if (displayAction === 'Resolved') displayAction = 'Processed';
                        if (displayAction === 'Unresolved') displayAction = 'Pending';

                        let iconClass = step.voided ? 'void' : (displayAction === 'Processed' ? 'resolved' : '');

                        let actionsTakenHtml = (step.actionsTaken && step.actionsTaken.trim() !== "") ?
                            `<div class="mt-2 p-2 bg-info bg-opacity-10 border border-info rounded"><small class="text-dark"><strong><i class="fa-solid fa-list-check"></i> Actions Taken:</strong> ${step.actionsTaken}</small></div>` :
                            '';

                        let remarksHtml = (step.remarks && step.remarks.trim() !== "") ?
                            `<div class="mt-2 p-2 bg-warning bg-opacity-10 border border-warning rounded"><small class="text-dark"><strong><i class="fa-regular fa-comment"></i> Remark:</strong> ${step.remarks}</small></div>` :
                            '';

                        let dateHtml = '';
                        if (step.receivedDate) dateHtml = `<span class="text-success fw-bold me-2"><i class="fa-solid fa-download me-1"></i> Received: ${step.receivedDate}</span>`;
                        else if (step.outgoingDate) dateHtml = `<span class="text-primary fw-bold me-2"><i class="fa-solid fa-paper-plane me-1"></i> Sent: ${step.outgoingDate}</span>`;
                        else if (step.createdDate) dateHtml = `<span class="text-secondary fw-bold me-2"><i class="fa-regular fa-clock me-1"></i> Date: ${step.createdDate}</span>`;

                        let durationHtml = step.duration ?
                            `<span class="badge bg-light text-dark border shadow-sm"><i class="fa-solid fa-hourglass-half me-1 text-secondary"></i> ${step.duration}</span>` :
                            '';

                        container.innerHTML += `
                            <div class="timeline-item">
                                <div class="timeline-icon ${iconClass}"></div>
                                <div class="timeline-content">
                                    <div class="d-flex justify-content-between align-items-center mb-2 border-bottom pb-2">
                                        <div style="font-size: 0.85rem;">${dateHtml}</div>
                                        <div>${durationHtml}</div>
                                    </div>
                                    <div class="timeline-title">${step.office}</div>
                                    <p class="mb-1">
                                        <strong>Status:</strong>
                                        <span class="badge ${step.status === 'Outgoing' ? 'bg-primary' : 'bg-info'}">${step.status}</span>
                                        <span class="badge ${displayAction === 'Processed' ? 'bg-success' : 'bg-warning text-dark'}">${displayAction}</span>
                                        ${step.voided ? '<span class="badge bg-danger">VOIDED</span>' : ''}
                                    </p>
                                    <small class="text-muted d-block mb-1"><i class="fa-solid fa-user"></i> ${step.staff || 'System'}</small>
                                    ${actionsTakenHtml} ${remarksHtml}
                                </div>
                            </div>`;
                    });
                })
                .catch(err => {
                    console.error(err);
                    container.innerHTML = '<p class="text-danger">Error loading history.</p>';
                });
        };

        // --- QR SCANNER ---
        let html5QrCode;
        let scanWatchdog = null;

        window.openQrScannerModal = function() {
            setTimeout(() => {
                if (!html5QrCode) html5QrCode = new Html5Qrcode("qr-reader");

                const startScanner = (selectedCameraId, lensName) => {
                    const cameraConfig = selectedCameraId ? selectedCameraId : {
                        facingMode: "environment"
                    };
                    const videoConstraints = {
                        width: {
                            ideal: 1920
                        },
                        height: {
                            ideal: 1080
                        }
                    };

                    if (selectedCameraId) videoConstraints.deviceId = {
                        exact: selectedCameraId
                    };
                    else videoConstraints.facingMode = "environment";

                    const qrConfig = {
                        fps: 30,
                        aspectRatio: 1.0,
                        qrbox: (w, h) => {
                            const size = Math.floor(Math.min(w, h) * 0.70);
                            return {
                                width: size,
                                height: size
                            };
                        },
                        videoConstraints: videoConstraints
                    };

                    html5QrCode.start(
                        cameraConfig,
                        qrConfig,
                        (decodedText, decodedResult) => {
                            stopQrScanner();
                            const modalInstance = bootstrap.Modal.getInstance(document.getElementById('qrScannerModal'));
                            if (modalInstance) modalInstance.hide();

                            if (typeof onScanSuccess === "function") {
                                onScanSuccess(decodedText, decodedResult);
                            } else {
                                alert("Error: Auto-fill function not loaded.");
                            }
                        },
                        () => {}
                    ).then(() => {
                        const reader = document.getElementById('qr-reader');
                        if (reader && !document.getElementById('lens-debug')) {
                            const debugEl = document.createElement('div');
                            debugEl.id = 'lens-debug';
                            debugEl.style.cssText = 'position:absolute; bottom:10px; width:100%; text-align:center; color:rgba(255,255,255,0.7); font-size:12px; z-index:9999; font-weight:bold;';
                            debugEl.innerText = "Lens: " + (lensName || "Default Environment");
                            reader.style.position = 'relative';
                            reader.appendChild(debugEl);
                        }

                        setTimeout(() => {
                            try {
                                const track = html5QrCode.getRunningTrack();
                                if (track) {
                                    const caps = track.getCapabilities();
                                    if (caps.zoom) {
                                        const sweetSpot = Math.min(caps.zoom.min + 0.4, caps.zoom.max);
                                        track.applyConstraints({
                                            advanced: [{
                                                zoom: sweetSpot
                                            }]
                                        }).catch(() => {});
                                    }
                                    if (scanWatchdog) clearInterval(scanWatchdog);
                                    scanWatchdog = setInterval(() => {
                                        track.applyConstraints({
                                            advanced: [{
                                                focusMode: "continuous"
                                            }, {
                                                focusDistance: 0.1
                                            }]
                                        }).catch(() => {});
                                    }, 3000);
                                }
                            } catch (e) {
                                console.warn("Hardware tweak failed:", e);
                            }
                        }, 300);
                    }).catch(err => {
                        const reader = document.getElementById('qr-reader');
                        if (reader) {
                            reader.innerHTML = `<div class="text-center text-danger p-3"><p><strong>Camera Error:</strong> ${err.message || err}</p><small>Please ensure you are using HTTPS and have allowed camera permissions.</small></div>`;
                        }
                    });
                };

                Html5Qrcode.getCameras().then(devices => {
                    if (devices && devices.length > 0) {
                        const backCameras = devices.filter(d =>
                            d.label.toLowerCase().includes("back") ||
                            d.label.toLowerCase().includes("rear") ||
                            d.label.toLowerCase().includes("environment")
                        );
                        if (backCameras.length > 0) {
                            const standardBack = backCameras.filter(d =>
                                !d.label.toLowerCase().includes("wide") && !d.label.toLowerCase().includes("tele")
                            );
                            const mainLens = standardBack.find(d => d.label.includes("0")) || standardBack[0] || backCameras[0];
                            startScanner(mainLens.id, mainLens.label);
                        } else {
                            startScanner(null, "Fallback Back Camera");
                        }
                    } else {
                        startScanner(null, "No Labels Found");
                    }
                }).catch(() => startScanner(null, "Error Fallback"));
            }, 500);
        };

        window.stopQrScanner = function() {
            if (scanWatchdog) clearInterval(scanWatchdog);
            const debugEl = document.getElementById('lens-debug');
            if (debugEl) debugEl.remove();

            if (html5QrCode) {
                html5QrCode.stop().then(() => {
                    html5QrCode.clear();
                    html5QrCode = null;
                }).catch(err => console.log("Error stopping scanner:", err));
            }
        };

        // --- PRINT TRACKING SLIP (PDF-LIB) ---
        window.handlePrintClick = function() {
            const btn = document.getElementById('printHistoryBtn');
            const documentId = btn.getAttribute('data-doc-id');
            if (!documentId) return;

            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Loading...';
            btn.disabled = true;

            fetch('<?= site_url("get-document-history-for-print") ?>?id=' + documentId)
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    printTrackingSlip(data.docData, data.historyData);
                })
                .catch(err => {
                    console.error("Error fetching print data", err);
                    alert("Could not load tracking history for printing.");
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                });
        };

        window.printTrackingSlip = async function(docData, historyData) {
            try {
                const existingPdfBytes = await fetch('<?= base_url("pdf/q-qms-f-016.pdf") ?>').then(res => res.arrayBuffer());
                const pdfDoc = await PDFLib.PDFDocument.load(existingPdfBytes);
                const firstPage = pdfDoc.getPages()[0];

                const font = await pdfDoc.embedFont(PDFLib.StandardFonts.Helvetica);
                const boldFont = await pdfDoc.embedFont(PDFLib.StandardFonts.HelveticaBold);
                const textSize = 9;
                const checkSize = 12;

                const wrapText = (text, maxWidth, customFont = font, customSize = textSize) => {
                    if (!text) return [];
                    const words = text.split(' ');
                    let lines = [];
                    let currentLine = words[0];
                    for (let i = 1; i < words.length; i++) {
                        const word = words[i];
                        if (customFont.widthOfTextAtSize(currentLine + " " + word, customSize) < maxWidth) {
                            currentLine += " " + word;
                        } else {
                            lines.push(currentLine);
                            currentLine = word;
                        }
                    }
                    lines.push(currentLine);
                    return lines;
                };

                const drawCenteredText = (text, centerX, y, customFont = font, customSize = textSize) => {
                    if (!text) return;
                    const textWidth = customFont.widthOfTextAtSize(text, customSize);
                    firstPage.drawText(text, {
                        x: centerX - (textWidth / 2),
                        y: y,
                        size: customSize,
                        font: customFont
                    });
                };

                if (docData.source === 'External') firstPage.drawText('X', {
                    x: 226,
                    y: 810,
                    size: checkSize,
                    font: boldFont
                });
                if (docData.source === 'Internal') firstPage.drawText('X', {
                    x: 226,
                    y: 795,
                    size: checkSize,
                    font: boldFont
                });

                const typeId = parseInt(docData.typeId) || 0;
                if (typeId === 2) firstPage.drawText('X', {
                    x: 30,
                    y: 689,
                    size: checkSize,
                    font: boldFont
                });
                else if (typeId === 1) firstPage.drawText('X', {
                    x: 30,
                    y: 676,
                    size: checkSize,
                    font: boldFont
                });
                else firstPage.drawText('X', {
                    x: 30,
                    y: 659,
                    size: checkSize,
                    font: boldFont
                });

                firstPage.drawText(docData.dateOfDocument || '', {
                    x: 260,
                    y: 760,
                    size: textSize,
                    font
                });
                drawCenteredText(docData.qrilNo || docData.refNo || '', 490, 765, boldFont, 11);
                firstPage.drawText(docData.externalReceivedDate || '', {
                    x: 430,
                    y: 795,
                    size: textSize,
                    font
                });
                firstPage.drawText(docData.originatingOffice || '', {
                    x: 300,
                    y: 725,
                    size: textSize,
                    font
                });

                wrapText(docData.subject || '', 240).forEach((line, i) => {
                    firstPage.drawText(line, {
                        x: 300,
                        y: 673 - (i * 10),
                        size: textSize,
                        font
                    });
                });
                firstPage.drawText(docData.attachments || 'None', {
                    x: 45,
                    y: 625,
                    size: textSize,
                    font
                });

                const startY = 585;
                const rowHeight = 30;
                let totalDays = 0;
                const groupedHistory = [];
                const officeIndexMap = {};

                if (historyData && historyData.length > 0) {
                    historyData.forEach(row => {
                        const officeName = row.office || 'Unknown Office';
                        if (officeIndexMap[officeName] !== undefined) {
                            const existingRow = groupedHistory[officeIndexMap[officeName]];
                            if ((!existingRow.inDateTime || existingRow.inDateTime === "") && row.inDateTime) existingRow.inDateTime = row.inDateTime;
                            if (row.outDateTime) existingRow.outDateTime = row.outDateTime;
                            if (row.name) existingRow.name = row.name;
                            if (row.remarks) existingRow.remarks = row.remarks;
                        } else {
                            groupedHistory.push({
                                inDateTime: row.inDateTime,
                                office: officeName,
                                outDateTime: row.outDateTime,
                                name: row.name,
                                remarks: row.remarks
                            });
                            officeIndexMap[officeName] = groupedHistory.length - 1;
                        }
                    });

                    const holidays = ["01-01", "04-09", "05-01", "06-12", "08-21", "11-30", "12-08", "12-25", "12-30"];

                    groupedHistory.forEach((row, index) => {
                        const currentY = startY - (index * rowHeight);
                        let days = 0;

                        if (row.inDateTime) {
                            const inDate = new Date(row.inDateTime);
                            const outDate = row.outDateTime ? new Date(row.outDateTime) : new Date();
                            if (!isNaN(inDate) && !isNaN(outDate)) {
                                let current = new Date(inDate);
                                current.setHours(0, 0, 0, 0);
                                let target = new Date(outDate);
                                target.setHours(0, 0, 0, 0);

                                while (current < target) {
                                    current.setDate(current.getDate() + 1);
                                    const dayOfWeek = current.getDay();
                                    const isNonWorkingDay = (dayOfWeek === 0 || dayOfWeek === 5 || dayOfWeek === 6);
                                    const mm = String(current.getMonth() + 1).padStart(2, '0');
                                    const dd = String(current.getDate()).padStart(2, '0');
                                    if (!isNonWorkingDay && !holidays.includes(`${mm}-${dd}`)) days++;
                                }
                            }
                        }
                        totalDays += days;

                        const inDateStr = row.inDateTime || '';
                        const inDateLines = inDateStr.length > 11 ? [inDateStr.substring(0, 10), inDateStr.substring(11)] : [inDateStr];
                        inDateLines.forEach((line, i) => drawCenteredText(line, 60, currentY + 3 - (i * 8), font, 7));

                        const officeText = row.office || '';
                        const officeMaxWidth = 54;
                        let officeFontSize = 7;
                        let officeLines = wrapText(officeText, officeMaxWidth, boldFont, officeFontSize);

                        if (officeLines.length === 3) {
                            officeFontSize = 6;
                            officeLines = wrapText(officeText, officeMaxWidth, boldFont, officeFontSize);
                        } else if (officeLines.length >= 4) {
                            officeFontSize = 5.5;
                            officeLines = wrapText(officeText, officeMaxWidth, boldFont, officeFontSize);
                        }

                        const lineHeight = officeFontSize + 1.2;
                        const totalBlockHeight = (officeLines.length - 1) * lineHeight;
                        const officeStartY = (currentY - 3) + (totalBlockHeight / 2);

                        officeLines.forEach((line, i) => {
                            drawCenteredText(line, 127, officeStartY - (i * lineHeight), boldFont, officeFontSize);
                        });

                        const outDateStr = row.outDateTime || '';
                        const outDateLines = outDateStr.length > 11 ? [outDateStr.substring(0, 10), outDateStr.substring(11)] : [outDateStr];
                        outDateLines.forEach((line, i) => drawCenteredText(line, 190, currentY + 3 - (i * 8), font, 7));

                        drawCenteredText(row.name || '', 280, currentY, font, 8);
                        drawCenteredText(`${days} Days`, 375, currentY, font, 8);
                        wrapText(row.remarks || '', 110, font, 7).forEach((line, i) => drawCenteredText(line, 480, currentY + 3 - (i * 8), font, 7));
                    });
                }

                drawCenteredText(`${totalDays} Days`, 378, 63, boldFont, 10);

                const pdfBytes = await pdfDoc.save();
                const blobUrl = URL.createObjectURL(new Blob([pdfBytes], {
                    type: 'application/pdf'
                }));
                window.open(blobUrl, '_blank');
            } catch (error) {
                console.error("Error generating PDF:", error);
                alert("Failed to generate the PDF overlay. Please check console for details.");
            }
        };
    });

    window.showGlobalSpinner = function(event) {
        if (event && event.target && event.target.checkValidity && !event.target.checkValidity()) return;
        document.querySelectorAll('.modal.show').forEach(modalEl => {
            const modalInstance = bootstrap.Modal.getInstance(modalEl);
            if (modalInstance) modalInstance.hide();
        });
        const spinner = document.getElementById('global-spinner');
        if (spinner) {
            spinner.classList.remove('d-none');
            spinner.classList.add('d-flex');
        }
    };

    window.addEventListener("pageshow", function(event) {
        if (event.persisted || (typeof window.performance !== "undefined" && window.performance.navigation.type === 2)) {
            window.location.replace('<?= site_url("login?logout") ?>');
        }
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'Enter') {
            if (event.target.tagName.toLowerCase() === 'textarea') return;
            if (event.target.closest('#addDocumentModal') || event.target.closest('#updateDocumentModal')) {
                event.preventDefault();
            }
        }
    });
</script>

<?= view('success_modal') ?>
</body>

</html>