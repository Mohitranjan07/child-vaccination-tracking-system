<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

http_response_code(404);
$pageTitle = 'Page not found';

require __DIR__ . '/includes/header.php';
?>
<div class="text-center py-5">
    <h1 class="display-4 fw-bold text-primary">404</h1>
    <p class="lead">The page you are looking for could not be found.</p>
    <a class="btn btn-primary" href="<?php echo url_for('index.php'); ?>">Back to home</a>
</div>
<?php
require __DIR__ . '/includes/footer.php';
