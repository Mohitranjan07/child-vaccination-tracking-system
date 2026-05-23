<?php

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Home | Child Vaccination Tracking System';
$activeNav = 'home';

require __DIR__ . '/includes/header.php';
?>
<div class="hero shadow-sm mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <h1 class="display-6 fw-bold">Child Vaccination Tracking System</h1>
            <p class="lead mb-3">A simple, secure way for families and clinics to stay on schedule with life-saving immunizations.</p>
            <a class="btn btn-light btn-lg me-2" href="<?php echo url_for('register.php'); ?>">Create parent account</a>
            <a class="btn btn-outline-light btn-lg" href="<?php echo url_for('login.php'); ?>">Login</a>
        </div>
        <div class="col-lg-4">
            <div class="p-3 bg-white bg-opacity-10 rounded-4 border border-light border-opacity-25">
                <h2 class="h5">Why vaccination matters</h2>
                <p class="mb-0 small">Vaccines protect children from serious diseases, reduce community spread, and help health systems plan outreach. Tracking schedules prevents missed doses and supports timely boosters.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <div class="feature-icon mb-3">1</div>
                <h3 class="h5">For parents</h3>
                <p class="text-muted mb-0">Register, add children, view schedules, reminders, and full vaccination history in one place.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <div class="feature-icon mb-3">2</div>
                <h3 class="h5">For health workers</h3>
                <p class="text-muted mb-0">See assigned children, search quickly, update doses with dates and remarks, and monitor due or missed vaccines.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body">
                <div class="feature-icon mb-3">3</div>
                <h3 class="h5">For administrators</h3>
                <p class="text-muted mb-0">Manage users, vaccines, and organization-wide reporting with filters for status, dates, and child details.</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h4 mb-3">Benefits</h2>
                <ul class="mb-0">
                    <li>Automatic schedule generation from date of birth</li>
                    <li>Clear status labels: pending, upcoming, missed, and completed</li>
                    <li>In-app reminders for the next seven days and missed doses</li>
                    <li>Role-based dashboards tailored to each user type</li>
                </ul>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h4 mb-3">Who can use the system?</h2>
                <div class="row g-3">
                    <div class="col-sm-4">
                        <div class="border rounded-3 p-3 text-center h-100">
                            <div class="fw-semibold">Admin</div>
                            <p class="small text-muted mb-0">User and vaccine management, analytics, reports.</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="border rounded-3 p-3 text-center h-100">
                            <div class="fw-semibold">Parent</div>
                            <p class="small text-muted mb-0">Child profiles, schedules, reminders, history.</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="border rounded-3 p-3 text-center h-100">
                            <div class="fw-semibold">Health worker</div>
                            <p class="small text-muted mb-0">Assigned children, dose completion, follow-ups.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
require __DIR__ . '/includes/footer.php';
