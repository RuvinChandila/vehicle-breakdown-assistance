
<?php

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/functions.php';

$pageTitle = $pageTitle ?? APP_NAME;

?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">

    <meta name="description"
          content="Find trusted nearby vehicle breakdown assistance, towing, battery replacement and emergency roadside services.">

    <meta name="theme-color" content="#10243e">

    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>

    <!-- RoadRescue Website Logo / Favicon -->
    <link rel="icon"
          type="image/png"
          href="<?= BASE_URL ?>/assets/images/Favicon.png">

    <link rel="apple-touch-icon"
          href="<?= BASE_URL ?>/assets/images/Favicon.png">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap"
          rel="stylesheet">

    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css"
          rel="stylesheet">

</head>

<body>
