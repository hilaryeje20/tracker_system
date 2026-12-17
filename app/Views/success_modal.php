<!-- success_modal.php -->
<?php
$qrCodePath = session()->getFlashdata('qrCodePath');
$showSuccess = session()->getFlashdata('success');
?>

<div class="modal fade" id="qrSuccessModal" tabindex="-1" aria-labelledby="qrSuccessModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center">
      <div class="modal-header">
        <h5 class="modal-title text-success" id="qrSuccessModalLabel">Document Added Successfully!</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Your document has been added.</p>

        <?php if (!empty($qrCodePath)): ?>
          <img id="successQrImage" src="<?= esc($qrCodePath) ?>" alt="QR Code" class="img-fluid mb-2" style="width:150px;height:150px;">
          <br>
          <button type="button" class="btn btn-outline-primary" onclick="printSuccessQr()">Print QR Code</button>
        <?php else: ?>
          <p class="text-muted">No QR code generated.</p>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<?php if (session()->getFlashdata('addSuccess')): ?>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const modalEl = document.getElementById('qrSuccessModal');
      if (modalEl) {
        new bootstrap.Modal(modalEl).show();
      }
    });
  </script>
<?php endif; ?>