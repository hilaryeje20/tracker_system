<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($title ?? 'Document Tracker') ?> | MIAA</title>

  <!-- CI4 CSRF Meta Tags -->
  <meta name="<?= csrf_token() ?>" content="<?= csrf_hash() ?>" />
  <meta name="_csrf_header" content="<?= csrf_header() ?>" />

  <link rel="shortcut icon" href="#" />

  <!-- CSS -->
  <link href="<?= base_url('vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= base_url('vendor/bootstrap-icons/bootstrap-icons.min.css') ?>" rel="stylesheet">
  <link rel="stylesheet" href="<?= base_url('vendor/fontawesome/css/all.min.css') ?>">
  <link href="<?= base_url('vendor/select2/select2.min.css') ?>" rel="stylesheet" />

  <!-- Core JS -->
  <script src="<?= base_url('vendor/jquery/jquery-3.7.1.min.js') ?>"></script>
  <script src="<?= base_url('vendor/select2/select2.min.js') ?>"></script>
  <script src="<?= base_url('vendor/html5-qrcode/html5-qrcode.min.js') ?>"></script>
  <script src="<?= base_url('vendor/pdf-lib/pdf-lib.min.js') ?>"></script>

  <!-- Dark Mode Initializer -->
  <script>
    const getPreferredTheme = () => {
      const savedTheme = localStorage.getItem('theme');
      if (savedTheme) {
        return savedTheme;
      }
      return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };

    document.documentElement.setAttribute('data-bs-theme', getPreferredTheme());
  </script>

  <!-- 30-Minute Inactivity Auto-Logout Timer -->
  <script>
    let inactivityTimeout;
    const timeoutDuration = 30 * 60 * 1000; // 30 minutes

    function resetTimer() {
      clearTimeout(inactivityTimeout);
      inactivityTimeout = setTimeout(() => {
        window.location.href = '<?= site_url("login?error=sessionexpired") ?>';
      }, timeoutDuration);
    }

    window.addEventListener('load', resetTimer);
    window.addEventListener('mousemove', resetTimer);
    window.addEventListener('keypress', resetTimer);
    window.addEventListener('click', resetTimer);
    window.addEventListener('scroll', resetTimer);
  </script>
</head>

<body>
  <?= view('templates/header-nav') ?>