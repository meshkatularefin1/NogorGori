<?php
/**
 * Monthly Top 5 officers by points earned in the current calendar month.
 * Open to every signed-in role.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_role(ROLE_RESIDENT, ROLE_OFFICER, ROLE_ADMIN);

$top = WorkflowModel::topThisMonth(5);
$monthLabel = date('F Y');

$pageTitle = 'Top Officers';
$activeNav = 'top';
$bodyClass = 'page-portal page-leaderboard';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="container container-reading">
    <header class="page-head">
        <div>
            <span class="label"><?= e($monthLabel) ?></span>
            <h1>Top 5 officers this month</h1>
            <p>Officers earn <?= POINTS_BASE ?> points for every report they complete, plus <?= POINTS_PER_UPVOTE ?>
                for each upvote the report had, so widely supported problems count for more. Only work completed in
                <?= e($monthLabel) ?> counts; the table starts again on the 1st.</p>
        </div>
    </header>

    <?php if (!$top): ?>
        <div class="panel empty-state">
            <?= icon('search') ?>
            <h3>No completed work yet this month</h3>
            <p>Officers appear here as soon as they mark a report Work Done.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap panel">
            <table class="data-table leaderboard">
                <thead><tr><th>Rank</th><th>Officer</th><th>Ward</th><th class="num">Completed</th><th class="num">Points</th></tr></thead>
                <tbody>
                <?php foreach ($top as $i => $o): ?>
                    <?php $rowClass = trim(($i < 3 ? 'is-podium rank-' . ($i + 1) : '') . ((int) $o['id'] === (int) $user['id'] ? ' is-me' : '')); ?>
                    <tr<?= $rowClass ? ' class="' . $rowClass . '"' : '' ?>>
                        <td class="rank"><span class="rank-medal"<?= $i < 3 ? ' title="' . ['Gold', 'Silver', 'Bronze'][$i] . '"' : '' ?>><?= $i + 1 ?></span></td>
                        <td><strong><?= e($o['full_name']) ?></strong><span class="small muted d-block"><?= e($o['designation']) ?></span></td>
                        <td class="small">Ward <?= e($o['ward_number']) ?> – <?= e($o['ward_name']) ?><span class="muted d-block"><?= e($o['district_name']) ?></span></td>
                        <td class="num"><?= (int) $o['completed'] ?></td>
                        <td class="num"><strong><?= (int) $o['points'] ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
