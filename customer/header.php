<?php
require_once __DIR__ . '/../config/customer_session.php';
$customerCsrfToken = customerCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">
<meta name="customer-csrf-token" content="<?php echo htmlspecialchars($customerCsrfToken, ENT_QUOTES, 'UTF-8'); ?>">

<title>Kedai Maung Boba</title>

<link rel="preconnect"
href="https://fonts.googleapis.com">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap"
rel="stylesheet">

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
rel="stylesheet">

<link rel="stylesheet"
href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<link rel="stylesheet"
href="../assets/css/style.css">
<link rel="stylesheet"
href="../assets/css/customer-theme.css?v=6">

</head>

<body>