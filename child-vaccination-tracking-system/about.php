<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'About | Child Vaccination Tracking System';

require __DIR__ . '/includes/header.php';
?>
<div class="row">
    <div class="col-lg-8">
        <h1 class="h3 mb-3">About this project</h1>
        <p class="text-muted">The Child Vaccination Tracking System is a lightweight web application for tracking immunization schedules for children. It is designed for Apache and MySQL environments such as XAMPP, with PHP sessions for authentication and Bootstrap for a responsive interface.</p>
        <p class="text-muted">Administrators maintain the master vaccine list and user accounts. Parents manage their children’s profiles and can review reminders generated from upcoming and missed doses. Health workers focus on assigned children and can record completed vaccinations with dates and notes.</p>
        <p class="text-muted mb-0">Status rules follow a simple calendar model: completed when a dose is recorded, missed when a due date has passed without completion, upcoming when a due date falls within the next seven days, and pending for future dates beyond that window.</p>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5">Technology</h2>
                <ul class="small text-muted mb-0">
                    <li>PHP with PDO and prepared statements</li>
                    <li>MySQL database</li>
                    <li>Bootstrap 5 front end</li>
                    <li>Session-based role access</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php
require __DIR__ . '/includes/footer.php';
