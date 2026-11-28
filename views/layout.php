<!doctype html>
<html lang="pt-BR" data-theme="light">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>CuiDados · Denúncias de vazamento de dados</title>
<meta name="description" content="Projeto Integrador VI-B · CESMAC · Vinícius Stanley">
<meta name="author" content="Vinícius Stanley">
<script src="assets/js/theme.js"></script>
<link rel="stylesheet" href="assets/css/tokens.css">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/pages.css">
<link rel="stylesheet" href="assets/css/panel.css">
<link rel="stylesheet" href="assets/css/mobile.css">
<link rel="stylesheet" href="assets/css/text.css">
<link rel="stylesheet" href="assets/css/motion.css">
<link rel="stylesheet" href="assets/css/hover.css">
</head>
<body>
<?php include __DIR__ . '/partials/header.php'; ?>
<main>
<?php foreach (['home', 'denunciar', 'acompanhar', 'sobre', 'privacidade', 'painel', 'conta'] as $v) include __DIR__ . "/$v.php"; ?>
</main>
<?php include __DIR__ . '/partials/footer.php'; ?>
<script defer src="assets/js/core.js"></script>
<script defer src="assets/js/report.js"></script>
<script defer src="assets/js/panel.js"></script>
<script defer src="assets/js/account.js"></script>
<script defer src="assets/js/retention.js"></script>
<script defer src="assets/js/main.js"></script>
</body>
</html>
