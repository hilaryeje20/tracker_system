<?php

/**
 * @var array $offices
 * @var array $actions
 * @var array $statuses
 * @var array $types
 * @var array $sources
 */

$activeOfficeId = session()->get('activeOfficeId') ?? session()->get('office_id') ?? '0';
$fullName = trim((session()->get('first_name') ?? '') . ' ' . (session()->get('last_name') ?? ''));
$fullName = !empty($fullName) ? $fullName : (session()->get('username') ?? '');
?>

<style>
    .select-readonly {
        pointer-events: none;
        background-color: #e9ecef !important;
        color: #6c757d;
    }

    [data-bs-theme="dark"] .select-readonly,
    [data-bs-theme="dark"] .form-control:disabled,
    [data-bs-theme="dark"] .form-control[readonly],
    [data-bs-theme="dark"] .form-select:disabled,
    [data-bs-theme="dark"] .form-select[readonly] {
        background-color: #2b3035 !important;
        border-color: #495057 !important;
        color: #adb5bd !important;
        opacity: 1;
    }

    [data-bs-theme="dark"] .input-group-text {
        background-color: #2b3035 !important;
        border-color: #495057 !important;
        color: #dee2e6 !important;
    }

    [data-bs-theme="dark"] .select2-container--default.select2-container--disabled .select2-selection--single {
        background-color: #2b3035 !important;
        border-color: #495057 !important;
    }
</style>

<div class="modal fade" id="updateDocumentModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="updateDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom">
                <h5 class="modal-title text-primary fw-bold" id="updateDocumentModalLabel">
                    <i class="fa-solid fa-pen-to-square me-2"></i>Update Document
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <form action="<?= site_url('document/update') ?>" method="post" onsubmit="showGlobalSpinner(event)" enctype="multipart/form-data" id="updateForm">
                    <?= csrf_field() ?>
                    <input type="hidden" id="docIdHidden" name="id" />
                    <input type="hidden" id="updateCurrentOfficeId" name="currentOfficeId" value="<?= esc($activeOfficeId) ?>" />
                    <input type="hidden" id="removeAttachmentInput" name="removeAttachment" value="false" />

                    <!-- ARTA Compliance Warning Banner -->
                    <div id="updateArtaWarning" class="alert d-none align-items-center mb-4 shadow-sm">
                        <i class="fa-solid fa-triangle-exclamation fa-2x me-3"></i>
                        <div>
                            <strong id="updateArtaWarningTitle">ARTA Compliance Warning</strong><br>
                            <span id="updateArtaWarningText"></span>
                        </div>
                    </div>

                    <div class="row">
                        <!-- LEFT COLUMN: Document Details -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label class="form-label text-muted small fw-bold">Reference No.</label>
                                <div class="input-group">
                                    <span class="input-group-text border-end-0 text-muted"><i class="fa-solid fa-hashtag"></i></span>
                                    <input type="text" class="form-control border-start-0 fw-bold text-primary" id="updateRefNo" name="reference_no" readonly>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Document Source</label>
                                <select class="form-select select-readonly" id="updateSource" name="source_id" tabindex="-1">
                                    <option value="">-- Select Source --</option>
                                    <?php foreach ($sources as $source): ?>
                                        <option value="<?= esc($source['id']) ?>"><?= esc($source['source']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Originated Office</label>
                                <div id="updateOriginOfficeSelectGroup">
                                    <select class="form-select select-readonly" id="updateOriginOffice" name="office_id" tabindex="-1">
                                        <option value="">-- Select Office --</option>
                                        <?php foreach ($offices as $office): ?>
                                            <option value="<?= esc($office['id']) ?>"><?= esc($office['office']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div id="updateOriginOfficeInputGroup" style="display: none;">
                                    <input type="text" class="form-control" id="updateExternalOffice" name="external_office" readonly>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">QRIL No.</label>
                                <input type="text" class="form-control" id="updateDocId" name="qril_no" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control fw-bold" id="updateDocuName" name="subject" readonly>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Document Type</label>
                                <select class="form-select select-readonly" id="updateDocType" name="type_id" tabindex="-1">
                                    <option value="">-- Select Type --</option>
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?= esc($type['id']) ?>"><?= esc($type['type']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3" id="updateArtaGroup">
                                <label class="form-label" for="updateProcessingDays">Processing Time (ARTA)</label>
                                <select class="form-select" id="updateProcessingDays" name="processingDays">
                                    <option value="" selected disabled>Select Transaction Type</option>
                                    <option value="3">Simple Transaction (3 Days)</option>
                                    <option value="7">Complex Transaction (7 Days)</option>
                                    <option value="20">Highly-Technical Transaction (20 Days)</option>
                                </select>
                            </div>
                        </div>

                        <!-- RIGHT COLUMN: Routing Actions -->
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label id="updateReceivedLabel" class="form-label">Received / Handled By</label>
                                <input type="text" class="form-control fw-bold" value="<?= esc($fullName) ?>" readonly>
                                <input type="hidden" name="received_by" value="<?= esc(session()->get('user_id')) ?>">
                            </div>

                            <div class="mb-3">
                                <label for="updateConcernedStaff" class="form-label">Concerned Staff <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="updateConcernedStaff" name="concernedStaff" required>
                            </div>

                            <div class="mb-3">
                                <label for="updateAction" class="form-label">Action <span class="text-danger">*</span></label>
                                <select class="form-select" id="updateAction" name="action" required>
                                    <option value="">-- Select Action --</option>
                                    <?php foreach ($actions as $action): ?>
                                        <option value="<?= esc($action['id']) ?>"><?= esc($action['action']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="updateDocuStatus" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="updateDocuStatus" name="status" required>
                                    <option value="">-- Select Status --</option>
                                    <?php foreach ($statuses as $status): ?>
                                        <option value="<?= esc($status['id']) ?>"><?= esc($status['status']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3" id="updateDateReceivedGroup">
                                <label for="updateReceivedAt" class="form-label">Date Received</label>
                                <input type="datetime-local" class="form-control" id="updateReceivedAt" name="receivedAt" />
                            </div>

                            <div class="mb-3" id="updateForwardToGroup" style="display: none;">
                                <label for="updateForwardTo" class="form-label">Forward To (Next Destination)</label>
                                <select class="form-select" id="updateForwardTo" name="forwardToOfficeId">
                                    <option value="">Select Destination...</option>
                                    <?php foreach ($offices as $office): ?>
                                        <option value="<?= esc($office['id']) ?>"><?= esc($office['office']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3" id="updateOutgoingDateGroup" style="display: none;">
                                <label for="updateOutgoingDate" class="form-label">Outgoing Date & Time</label>
                                <input type="datetime-local" class="form-control" id="updateOutgoingDate" name="dateInput" disabled />
                            </div>

                            <div class="mb-3" id="updateDueDateGroup">
                                <label class="form-label">Due Date</label>
                                <div class="input-group">
                                    <span class="input-group-text text-muted"><i class="fa-solid fa-calendar-check"></i></span>
                                    <input type="text" class="form-control fw-bold text-primary" id="updateDueDate" readonly placeholder="N/A">
                                </div>
                            </div>
                        </div>

                        <hr class="my-3 text-muted">

                        <!-- BOTTOM SECTION: Actions Taken, Remarks, Attachment, QR -->
                        <div class="mb-3" id="actionsTakenGroup" style="display: none;">
                            <label for="actionsTakenInput" class="form-label">Actions Taken <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="actionsTaken" id="actionsTakenInput" rows="2" placeholder="What actions did you perform on this document?"></textarea>
                        </div>

                        <div class="mb-3" id="statusRemarksGroup" style="display: none;">
                            <label for="statusRemarks" class="form-label">Remarks</label>
                            <textarea class="form-control" id="statusRemarks" name="statusRemarks" rows="2" placeholder="Enter remarks or instructions..."></textarea>
                        </div>

                        <div class="mb-3" id="updateAttachmentContainer">
                            <label class="form-label fw-bold">Attachment</label>
                            <div id="attachmentPreview" class="p-2 rounded border mb-2"></div>

                            <div id="updateAttachmentUploadGroup" style="display: none;">
                                <div class="input-group mb-2">
                                    <span class="input-group-text"><i class="fa-solid fa-file"></i></span>
                                    <input type="file" name="attachmentInput" id="updateAttachmentInput" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.png,.jpeg,.xlsx">
                                </div>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fa-solid fa-link"></i></span>
                                    <input type="text" name="oneDriveUrl" id="updateOneDriveUrl" class="form-control form-control-sm" placeholder="Or paste OneDrive / SharePoint link...">
                                </div>
                            </div>
                        </div>

                        <div id="qrCodeContainer" style="text-align: center; margin-top: 10px;">
                            <label class="form-label fw-bold">Document QR Code:</label><br />
                            <img id="qrCodeImage" src="" alt="QR Code" style="width: 150px; height: 150px; border: 1px solid #ddd; padding: 5px; border-radius: 5px;" />
                            <p id="noQrMessage" class="text-muted small mt-1" style="display: none;">No QR code generated for this document.</p>
                            <br>
                            <button type="button" id="printQrBtn" class="btn btn-sm btn-outline-secondary mt-2" onclick="printQrCode()">
                                <i class="fa-solid fa-print me-1"></i> Print QR Code
                            </button>
                        </div>
                    </div>

                    <div class="modal-footer mt-3">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="updateSaveBtn">
                            <i class="fa-solid fa-save me-1"></i> Update Document
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Update Success Modal -->
<div class="modal fade" id="updateSuccessModal" tabindex="-1" aria-labelledby="updateSuccessLabel" aria-hidden="true" style="z-index: 10055;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-success">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="updateSuccessLabel"><i class="fa-solid fa-check-circle me-2"></i>Success</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center p-4">
                <i class="fa-solid fa-check-circle fa-4x text-success mb-3"></i>
                <h4 class="fw-bold">Update Successful!</h4>
                <p class="text-muted">The document details have been updated successfully.</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-success px-4" data-bs-dismiss="modal">Continue</button>
            </div>
        </div>
    </div>
</div>

<script>
    function printQrCode() {
        const qrImage = document.getElementById("qrCodeImage");
        if (qrImage && qrImage.src) {
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <style>
                            @page { margin: 0; }
                            body { margin: 0; padding: 0; position: relative; height: 100vh; width: 100vw; }
                            img { position: absolute; top: 160px; right: 50px; width: 100px; height: 100px; }
                        </style>
                    </head>
                    <body>
                        <img src="${qrImage.src}" alt="QR Code" />
                        <script>
                            window.onload = function() { window.print(); window.onafterprint = function() { window.close(); }; };
                        <\/script>
                    </body>
                </html>
            `);
            printWindow.document.close();
        }
    }

    document.addEventListener("DOMContentLoaded", function() {
        const updateDocIdInput = document.getElementById('updateDocId');
        const actionSelect = document.getElementById('updateAction');
        const statusSelect = document.getElementById('updateDocuStatus');
        const outgoingGroup = document.getElementById('updateOutgoingDateGroup');
        const outgoingInput = document.getElementById('updateOutgoingDate');
        const receivedGroup = document.getElementById('updateDateReceivedGroup');
        const forwardToGroup = document.getElementById('updateForwardToGroup');
        const actionsTakenGrp = document.getElementById('actionsTakenGroup');
        const actionsTakenInp = document.getElementById('actionsTakenInput');
        const remarksGroup = document.getElementById('statusRemarksGroup');
        const receivedLabel = document.getElementById('updateReceivedLabel');

        // QRIL Auto-Formatter (when editable)
        if (updateDocIdInput) {
            updateDocIdInput.addEventListener('input', function() {
                if (!this.hasAttribute('readonly') && !this.readOnly) {
                    let rawVal = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                    let formattedVal = '';
                    if (rawVal.length > 0) formattedVal += rawVal.substring(0, 1);
                    if (rawVal.length > 1) formattedVal += '-' + rawVal.substring(1, 4);
                    if (rawVal.length > 4) formattedVal += '-' + rawVal.substring(4, 6);
                    if (rawVal.length > 6) formattedVal += '-' + rawVal.substring(6, 10);
                    this.value = formattedVal;
                }
            });
        }

        function toggleUpdateFields() {
            const isOutgoing = statusSelect && statusSelect.value == '2';
            const isClosed = statusSelect && statusSelect.value == '3';
            const isResolved = actionSelect && actionSelect.value == '2';

            if (isOutgoing) {
                outgoingGroup.style.display = 'block';
                outgoingInput.disabled = false;
                forwardToGroup.style.display = 'block';
                receivedGroup.style.display = 'none';
                receivedLabel.textContent = 'Dispatched By';
            } else {
                outgoingGroup.style.display = 'none';
                outgoingInput.disabled = true;
                forwardToGroup.style.display = 'none';
                receivedGroup.style.display = 'block';
                receivedLabel.textContent = 'Received / Handled By';
            }

            if (isResolved || isOutgoing || isClosed) {
                actionsTakenGrp.style.display = 'block';
                actionsTakenInp.required = true;
                remarksGroup.style.display = 'block';
            } else {
                actionsTakenGrp.style.display = 'none';
                actionsTakenInp.required = false;
                remarksGroup.style.display = 'none';
            }
        }

        if (actionSelect) actionSelect.addEventListener('change', toggleUpdateFields);
        if (statusSelect) statusSelect.addEventListener('change', toggleUpdateFields);

        // Live ARTA Due Date Preview on Change
        const updateProcessingDaysSelect = document.getElementById('updateProcessingDays');
        const updateReceivedAtInput = document.getElementById('updateReceivedAt');
        const updateDueDateInput = document.getElementById('updateDueDate');

        function recalculateUpdateDueDate() {
            const daysToAdd = parseInt(updateProcessingDaysSelect.value);
            if (isNaN(daysToAdd)) return;

            const baseDateStr = (outgoingInput && !outgoingInput.disabled && outgoingInput.value) ?
                outgoingInput.value :
                (updateReceivedAtInput && updateReceivedAtInput.value ? updateReceivedAtInput.value : '');

            let dueDate = baseDateStr ? new Date(baseDateStr) : new Date();
            if (isNaN(dueDate.getTime())) dueDate = new Date();

            const holidays = ["01-01", "04-09", "05-01", "06-12", "08-21", "11-30", "12-08", "12-25", "12-30"];
            let addedDays = 0;

            while (addedDays < daysToAdd) {
                dueDate.setDate(dueDate.getDate() + 1);
                const dayOfWeek = dueDate.getDay(); // 0 = Sun, 6 = Sat
                const mm = String(dueDate.getMonth() + 1).padStart(2, '0');
                const dd = String(dueDate.getDate()).padStart(2, '0');

                if (dayOfWeek !== 0 && dayOfWeek !== 6 && !holidays.includes(`${mm}-${dd}`)) {
                    addedDays++;
                }
            }

            updateDueDateInput.value = dueDate.toLocaleDateString('en-US', {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            });
        }

        if (updateProcessingDaysSelect) updateProcessingDaysSelect.addEventListener('change', recalculateUpdateDueDate);
        if (outgoingInput) outgoingInput.addEventListener('change', recalculateUpdateDueDate);
        if (updateReceivedAtInput) updateReceivedAtInput.addEventListener('change', recalculateUpdateDueDate);

        function attachUpdateButtonListeners() {
            document.querySelectorAll('.eBtn, .edit-btn').forEach(btn => {
                btn.onclick = function(e) {
                    e.preventDefault();

                    const d = this.dataset;
                    document.getElementById('docIdHidden').value = d.id || '';
                    document.getElementById('updateRefNo').value = d.referenceNo || 'N/A';
                    document.getElementById('updateSource').value = d.source || '';
                    document.getElementById('updateDocType').value = d.type || '';
                    document.getElementById('updateDocId').value = d.docId || d.qrilNo || '';
                    document.getElementById('updateDocuName').value = d.docuName || d.subject || '';
                    document.getElementById('updateConcernedStaff').value = d.concernedStaff || d.staff || '';
                    document.getElementById('updateAction').value = d.action || '';
                    document.getElementById('updateDocuStatus').value = d.docuStatus || d.status || '';
                    document.getElementById('updateForwardTo').value = d.toOffice || '';
                    document.getElementById('updateProcessingDays').value = d.processingDays || '';
                    document.getElementById('actionsTakenInput').value = d.actionsTaken || '';
                    document.getElementById('statusRemarks').value = d.remarks || '';
                    document.getElementById('removeAttachmentInput').value = 'false';

                    // Source / Originated Office toggle
                    const sourceId = parseInt(d.source || '0');
                    let docOfficeId = 0;
                    if (sourceId === 2) {
                        document.getElementById('updateOriginOfficeSelectGroup').style.display = 'none';
                        document.getElementById('updateOriginOfficeInputGroup').style.display = 'block';
                        document.getElementById('updateExternalOffice').value = d.externalOffice || '';
                    } else {
                        document.getElementById('updateOriginOfficeSelectGroup').style.display = 'block';
                        document.getElementById('updateOriginOfficeInputGroup').style.display = 'none';
                        document.getElementById('updateOriginOffice').value = d.office || '';
                        docOfficeId = parseInt(d.office || '0');
                    }

                    // Dates
                    const receivedDt = d.receivedAt && d.receivedAt !== '0000-00-00 00:00:00' ? d.receivedAt.replace(' ', 'T').slice(0, 16) : '';
                    const outgoingDt = (d.outgoingDate || d.outgoingDt) && (d.outgoingDate || d.outgoingDt) !== '0000-00-00 00:00:00' ?
                        (d.outgoingDate || d.outgoingDt).replace(' ', 'T').slice(0, 16) : '';
                    document.getElementById('updateReceivedAt').value = receivedDt;
                    document.getElementById('updateOutgoingDate').value = outgoingDt;

                    // Due Date & ARTA Warning Banner
                    const dueDateVal = d.dueDate || '';
                    const dueDateEl = document.getElementById('updateDueDate');
                    const artaBanner = document.getElementById('updateArtaWarning');
                    const artaTitle = document.getElementById('updateArtaWarningTitle');
                    const artaText = document.getElementById('updateArtaWarningText');

                    artaBanner.className = 'alert d-none align-items-center mb-4 shadow-sm';
                    if (dueDateVal && dueDateVal !== '0000-00-00') {
                        const dueDateObj = new Date(dueDateVal);
                        dueDateEl.value = dueDateObj.toLocaleDateString('en-US', {
                            year: 'numeric',
                            month: 'short',
                            day: 'numeric'
                        });

                        const todayStr = new Date().toISOString().slice(0, 10);
                        const dueStr = dueDateVal.slice(0, 10);
                        const isClosed = (d.docuStatus || d.status) == '3';
                        const isResolved = d.action == '2';

                        if (!isClosed && !isResolved) {
                            if (dueStr < todayStr) {
                                artaBanner.className = 'alert alert-danger d-flex align-items-center mb-4 shadow-sm';
                                artaTitle.textContent = 'OVERDUE — ARTA Deadline Passed';
                                artaText.textContent = `This document was due on ${dueDateEl.value}. Please process immediately.`;
                            } else if (dueStr === todayStr) {
                                artaBanner.className = 'alert alert-warning d-flex align-items-center mb-4 shadow-sm';
                                artaTitle.textContent = 'DUE TODAY — ARTA Deadline';
                                artaText.textContent = 'This document must be processed before the end of the day.';
                            }
                        }
                    } else {
                        dueDateEl.value = 'N/A';
                    }

                    // Attachment Preview & Upload Permission
                    const loggedOfficeId = parseInt(document.getElementById('updateCurrentOfficeId').value || '0');
                    const isOriginator = (loggedOfficeId === docOfficeId && loggedOfficeId !== 0);
                    const uploadGroup = document.getElementById('updateAttachmentUploadGroup');
                    const previewBox = document.getElementById('attachmentPreview');
                    const attachment = d.attachment || '';

                    if (attachment && attachment !== 'null') {
                        const isLink = attachment.startsWith('http');
                        const href = isLink ? attachment : '<?= base_url("uploads") ?>/' + attachment;
                        const icon = isLink ? 'fa-cloud' : 'fa-file-pdf';
                        const label = isLink ? 'View External Link' : attachment;
                        previewBox.innerHTML = `<a href="${href}" target="_blank" class="text-primary fw-bold text-decoration-none"><i class="fa-solid ${icon} me-2"></i>${label}</a>`;
                    } else {
                        previewBox.innerHTML = `<span class="text-muted fst-italic">No attachment provided.</span>`;
                    }

                    // QR Code
                    const qrContainer = document.getElementById('qrCodeContainer');
                    const qrImg = document.getElementById('qrCodeImage');
                    const noQrMsg = document.getElementById('noQrMessage');
                    const printQrBtn = document.getElementById('printQrBtn');
                    const qrPath = (d.qrCodePath || '').trim();

                    qrContainer.style.display = 'block';
                    if (qrPath && qrPath !== 'null') {
                        if (qrPath.startsWith('http') || qrPath.startsWith('/')) {
                            qrImg.src = qrPath;
                        } else if (qrPath.startsWith('uploads/')) {
                            qrImg.src = '<?= base_url() ?>' + qrPath;
                        } else {
                            qrImg.src = '<?= base_url("uploads") ?>/' + qrPath;
                        }
                        qrImg.style.display = 'inline-block';
                        noQrMsg.style.display = 'none';
                        printQrBtn.disabled = false;
                    } else {
                        qrImg.src = '';
                        qrImg.style.display = 'none';
                        noQrMsg.style.display = 'block';
                        printQrBtn.disabled = true;
                    }

                    // Boss / Closed Read-Only Mode
                    const isReadOnly = (d.isBoss === 'true' || (d.docuStatus || d.status) == '3');
                    document.getElementById('updateDocumentModalLabel').innerHTML = isReadOnly ?
                        '<i class="fa-solid fa-eye me-2"></i>View Document' :
                        '<i class="fa-solid fa-pen-to-square me-2"></i>Update Document';

                    const editableIds = ['updateConcernedStaff', 'updateAction', 'updateDocuStatus', 'updateReceivedAt', 'updateOutgoingDate', 'updateForwardTo', 'updateProcessingDays', 'actionsTakenInput', 'statusRemarks'];
                    editableIds.forEach(id => {
                        const el = document.getElementById(id);
                        if (el) el.disabled = isReadOnly;
                    });

                    document.getElementById('updateSaveBtn').style.display = isReadOnly ? 'none' : 'inline-block';
                    uploadGroup.style.display = (!isReadOnly && isOriginator) ? 'block' : 'none';

                    toggleUpdateFields();

                    const modalEl = document.getElementById('updateDocumentModal');
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                };
            });
        }

        attachUpdateButtonListeners();
        window.attachUpdateButtonListeners = attachUpdateButtonListeners;
        window.attachEditListeners = attachUpdateButtonListeners;

        document.getElementById('updateDocumentModal').addEventListener('hidden.bs.modal', function() {
            document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
            document.body.classList.remove('modal-open');
            document.body.style.overflow = '';
            document.body.style.paddingRight = '';
        });
    });
</script>