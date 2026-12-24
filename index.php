<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_guest();

// Read-only data for the public home page.
$categories = CategoryModel::active();
$publicStats = ReportModel::publicStats();
$stats = [
    ['Reports submitted', ReportModel::countAll()],
    ['Problems resolved', $publicStats['resolved']],
    ['Active officers', UserModel::countByRole()[ROLE_OFFICER]],
    ['Wards covered', $publicStats['wards']],
];
$topOfficers = WorkflowModel::topThisMonth(5);

$pageTitle = APP_NAME;
$activeNav = 'home';
$bodyClass = 'page-landing page-home';
$showAdminLink = true;
require __DIR__ . '/includes/layout/header.php';
?>
<!-- 1. Hero ------------------------------------------------------------------ -->
<section class="home-hero" aria-labelledby="hero-title">
    <div class="container home-hero-grid">
        <div class="home-hero-copy">
            <span class="label">Civic problem reporting for Bangladesh</span>
            <h1 id="hero-title">Tell your ward what needs fixing.</h1>
            <p class="home-tagline"><?= e(APP_TAGLINE) ?></p>
            <p class="lead">Report a pothole, a broken streetlight or uncollected garbage with its exact ward and road,
                and follow it until the ward officer marks the work done.</p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-lg" href="<?= e(url('signup.php')) ?>"><?= icon('plus') ?> Report a Problem</a>
                <a class="btn btn-secondary btn-lg" href="<?= e(url('signin.php')) ?>">Browse Reports</a>
            </div>
            <p class="hero-note small muted">Free for residents. You’ll be asked to register or sign in first.</p>
        </div>

        <figure class="home-hero-art" aria-hidden="true">
            <!-- Stylised ward map: blocks, roads, a river and report pins in the three status colours -->
            <svg viewBox="0 0 480 400" role="presentation" focusable="false">
                <defs>
                    <pattern id="hero-grid" width="24" height="24" patternUnits="userSpaceOnUse">
                        <path d="M24 0H0v24" fill="none" stroke="#006A4E" stroke-opacity=".07"/>
                    </pattern>
                </defs>
                <rect x="1" y="1" width="478" height="398" rx="14" fill="#fff" stroke="#D9D5CC"/>
                <rect x="1" y="1" width="478" height="398" rx="14" fill="url(#hero-grid)"/>
                <!-- river -->
                <path d="M-10 330c70-40 120-10 180-40s110-70 190-50 110 20 140 0" fill="none" stroke="#CFE3DA" stroke-width="22" stroke-linecap="round"/>
                <!-- main roads -->
                <g stroke="#E9E5DC" stroke-width="16" stroke-linecap="round">
                    <path d="M40 120H440"/><path d="M150 30V300"/><path d="M330 30V270"/>
                </g>
                <g stroke="#EFECE5" stroke-width="7" stroke-linecap="round">
                    <path d="M40 200H300"/><path d="M240 30V190"/><path d="M330 200H440"/>
                </g>
                <!-- city blocks -->
                <g fill="#F1F0EC" stroke="#D9D5CC">
                    <rect x="40" y="40" width="92" height="62" rx="4"/><rect x="170" y="40" width="54" height="62" rx="4"/>
                    <rect x="256" y="40" width="56" height="62" rx="4"/><rect x="348" y="40" width="92" height="62" rx="4"/>
                    <rect x="40" y="138" width="92" height="46" rx="4"/><rect x="170" y="138" width="54" height="46" rx="4"/>
                    <rect x="256" y="138" width="56" height="46" rx="4"/><rect x="348" y="138" width="92" height="46" rx="4"/>
                    <rect x="40" y="216" width="92" height="60" rx="4"/><rect x="170" y="216" width="142" height="44" rx="4"/>
                    <rect x="348" y="216" width="92" height="34" rx="4"/>
                </g>
                <!-- ward boundary -->
                <rect x="160" y="128" width="166" height="140" rx="6" fill="#006A4E" fill-opacity=".05" stroke="#006A4E" stroke-dasharray="6 6" stroke-width="1.5"/>
                <!-- report pins -->
                <g class="pin pin-1"><path d="M196 186c0-11 8-19 18-19s18 8 18 19c0 14-18 30-18 30s-18-16-18-30Z" fill="#B42318"/><circle cx="214" cy="186" r="6" fill="#fff"/></g>
                <g class="pin pin-2"><path d="M276 146c0-11 8-19 18-19s18 8 18 19c0 14-18 30-18 30s-18-16-18-30Z" fill="#8A5A00"/><circle cx="294" cy="146" r="6" fill="#fff"/></g>
                <g class="pin pin-3"><path d="M92 92c0-11 8-19 18-19s18 8 18 19c0 14-18 30-18 30s-18-16-18-30Z" fill="#006A4E"/><path d="m104 92 4.5 4.5 8-8" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></g>
                <g class="pin pin-4"><path d="M380 198c0-11 8-19 18-19s18 8 18 19c0 14-18 30-18 30s-18-16-18-30Z" fill="#006A4E"/><path d="m392 198 4.5 4.5 8-8" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></g>
            </svg>
        </figure>
    </div>
</section>

<!-- 2. Live stats ------------------------------------------------------------- -->
<section class="home-stats" aria-label="NogorGori in numbers">
    <div class="container">
        <dl class="stat-strip">
            <?php foreach ($stats as [$label, $value]): ?>
                <div class="stat reveal">
                    <dt><?= e($label) ?></dt>
                    <dd data-count="<?= (int) $value ?>"><?= number_format((int) $value) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </div>
</section>

<!-- 3. How it works ------------------------------------------------------------ -->
<section class="section home-section" id="how" aria-labelledby="how-title">
    <div class="container">
        <div class="section-head center">
            <span class="label">How it works</span>
            <h2 id="how-title">From your street to a finished job</h2>
            <p>Every report carries its status wherever it appears, and every change is kept in its history.</p>
        </div>
        <ol class="steps">
            <?php
            $steps = [
                ['megaphone', 'Report', 'A resident files the problem with its district, ward, area and road.', 'Reported'],
                ['upvote', 'Community upvotes', 'Neighbours upvote what they also face, so the most supported reports rise to the top.', null],
                ['briefcase', 'Officer takes action', 'The ward officer takes the report and is named on it while the work is under way.', 'Assigned/In Progress'],
                ['check-circle', 'Completed and tracked', 'The officer records cost, workers and time. The reporter is notified.', 'Work Done'],
            ];
            foreach ($steps as $i => [$ico, $title, $text, $status]): ?>
                <li class="step reveal">
                    <span class="step-icon"><?= icon($ico) ?></span>
                    <span class="step-num mono">0<?= $i + 1 ?></span>
                    <h3><?= e($title) ?></h3>
                    <p><?= e($text) ?></p>
                    <?php if ($status): ?><?= status_badge($status) ?><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<!-- 4. Categories ----------------------------------------------------------------- -->
<section class="section home-section home-tint" aria-labelledby="categories-title">
    <div class="container">
        <div class="section-head center">
            <span class="label">Report categories</span>
            <h2 id="categories-title">What you can report</h2>
            <p>Choose the closest category so everyone can filter the reports and spot duplicates.</p>
        </div>
        <ul class="cat-grid">
            <?php foreach ($categories as $c): ?>
                <li class="cat-card reveal">
                    <span class="cat-card-icon"><?= category_icon($c['slug']) ?></span>
                    <h3><?= e($c['name']) ?></h3>
                    <p><?= e($c['description']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- 5. Who it's for + top officers (real monthly data) --------------------------- -->
<section class="section home-section" id="about" aria-labelledby="about-title">
    <div class="container">
        <div class="section-head center">
            <span class="label">About</span>
            <h2 id="about-title">Built for residents and ward officers</h2>
            <p>NogorGori keeps a public, ward-by-ward record of local problems and of the work done to fix them.</p>
        </div>
        <div class="roles-grid<?= $topOfficers ? ' has-top' : '' ?>">
            <div class="role-card panel reveal">
                <span class="role-icon"><?= icon('user') ?></span>
                <h3>For residents</h3>
                <ul class="tick-list">
                    <li><?= icon('check', 'icon-sm') ?>Report problems with the exact ward and road</li>
                    <li><?= icon('check', 'icon-sm') ?>Upvote reports you also care about</li>
                    <li><?= icon('check', 'icon-sm') ?>Comment and see each report’s full history</li>
                    <li><?= icon('check', 'icon-sm') ?>Get notified when the work is done</li>
                </ul>
                <a class="arrow-link" href="<?= e(url('signup.php?role=resident')) ?>">Register as a resident <?= icon('arrow-right', 'icon-sm') ?></a>
            </div>
            <div class="role-card panel reveal">
                <span class="role-icon"><?= icon('briefcase') ?></span>
                <h3>For ward officers</h3>
                <ul class="tick-list">
                    <li><?= icon('check', 'icon-sm') ?>A dashboard of your own ward, most upvoted first</li>
                    <li><?= icon('check', 'icon-sm') ?>Take reports and record cost, workers and time</li>
                    <li><?= icon('check', 'icon-sm') ?>Earn points for every completed report</li>
                    <li><?= icon('check', 'icon-sm') ?>Accounts are checked against the official roster</li>
                </ul>
                <a class="arrow-link" href="<?= e(url('signup.php?role=officer')) ?>">Officer sign-up <?= icon('arrow-right', 'icon-sm') ?></a>
            </div>
            <?php if ($topOfficers): ?>
                <aside class="top-card panel reveal" aria-labelledby="top-title">
                    <span class="label"><?= e(date('F Y')) ?></span>
                    <h3 id="top-title">Top officers this month</h3>
                    <ol class="top-list">
                        <?php foreach ($topOfficers as $i => $o): ?>
                            <li class="<?= $i < 3 ? 'rank-' . ($i + 1) : '' ?>">
                                <span class="rank-medal"><?= $i + 1 ?></span>
                                <span class="top-name"><strong><?= e($o['full_name']) ?></strong>
                                    <span class="small muted">Ward <?= e($o['ward_number'] . ' – ' . $o['ward_name']) ?></span></span>
                                <span class="top-pts"><strong><?= (int) $o['points'] ?></strong> <span class="small muted">pts</span></span>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </aside>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- 6. Call to action ----------------------------------------------------------------- -->
<section class="home-cta" aria-labelledby="cta-title">
    <div class="container">
        <div class="cta-banner reveal">
            <div>
                <h2 id="cta-title">Your voice makes your ward better</h2>
                <p>Register in a minute with your NID, district and ward.</p>
            </div>
            <a class="btn btn-lg btn-light" href="<?= e(url('signup.php')) ?>">Register now <?= icon('arrow-right', 'icon-sm') ?></a>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
