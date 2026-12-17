<?php

namespace App\Libraries;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;

class QrCodeService
{
    private string $uploadDir;

    public function __construct()
    {
        $this->uploadDir = FCPATH . 'uploads/';
    }

    /**
     * Generates a PNG QR code for a document and returns its relative path (e.g., "qr/QR_A-001.png").
     *
     * @param array $doc Document row from DashboardModel
     * @return string|null
     */
    public function generateQrForDocument(array $doc): ?string
    {
        try {
            // 1. Ultra-Compact JSON Data
            $qril = $doc['qril_no'] ?? $doc['doc_id'] ?? '';
            $ref  = $doc['reference_no'] ?? '';

            $qrData = [
                'qril' => $qril,
                'ref'  => $ref,
            ];

            $jsonString = json_encode($qrData);

            // 2. Ensure QR Directory Exists
            $qrDir = $this->uploadDir . 'qr/';
            if (!is_dir($qrDir)) {
                mkdir($qrDir, 0777, true);
            }

            // 3. Generate Unique Filename
            $safeQril = preg_replace('/[^A-Za-z0-9\-_]/', '', $qril);
            $filename = 'QR_' . $safeQril . '.png';
            $fullPath = $qrDir . $filename;

            // 4. Create the QR Image (v6.0 syntax)
            $options = new QROptions([
                'outputInterface' => QRGdImagePNG::class,
                'eccLevel'        => EccLevel::L,
                'scale'           => 15,
                'outputBase64'    => false,
            ]);

            (new QRCode($options))->render($jsonString, $fullPath);

            return 'qr/' . $filename;
        } catch (\Throwable $e) {
            log_message('error', 'QR Generation Failed: ' . $e->getMessage());
            return null;
        }
    }
}
