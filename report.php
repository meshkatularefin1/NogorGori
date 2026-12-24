<?php
/**
 * Report detail page, shared by every signed-in role with role-based access:
 *  - residents: any report that isn't removed; can upvote and comment
 *  - officers:  only reports from their own ward; take / mark Work Done
 *  - admins:    every report (removed ones too); remove report or comments
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$user = require_role(ROLE_RESIDENT, ROLE_OFFICER, ROLE_ADMIN);
$role = $user['role'];
$isAdmin = $role === ROLE_ADMIN;

$reportId = int_or_null($_GET['id'] ?? null);
$report = $reportId ? ReportModel::find($reportId, (int) $user['id']) : null;

// ---- Access control ------------------------------------------------------
if ($report === null || ($report['removed_flag'] && !$isAdmin)) {
    flash('error', 'That report doesn’t exist or has been removed.');
    redirect(portal_path($role));
}
if ($role === ROLE_OFFICER && (int) $report['ward_id'] !== (int) $user['ward_id']) {
    flash('error', 'Officers can only open reports from their own ward.');
    redirect(portal_path($role));
}

$self = 'report.php?id=' . $reportId;
$commentError = '';
$commentBody = '';

// ---- Actions (POST) ------------------------------------------------------
if (is_post()) {
    $action = post_str('action');
    if (!csrf_valid()) {
        flash('error', 'Your session expired. Please try again.');
        redirect($self);
    }

    if ($action === 'comment' && $role === ROLE_RESIDENT) {
        $commentBody = post_str('body');
        $commentError = validate_comment($commentBody) ?? '';
        if ($commentError === '') {
            CommentModel::create($reportId, (int) $user['id'], $commentBody);
            flash('success', 'Your comment has been posted.');
            redirect($self . '#comments');
        }
    } elseif ($action === 'remove_comment' && $isAdmin) {
        $reason = post_str('reason');
        if (($err = validate_reason($reason)) !== null) {
            flash('error', $err);
        } elseif (CommentModel::remove((int) int_or_null($_POST['comment_id'] ?? null), $reportId, $reason, (int) $user['id'])) {
            flash('success', 'The comment has been removed. It is kept in the removal log.');
        } else {
            flash('error', 'That comment was already removed.');
        }
        redirect($self . '#comments');
    } elseif ($action === 'remove_report' && $isAdmin) {
        $reason = post_str('reason');
        if (($err = validate_reason($reason)) !== null) {
            flash('error', $err);
        } elseif (ReportModel::remove($reportId, $reason, (int) $user['id'])) {
            flash('success', 'Report ' . report_number($reportId) . ' has been removed and is hidden from the feed.');
        } else {
            flash('error', 'That report was already removed.');
        }
        redirect($self);
    } else {
        flash('error', 'You can’t do that.');
        redirect($self);
    }
}

$history = ReportModel::history($reportId);
$completion = WorkflowModel::completionFor($reportId);
$comments = CommentModel::forReport($reportId, $isAdmin);

$isMine = (int) $report['reporter_id'] === (int) $user['id'];
$officerCanTake = $role === ROLE_OFFICER && !$report['removed_flag'] && $report['status'] === ReportModel::STATUS_REPORTED;
$officerCanComplete = $role === ROLE_OFFICER && !$report['removed_flag']
    && $report['status'] === ReportModel::STATUS_IN_PROGRESS && (int) $report['officer_id'] === (int) $user['id'];

$pageTitle = 'Report ' . report_number($reportId);
$activeNav = $role === ROLE_RESIDENT ? 'feed' : 'portal';
$bodyClass = 'page-portal page-report';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="container">
    <header class="page-head">
        <div>
            <a class="back-link" href="<?= e(url(portal_path($role))) ?>"><?= icon('arrow-left', 'icon-sm') ?> Back to <?= $role === ROLE_OFFICER ? 'ward dashboard' : 'reports' ?></a>
            <span class="label report-label">Report <?= e(report_number($reportId)) ?> · <?= category_icon($report['category_slug'], 'icon-sm') ?> <?= e($report['category_name']) ?></span>
            <h1><?= e($report['title']) ?></h1>
            <p><?= status_badge($report['status']) ?></p>
        </div>
        <div class="page-head-actions">
            <?= vote_control($reportId, (int) $report['vote_count'], (bool) $report['has_voted'],
                $role === ROLE_RESIDENT && !$report['removed_flag']) ?>
        </div>
    </header>

    <?php if ($report['removed_flag']): ?>
        <div class="alert alert-error" role="status">
            <span><?php if ($report['removed_by_reporter']): ?><strong>Withdrawn</strong> by its reporter, <?= e($report['reporter_name']) ?>,<?php else: ?><strong>Removed</strong> by <?= e($report['removed_by_name']) ?><?php endif; ?> on <?= e(format_dt($report['removed_at'])) ?>.
                Reason: <?= e($report['removal_reason']) ?>. It is hidden from residents and officers.</span>
        </div>
    <?php endif; ?>

    <dl class="facts">
        <div><dt class="label">Location</dt><dd><?= e($report['road_name']) ?><span class="fact-sub"><?= e($report['sector_village'] . ', Ward ' . $report['ward_number'] . ' – ' . $report['ward_name'] . ', ' . $report['district_name']) ?></span></dd></div>
        <div><dt class="label">Reported</dt><dd><?= e(format_dt($report['created_at'])) ?><span class="fact-sub"><?= $isMine ? 'by you' : ($isAdmin ? 'by ' . e($report['reporter_name']) : '') ?></span></dd></div>
        <div><dt class="label">Assigned officer</dt><dd><?php if ($report['officer_name']): ?><?= e($report['officer_name']) ?><span class="fact-sub"><?= e($report['officer_designation']) ?> · since <?= e(format_dt($report['assigned_at'], 'j M Y')) ?></span><?php else: ?><span class="muted">Not assigned yet</span><?php endif; ?></dd></div>
    </dl>

    <div class="report-layout">
        <div class="report-main">
            <section aria-labelledby="desc-title">
                <h2 id="desc-title" class="section-title">Description</h2>
                <p class="report-desc"><?= e($report['description']) ?></p>
            </section>

            <?php if ($officerCanTake): ?>
                <form method="post" action="<?= e(url('officer/take.php')) ?>" class="panel action-panel"
                      data-confirm="Take responsibility for this report? Its status becomes Assigned/In Progress.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="report_id" value="<?= $reportId ?>">
                    <input type="hidden" name="return" value="<?= e($self) ?>">
                    <p>This report is waiting for an officer in your ward.</p>
                    <button type="submit" class="btn btn-primary">Take this report</button>
                </form>
            <?php elseif ($officerCanComplete): ?>
                <div class="panel action-panel">
                    <p>You took this report. When the work is finished, record the cost, workers and time.</p>
                    <a class="btn btn-primary" href="<?= e(url('officer/complete.php?id=' . $reportId)) ?>">Mark Work Done</a>
                </div>
            <?php endif; ?>

            <?php if ($completion): ?>
                <section aria-labelledby="work-title" class="panel completion-panel">
                    <h2 id="work-title" class="section-title">Work completed</h2>
                    <dl class="facts compact">
                        <div><dt class="label">Completed</dt><dd><?= e(format_dt($completion['completed_at'], 'j M Y')) ?></dd></div>
                        <div><dt class="label">Total cost</dt><dd>৳<?= e(number_format((float) $completion['total_cost'], 2)) ?></dd></div>
                        <div><dt class="label">Workers</dt><dd><?= (int) $completion['worker_count'] ?></dd></div>
                        <div><dt class="label">Time required</dt><dd><?= e(rtrim(rtrim(number_format((float) $completion['time_required'], 2), '0'), '.')) ?> h</dd></div>
                        <div><dt class="label">Points earned</dt><dd><?= (int) $completion['points_earned'] ?></dd></div>
                    </dl>
                    <?php if ($completion['completion_note']): ?>
                        <p class="report-desc"><?= e($completion['completion_note']) ?></p>
                    <?php endif; ?>
                    <p class="small muted">Recorded by <?= e($completion['officer_name']) ?>, <?= e($completion['officer_designation']) ?></p>
                </section>
            <?php endif; ?>

            <section id="comments" aria-labelledby="comments-title">
                <h2 id="comments-title" class="section-title">Comments (<?= count(array_filter($comments, fn($c) => !$c['removed_flag'])) ?>)</h2>
                <?php if (!$comments): ?>
                    <p class="muted">No comments yet.</p>
                <?php else: ?>
                    <ol class="comment-list">
                        <?php foreach ($comments as $c): ?>
                            <li class="comment<?= $c['removed_flag'] ? ' is-removed' : '' ?>">
                                <div class="comment-head">
                                    <strong><?= e($c['author_name']) ?></strong>
                                    <span class="small muted"><?= e(format_dt($c['created_at'])) ?></span>
                                </div>
                                <p><?= e($c['body']) ?></p>
                                <?php if ($c['removed_flag']): ?>
                                    <p class="small removed-note">Removed by <?= e($c['removed_by_name']) ?> on <?= e(format_dt($c['removed_at'])) ?> — <?= e($c['removal_reason']) ?>. Hidden from everyone but admins.</p>
                                <?php elseif ($isAdmin): ?>
                                    <form method="post" action="<?= e(url($self)) ?>" class="inline-form" data-confirm="Remove this comment?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="remove_comment">
                                        <input type="hidden" name="comment_id" value="<?= (int) $c['id'] ?>">
                                        <label class="sr-only" for="reason-c<?= (int) $c['id'] ?>">Reason for removing</label>
                                        <input type="text" id="reason-c<?= (int) $c['id'] ?>" name="reason" required minlength="3" maxlength="255" placeholder="Reason for removal">
                                        <button type="submit" class="btn btn-secondary btn-sm">Remove comment</button>
                                    </form>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>

                <?php if ($role === ROLE_RESIDENT): ?>
                    <form method="post" action="<?= e(url($self)) ?>#comments" class="comment-form" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="comment">
                        <div class="form-group">
                            <label for="body">Add a comment</label>
                            <textarea id="body" name="body" rows="3" required maxlength="1000"
                                      class="<?= $commentError ? 'is-invalid' : '' ?>"
                                      placeholder="Add details, or say how it affects you"><?= e($commentBody) ?></textarea>
                            <?php if ($commentError): ?><p class="field-error" role="alert"><?= e($commentError) ?></p><?php endif; ?>
                        </div>
                        <button type="submit" class="btn btn-primary">Post comment</button>
                    </form>
                <?php endif; ?>
            </section>
        </div>

        <aside class="report-aside">
            <h2 class="section-title">Status history</h2>
            <ol class="timeline">
                <?php foreach ($history as $h): ?>
                    <li class="<?= timeline_class($h['new_status']) ?>">
                        <?= status_badge($h['new_status']) ?>
                        <span class="small"><?= e($h['note'] ?? '') ?></span>
                        <span class="small muted">by <?= e($h['changed_by']) ?>, <?= e(format_dt($h['changed_at'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>

            <?php if ($isMine && $role === ROLE_RESIDENT && !$report['removed_flag'] && $report['status'] === ReportModel::STATUS_REPORTED): ?>
                <div class="panel action-panel withdraw-panel">
                    <h2 class="section-title">Your report</h2>
                    <p class="small">No officer has taken it yet, so you can still withdraw it.</p>
                    <?php $withdrawId = $reportId; require __DIR__ . '/includes/partials/withdraw-form.php'; ?>
                </div>
            <?php endif; ?>

            <?php if ($isAdmin && !$report['removed_flag']): ?>
                <form method="post" action="<?= e(url($self)) ?>" class="panel action-panel danger-panel"
                      data-confirm="Remove this report? It will be hidden from residents and officers.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="remove_report">
                    <h2 class="section-title">Remove report</h2>
                    <div class="form-group">
                        <label for="reason">Reason</label>
                        <input type="text" id="reason" name="reason" required minlength="3" maxlength="255" placeholder="e.g. Spam, duplicate, abusive">
                    </div>
                    <button type="submit" class="btn btn-dark">Remove report</button>
                    <p class="hint">The report is hidden, not deleted. The reason and your name are recorded.</p>
                </form>
            <?php endif; ?>
        </aside>
    </div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
