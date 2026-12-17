<?php

/**
 * @var array $sources
 * @var array $offices
 * @var array $types
 */
?>
<script src="<?= base_url('vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
<link href="<?= base_url('vendor/select2/select2.min.css') ?>" rel="stylesheet" />
<script src="<?= base_url('vendor/select2/select2.min.js') ?>"></script>

<style>
    /* Select2 UI Tweaks */
    .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #dee2e6 !important;
        border-radius: 0.375rem !important;
        display: flex !important;
        align-items: center !important;
        padding-left: 8px !important;
        background-color: #fff !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        top: 1px !important;
        right: 8px !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        color: #212529 !important;
        line-height: normal !important;
        padding-left: 0 !important;
    }

    .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #6c757d !important;
    }

    .select2-container--open {
        z-index: 9999 !important;
    }

    .select2-dropdown {
        z-index: 9999 !important;
        background-color: #ffffff;
    }
</style>

<div class="modal fade" id="addDocumentModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="addDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addDocumentModalLabel">Add New Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <form action="<?= site_url('document/add') ?>" method="post" onsubmit="showGlobalSpinner(event)" id="addDocumentForm" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" id="hiddenCurrentUserOfficeId" value="<?= esc(session()->get('activeOfficeId') ?? session()->get('office_id') ?? '0') ?>" />
                    <div class="mb-3">
                        <label class="form-label text-muted small fw-bold">Reference No.</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="fa-solid fa-hashtag"></i></span>
                            <input type="text" class="form-control bg-light border-start-0 fw-bold text-primary" id="generatedRefNo" name="reference_no" readonly>
                        </div>
                    </div>

                    <div class="row">
                        <div class="mb-3 col-md-6">
                            <label for="source" class="form-label">Document Source</label>
                            <select class="form-select" id="source" name="source_id">
                                <option value="0" selected disabled>Select Source</option>
                                <?php foreach ($sources as $source): ?>
                                    <option value="<?= $source['id'] ?>"><?= esc($source['source']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3 col-md-6" id="officeSelectGroup">
                            <label for="office" class="form-label">Originated Office</label>
                            <select class="form-select" id="office" name="office_id" style="width: 100%">
                                <option value="0" selected disabled>Select Office</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?= $office['id'] ?>"><?= esc($office['office']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3 col-md-6" id="officeInputGroup" style="display: none;">
                            <label for="externalOffice" class="form-label">Office (External)</label>
                            <input type="text" class="form-control" id="externalOffice" name="external_office" placeholder="Enter Office Name">
                        </div>

                        <div class="mb-3 col-md-6">
                            <label for="docId" class="form-label">QRIL No.</label>
                            <input type="text" class="form-control" id="docId" name="doc_id" placeholder="Ex. A-MIS-26-0000">
                            <small id="duplicateWarning" class="text-danger d-none">This QRIL number already exists.</small>
                        </div>

                        <div class="mb-3 col-md-6">
                            <label for="docType" class="form-label">Document Type</label>
                            <select class="form-select" id="docType" name="type_id" style="width: 100%">
                                <option value="0" selected disabled>Select Type</option>
                                <?php foreach ($types as $type): ?>
                                    <option value="<?= $type['id'] ?>"><?= esc($type['type']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3 col-md-12 position-relative">
                            <label for="docName" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="docName" name="docu_name" required>

                            <!-- 🟢 RESTORED: Subject Suggestions Autocomplete -->
                            <div id="subjectSuggestions" class="list-group position-absolute w-100 shadow" style="display:none; max-height: 250px; overflow-y: auto; z-index: 10000; top: 100%;">
                            </div>
                        </div>

                        <div class="mb-3 col-md-6" id="concernedStaffGroup" style="display: none;">
                            <label for="concernedStaff" class="form-label">Concerned Staff</label>
                            <input type="text" class="form-control" id="concernedStaff" name="concernedStaff" placeholder="Enter staff name">
                        </div>

                        <div class="mb-3 col-md-6" id="toOfficeGroup" style="display: none;">
                            <label for="toOffice" class="form-label">Forward To</label>
                            <select class="form-select" id="toOffice" name="forwardToOfficeId" style="width: 100%">
                                <option value="" selected disabled>Select Office to Forward</option>
                                <?php foreach ($offices as $office): ?>
                                    <option value="<?= $office['id'] ?>"><?= esc($office['office']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 🟢 RESTORED: ARTA Processing Days -->
                        <div class="mb-3 col-md-12" id="artaGroup" style="display: none;">
                            <label for="processingDays" class="form-label">Processing Time (ARTA)<span class="text-danger">*</span></label>
                            <select class="form-select arta-select" id="processingDays" name="processingDays" style="width: 100%">
                                <option value="" selected disabled>Select Transaction Type</option>
                                <option value="3">Simple Transaction (3 Days)</option>
                                <option value="7">Complex Transaction (7 Days)</option>
                                <option value="20">Highly-Technical Transaction (20 Days)</option>
                            </select>

                            <div class="mt-2 text-primary" id="dueDatePreviewContainer" style="display: none;">
                                <small class="fw-bold"><i class="fa-solid fa-calendar-check"></i> Estimated Due Date: <span id="dueDatePreviewText" class="text-dark"></span></small>
                            </div>
                        </div>

                        <div class="mb-3 col-md-6">
                            <!-- 🟢 RESTORED: Dynamic Label (Received By / Dispatched By) -->
                            <label id="addReceivedLabel" class="form-label">Received By</label>
                            <input type="text" class="form-control" value="<?= esc(session()->get('first_name') . ' ' . (session()->get('last_name') ?? '')) ?>" readonly />
                            <input type="hidden" name="received_by" value="<?= session()->get('user_id') ?>" />
                        </div>

                        <div class="mb-3 col-md-6" id="dateReceivedGroup">
                            <label for="receivedAt" class="form-label">Date Received</label>
                            <input type="datetime-local" class="form-control" id="receivedAt" name="receivedAt" />
                        </div>

                        <div class="mb-3 col-md-6" id="outgoingDateGroup" style="display: none;">
                            <label for="outgoingDate" class="form-label">Outgoing Date & Time</label>
                            <input type="datetime-local" class="form-control" id="outgoingDate" name="dateInput" />
                        </div>

                        <div class="mb-3 col-md-12" id="addRemarksGroup" style="display: none;">
                            <label for="addStatusRemarks" class="form-label">Remarks <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="addStatusRemarks" name="statusRemarks" rows="2" placeholder="Enter remarks or instructions..."></textarea>
                        </div>

                        <div class="form-group mt-3 col-md-12" id="addAttachmentContainer" style="display: none;">
                            <label class="form-label">Attachment</label>
                            <div class="input-group mb-2">
                                <span class="input-group-text"><i class="fa-solid fa-file"></i></span>
                                <input type="file" id="addAttachmentInput" name="attachmentInput" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png,.jpeg,.xlsx">
                            </div>
                            <div class="text-center text-muted mb-1"><small>- OR -</small></div>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fa-solid fa-link"></i></span>
                                <input type="text" id="oneDriveUrlInput" name="oneDriveUrl" class="form-control" placeholder="Paste OneDrive / Sharepoint Link here...">
                            </div>
                        </div>

                    </div>
                    <div class="modal-footer mt-4">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary" id="saveButton">Save Document</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function printSuccessQr() {
        const qrImage = document.getElementById("successQrImage");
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

    // --- AUTO-FILL FROM QR SCANNER ---
    function onScanSuccess(decodedText, decodedResult) {
        try {
            if (decodedText.includes("<!DOCTYPE") || decodedText.includes("<html") || decodedText.includes("<body")) {
                alert("Scan blocked: The QR code contains an invalid HTML error page instead of a Tracking Number.");
                return;
            }

            let scannedQril = "";
            let scannedRef = "";

            if (decodedText.trim().startsWith("{")) {
                const data = JSON.parse(decodedText);
                scannedQril = data.qril || data.docId || data.qrilNo || "";
                scannedRef = data.ref || data.referenceNo || "";
            } else {
                if (decodedText.includes("QRIL:")) scannedQril = decodedText.split("QRIL:")[1].trim();
                else if (decodedText.includes("Ref:") && decodedText.includes("|")) scannedRef = decodedText.split("|")[0].replace("Ref:", "").trim();
                else if (decodedText.includes("Ref:")) scannedRef = decodedText.split("Ref:")[1].trim();
                else if (decodedText.includes("DocID:")) scannedQril = decodedText.split("DocID:")[1].trim();
                else scannedQril = decodedText.trim();
            }

            const addModalEl = document.getElementById('addDocumentModal');
            if (addModalEl) {
                const addModal = new bootstrap.Modal(addModalEl);
                addModal.show();
            }

            const qrilInput = document.getElementById('docId');
            if (qrilInput && scannedQril) {
                qrilInput.value = scannedQril;
                qrilInput.dispatchEvent(new Event('input'));
                qrilInput.dispatchEvent(new Event('change'));
            }

        } catch (error) {
            console.error("Scan processing error. Text was: " + decodedText, error);
            alert("Could not process this QR code data:\n" + decodedText);
        }
    }

    window.resetAddAttachment = function() {
        const container = document.getElementById('addAttachmentContainer');
        if (container) {
            container.innerHTML = `
                <label class="form-label">Attachment</label>
                <div class="input-group mb-2">
                    <span class="input-group-text"><i class="fa-solid fa-file"></i></span>
                    <input type="file" id="addAttachmentInput" name="attachmentInput" class="form-control" accept=".pdf,.doc,.docx,.jpg,.png,.jpeg,.xlsx">
                </div>
                <div class="text-center text-muted mb-1"><small>- OR -</small></div>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-link"></i></span>
                    <input type="text" id="oneDriveUrlInput" name="oneDriveUrl" class="form-control" placeholder="Paste OneDrive / Sharepoint Link here...">
                </div>
            `;
        }
    };

    function setAutoDate() {
        const now = new Date();
        now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
        const formatted = now.toISOString().slice(0, 16);
        if (!$('#receivedAt').val()) $('#receivedAt').val(formatted);
        if (!$('#outgoingDate').val()) $('#outgoingDate').val(formatted);
    }

    $(document).ready(function() {

        try {
            const modalParent = $('#addDocumentModal .modal-content');

            $('#office').select2({
                dropdownParent: modalParent,
                width: '100%',
                minimumResultsForSearch: 0
            });
            $('#toOffice').select2({
                dropdownParent: modalParent,
                width: '100%',
                minimumResultsForSearch: 0
            });
            $('#docType').select2({
                dropdownParent: modalParent,
                width: '100%',
                minimumResultsForSearch: 0
            });

            $('#addDocumentModal').on('scroll', function() {
                $('.select2-hidden-accessible').select2('close');
            });
            $(window).on('resize', function() {
                $('.select2-hidden-accessible').select2('close');
            });
        } catch (e) {
            console.warn("Select2 not loaded", e);
        }

        function fetchSequentialReferenceNumber() {
            $('#generatedRefNo').val('Generating...');
            $.ajax({
                url: '<?= site_url("document/get-next-ref-no") ?>',
                method: 'GET',
                success: function(newRefNo) {
                    $('#generatedRefNo').val(newRefNo);
                },
                error: function() {
                    $('#generatedRefNo').val('Error - Please close and reopen');
                }
            });
        }

        const docIdInput = $('#docId');
        const officeSelect = $('#office');
        const sourceSelect = $('#source');
        const prefix = 'A-MIS-26-';
        const loggedUserOfficeId = parseInt($('#hiddenCurrentUserOfficeId').val() || "0");

        let typingTimer;
        const doneTypingInterval = 500;

        // 🟢 RESTORED: Smart QRIL Auto-Formatter
        docIdInput.on('input', function() {
            clearTimeout(typingTimer);
            let rawVal = $(this).val().toUpperCase().replace(/[^A-Z0-9]/g, '');
            let formattedVal = '';

            if (rawVal.length > 0) formattedVal += rawVal.substring(0, 1);
            if (rawVal.length > 1) formattedVal += '-' + rawVal.substring(1, 4);
            if (rawVal.length > 4) formattedVal += '-' + rawVal.substring(4, 6);
            if (rawVal.length > 6) formattedVal += '-' + rawVal.substring(6, 10);

            $(this).val(formattedVal);
            typingTimer = setTimeout(performQrilCheck, doneTypingInterval);
        });

        docIdInput.on('change', function() {
            clearTimeout(typingTimer);
            performQrilCheck();
        });

        // 🟢 RESTORED: Field Security Locks
        function lockOriginalFields() {
            $('#docName, #externalOffice').prop('readonly', true);
            $('#source, #office, #docType').prop('disabled', true);
            setTimeout(() => {
                $('#addAttachmentContainer .btn-outline-danger').hide();
            }, 60);
            $('#addDocumentForm').on('submit.unlock', function() {
                $('#source, #office, #docType').prop('disabled', false);
            });
        }

        function unlockOriginalFields() {
            $('#docName, #externalOffice').prop('readonly', false);
            $('#source, #office, #docType').prop('disabled', false);
            $('#addAttachmentContainer .btn-outline-danger').show();
            $('#addDocumentForm').off('submit.unlock');
        }

        function performQrilCheck() {
            const qril = docIdInput.val().trim();
            if (!qril || qril === prefix) {
                handleNewDocument();
                return;
            }

            $('body').css('cursor', 'wait');

            $.ajax({
                url: '<?= site_url("document/get-by-qril") ?>',
                method: 'GET',
                data: {
                    qril: qril
                },
                success: function(data) {
                    $('body').css('cursor', 'default');
                    if (data && Object.keys(data).length > 0) {

                        // 🟢 RESTORED: Lock rules based on Office ID
                        if (parseInt(data.officeId) === loggedUserOfficeId) {
                            $('#duplicateWarning').removeClass('d-none');
                            $('#saveButton').prop('disabled', true);
                            unlockOriginalFields();
                        } else {
                            $('#duplicateWarning').addClass('d-none');
                            $('#saveButton').prop('disabled', false);
                            lockOriginalFields();
                        }

                        const typeVal = data.typeId ?? data.docu_type_id;
                        const sourceVal = data.sourceId ?? data.docu_source_id;

                        if (data.subject) $('#docName').val(data.subject);
                        if (typeVal) $('#docType').val(typeVal).trigger('change');
                        if (sourceVal) $('#source').val(sourceVal).trigger('change');

                        setTimeout(() => {
                            if (parseInt(sourceVal) === 2) {
                                if (data.externalOffice) $('#externalOffice').val(data.externalOffice);
                            } else {
                                if (data.officeId) $('#office').val(data.officeId).trigger('change');
                            }

                            const attachContainer = document.getElementById('addAttachmentContainer');
                            if (data.attachment) {
                                const isLink = data.attachment.startsWith("http");
                                const displayPath = isLink ? data.attachment : "/uploads/" + data.attachment;
                                const iconClass = isLink ? "fa-cloud" : "fa-paperclip";
                                const displayName = isLink ? "External Link" : data.attachment;

                                attachContainer.innerHTML = `
                                    <label class="form-label">Attachment</label>
                                    <div class="alert alert-secondary d-flex justify-content-between align-items-center p-2">
                                        <a href="${displayPath}" target="_blank" class="text-decoration-none fw-bold text-dark text-truncate" style="max-width: 85%;">
                                            <i class="fa ${iconClass} me-2 text-primary"></i> ${displayName}
                                        </a>
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="resetAddAttachment()" title="Replace">
                                            <i class="fa-solid fa-times"></i>
                                        </button>
                                    </div>`;
                                $(attachContainer).show();
                            } else {
                                resetAddAttachment();
                            }

                            updateDocIdPrefixAndConcernedStaff();
                        }, 50);

                        $('#docName').addClass('is-valid');
                        $('#docType').next('.select2-container').find('.select2-selection').addClass('is-valid');

                        setTimeout(() => {
                            $('#docName').removeClass('is-valid');
                            $('#docType').next('.select2-container').find('.select2-selection').removeClass('is-valid');
                        }, 2000);

                    } else {
                        handleNewDocument();
                    }
                },
                error: function(xhr) {
                    $('body').css('cursor', 'default');
                    if (xhr.status === 404 || xhr.status === 204) {
                        handleNewDocument();
                    } else {
                        console.error("Server error during QRIL check:", xhr);
                    }
                }
            });
        }

        function handleNewDocument() {
            $('#duplicateWarning').addClass('d-none');
            $('#saveButton').prop('disabled', false);
            unlockOriginalFields();
            resetAddAttachment();
            updateDocIdPrefixAndConcernedStaff();
        }

        function toggleOfficeField() {
            const sourceId = parseInt(sourceSelect.val() || '0');
            const officeSelectGroup = $('#officeSelectGroup');
            const officeInputGroup = $('#officeInputGroup');

            if (sourceId === 2) {
                officeSelectGroup.hide();
                officeInputGroup.show();
                officeSelect.val(null).trigger('change.select2');
            } else {
                officeSelectGroup.show();
                officeInputGroup.hide();
                $('#externalOffice').val('');
            }
        }

        function updateDocIdPrefixAndConcernedStaff() {
            if (window.__scannedDate) return;

            const selectedOfficeId = parseInt(officeSelect.val() || "0");
            const sourceId = parseInt(sourceSelect.val() || "0");

            const isMyDoc = (sourceId !== 2) && (selectedOfficeId === loggedUserOfficeId && loggedUserOfficeId !== 0);
            const hasLink = $('#addAttachmentContainer a').length > 0;

            if (isMyDoc) {
                $('#concernedStaffGroup, #toOfficeGroup, #addRemarksGroup, #outgoingDateGroup, #addAttachmentContainer, #artaGroup').show();
                $('#dateReceivedGroup').hide();
                $('#addReceivedLabel').text('Dispatched By'); // 🟢 RESTORED
            } else {
                $('#concernedStaffGroup, #toOfficeGroup, #addRemarksGroup, #outgoingDateGroup, #artaGroup').hide();
                $('#dateReceivedGroup').show();
                $('#addReceivedLabel').text('Received By'); // 🟢 RESTORED

                if (hasLink) {
                    $('#addAttachmentContainer').show();
                } else {
                    $('#addAttachmentContainer').hide();
                    $('#addAttachmentInput').val('');
                    $('#oneDriveUrlInput').val('');
                }
            }
        }

        officeSelect.on('change', updateDocIdPrefixAndConcernedStaff);

        sourceSelect.on('change', function() {
            toggleOfficeField();
            setTimeout(updateDocIdPrefixAndConcernedStaff, 50);
        });

        $('#addDocumentModal').on('shown.bs.modal', function() {
            toggleOfficeField();
            setTimeout(updateDocIdPrefixAndConcernedStaff, 100);
            setAutoDate();
            fetchSequentialReferenceNumber();
        });

        $('#addDocumentModal').on('hidden.bs.modal', function() {
            $('#addDocumentForm')[0].reset();
            unlockOriginalFields();

            officeSelect.val(null).trigger('change');
            $('#toOffice').val(null).trigger('change');
            $('#docType').val(0).trigger('change');
            $('#processingDays').val('').trigger('change'); // 🟢 RESTORED

            $('#concernedStaffGroup, #toOfficeGroup, #officeInputGroup, #addRemarksGroup, #outgoingDateGroup, #artaGroup').hide();
            $('#officeSelectGroup, #dateReceivedGroup').show();

            $('#duplicateWarning').addClass('d-none');
            $('#dueDatePreviewContainer').hide();
            $('#dueDatePreviewText').text('');

            resetAddAttachment();
            $('.is-valid').removeClass('is-valid');
            $('.select2-selection').removeClass('is-valid');
        });

        updateDocIdPrefixAndConcernedStaff();

        // 🟢 RESTORED: ARTA Due Date Calculator
        function calculateAndShowPreview() {
            const daysToAdd = parseInt($('#processingDays').val());
            if (isNaN(daysToAdd)) {
                $('#dueDatePreviewContainer').fadeOut();
                return;
            }

            let baseDateStr = $('#outgoingDate').val() || $('#receivedAt').val();
            let dueDate = baseDateStr ? new Date(baseDateStr) : new Date();

            if (isNaN(dueDate.getTime())) dueDate = new Date();

            let addedDays = 0;
            const holidays = ["01-01", "04-09", "05-01", "06-12", "08-21", "11-30", "12-08", "12-25", "12-30"];

            while (addedDays < daysToAdd) {
                dueDate.setDate(dueDate.getDate() + 1);
                const dayOfWeek = dueDate.getDay();
                const isNonWorkingDay = (dayOfWeek === 0 || dayOfWeek === 5 || dayOfWeek === 6);

                const mm = String(dueDate.getMonth() + 1).padStart(2, '0');
                const dd = String(dueDate.getDate()).padStart(2, '0');
                const monthDay = `${mm}-${dd}`;

                const isHoliday = holidays.includes(monthDay);

                if (!isNonWorkingDay && !isHoliday) {
                    addedDays++;
                }
            }

            const options = {
                weekday: 'short',
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            };
            $('#dueDatePreviewText').removeClass('text-dark').addClass('text-warning');
            $('#dueDatePreviewText').text(dueDate.toLocaleDateString('en-US', options));
            $('#dueDatePreviewContainer').fadeIn();
        }

        $('#processingDays').on('change', calculateAndShowPreview);
        $('#outgoingDate, #receivedAt').on('change', calculateAndShowPreview);


        // 🟢 RESTORED: Subject Suggestions Autocomplete
        const docNameInput = document.getElementById('docName');
        const suggestionBox = document.getElementById('subjectSuggestions');

        if (docNameInput && suggestionBox) {
            docNameInput.addEventListener('input', function() {
                const query = this.value.trim();
                if (query.length < 4) {
                    suggestionBox.style.display = 'none';
                    return;
                }

                fetch('<?= site_url("api/documents/search-subject") ?>?subject=' + encodeURIComponent(query))
                    .then(response => response.json())
                    .then(data => {
                        suggestionBox.innerHTML = '';
                        if (data.length > 0) {
                            suggestionBox.innerHTML = `<div class="list-group-item bg-secondary text-white small fw-bold">Similar documents found:</div>`;
                            data.forEach(doc => {
                                const item = document.createElement('a');
                                item.className = 'list-group-item list-group-item-action list-group-item-warning cursor-pointer';
                                item.innerHTML = `<strong>${doc.subject}</strong><br><small>Office: ${doc.senderName}</small>`;

                                item.onclick = function() {
                                    docNameInput.value = doc.subject;

                                    if (doc.sourceId) {
                                        $('#source').val(doc.sourceId).trigger('change');
                                    }

                                    setTimeout(() => {
                                        if (parseInt(doc.sourceId) === 2) {
                                            if (doc.externalOffice) $('#externalOffice').val(doc.externalOffice);
                                        } else if (doc.senderId) {
                                            $('#office').val(doc.senderId).trigger('change');
                                        }

                                        if (doc.docTypeId) {
                                            $('#docType').val(doc.docTypeId).trigger('change');
                                        }

                                        if (doc.qrilNo) {
                                            $('#docId').val(doc.qrilNo).trigger('change');
                                        }
                                    }, 50);

                                    suggestionBox.style.display = 'none';
                                    $(docNameInput).addClass('is-valid');
                                    setTimeout(() => $(docNameInput).removeClass('is-valid'), 2000);
                                };
                                suggestionBox.appendChild(item);
                            });
                            suggestionBox.style.display = 'block';
                        } else {
                            suggestionBox.style.display = 'none';
                        }
                    })
                    .catch(err => console.error("Error searching subjects:", err));
            });

            document.addEventListener('click', function(e) {
                if (e.target !== docNameInput && e.target !== suggestionBox) {
                    suggestionBox.style.display = 'none';
                }
            });
        }
    });
</script>