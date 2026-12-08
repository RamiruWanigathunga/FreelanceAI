<?php
// Handles the whole project flow on one page. We check ownership before hiring, cancelling, or completing.
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/engagement.php';

$projectId = int_input('id');
$project = fetch_one(
    'SELECT v.*, p.Description, c.Bio AS ClientBio, fp.UserID AS FreelancerUserID,
            a.StartedAt, a.DeliveredAt, a.CompletedAt
     FROM vw_ClientProjectSummary v
     JOIN Projects p ON p.ProjectID = v.ProjectID
     JOIN ClientProfiles c ON c.ClientID = v.ClientID
     LEFT JOIN Assignments a ON a.AssignmentID = v.AssignmentID
     LEFT JOIN FreelancerProfiles fp ON fp.FreelancerID = v.FreelancerID
     WHERE v.ProjectID = ?',
    [$projectId]
) ?? not_found();

$user = current_user();
$isOwner = $user && $user['UserID'] == $project['ClientUserID'];
$isHired = $user && $user['UserID'] == $project['FreelancerUserID'];
$job = ['assignment' => $project['AssignmentID']];
$here = '/project.php?id=' . $projectId;

if (is_post()) {
    $user = require_login();
    $action = input('action');
    $assignmentId = $project['AssignmentID'];

    if ($action === 'propose') {
        require_freelancer();
        attempt(function () use ($user, $projectId) {
            query(
                'EXEC sp_SubmitProposal @UserID = ?, @ProjectID = ?, @Price = ?, @DeliveryDays = ?, @CoverLetter = ?',
                [$user['UserID'], $projectId, (float) input('price'), int_input('days'), input('cover')]
            );
            flash('Proposal sent.');
        });
    } elseif ($action === 'withdraw') {
        query(
            "UPDATE Proposals SET Status = 'Withdrawn'
             WHERE ProposalID = ? AND FreelancerID = ? AND Status = 'Submitted'",
            [int_input('proposal'), $user['FreelancerID']]
        );
        flash('Proposal withdrawn.');
    } elseif ($action === 'hire' && $isOwner) {
        attempt(function () use ($user) {
            query('EXEC sp_AssignFreelancer @UserID = ?, @ProposalID = ?', [$user['UserID'], int_input('proposal')]);
            flash('Freelancer hired. The other proposals were declined automatically.');
        });
    } elseif ($action === 'decline' && $isOwner) {
        query(
            "UPDATE Proposals SET Status = 'Rejected' WHERE ProposalID = ? AND ProjectID = ? AND Status = 'Submitted'",
            [int_input('proposal'), $projectId]
        );
        flash('Proposal declined.');
    } elseif ($action === 'cancel' && $isOwner) {
        cancel_open_project($projectId, 'Project cancelled.', 'Only open projects can be cancelled.');
    } elseif ($action === 'deliver' && $isHired) {
        transaction(function () use ($projectId, $assignmentId) {
            if (query("UPDATE Projects SET Status = 'Delivered' WHERE ProjectID = ? AND Status = 'In Progress'", [$projectId])->rowCount()) {
                query('UPDATE Assignments SET DeliveredAt = SYSDATETIME() WHERE AssignmentID = ?', [$assignmentId]);
                flash('Marked as delivered. The client will confirm.');
            }
        });
    } elseif ($action === 'complete' && $isOwner) {
        transaction(function () use ($projectId, $assignmentId, $project) {
            if (query("UPDATE Projects SET Status = 'Completed' WHERE ProjectID = ? AND Status = 'Delivered'", [$projectId])->rowCount()) {
                query('UPDATE Assignments SET CompletedAt = SYSDATETIME() WHERE AssignmentID = ?', [$assignmentId]);
                query('INSERT INTO Payments (AssignmentID, Amount) VALUES (?, ?)', [$assignmentId, $project['AgreedPrice']]);
                flash('Project completed. You can pay and leave a review now.');
            }
        });
    } elseif ($action === 'pay' && $isOwner) {
        pay_job($job);
    } elseif ($action === 'review' && ($isOwner || $isHired) && $project['Status'] === 'Completed') {
        save_review($job, $user['UserID'], $isOwner ? $project['FreelancerUserID'] : $project['ClientUserID']);
    }

    redirect($here);
}

$requirements = fetch_all('SELECT RequirementText FROM ProjectRequirements WHERE ProjectID = ? ORDER BY RequirementID', [$projectId]);
$skills = fetch_all('SELECT s.SkillName FROM ProjectSkills ps JOIN Skills s ON s.SkillID = ps.SkillID WHERE ps.ProjectID = ?', [$projectId]);
$acceptingProposals = $project['Status'] === 'Open' && $project['ApplyBy'] >= date('Y-m-d');

$proposals = $isOwner ? fetch_all(
    "SELECT pr.ProposalID, pr.Price, pr.DeliveryDays, pr.CoverLetter, pr.Status, pr.SubmittedAt,
            v.FreelancerID, v.FullName, v.Headline, v.Rating, v.ReviewCount
     FROM Proposals pr JOIN vw_FreelancerSummary v ON v.FreelancerID = pr.FreelancerID
     WHERE pr.ProjectID = ? AND pr.Status <> 'Withdrawn'
     ORDER BY CASE pr.Status WHEN 'Accepted' THEN 0 WHEN 'Submitted' THEN 1 ELSE 2 END, pr.SubmittedAt",
    [$projectId]
) : [];
$matches = $isOwner && $project['Status'] === 'Open'
    ? fetch_all('EXEC sp_MatchFreelancers @ProjectID = ?', [$projectId])
    : [];
$myProposal = $user && $user['FreelancerID'] ? fetch_one(
    "SELECT TOP 1 ProposalID, Price, DeliveryDays, Status FROM Proposals
     WHERE ProjectID = ? AND FreelancerID = ? ORDER BY SubmittedAt DESC",
    [$projectId, $user['FreelancerID']]
) : null;

$title = $project['Title'];
require __DIR__ . '/../src/layout/header.php';
?>
<div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
    <div class="space-y-8">
        <div>
            <h1 class="h1"><?= e($project['Title']) ?></h1>
            <p class="muted mt-2 flex flex-wrap items-center gap-2">
                <span>Posted by <?= e($project['ClientName']) ?> on <?= nice_date($project['CreatedAt']) ?></span>
                <?= status_badge($project['Status']) ?>
                <?= $project['IsOverdue'] ? '<span class="badge badge-red">Overdue</span>' : '' ?>
            </p>
        </div>

        <p class="whitespace-pre-line leading-relaxed"><?= e($project['Description']) ?></p>

        <?php if ($requirements): ?>
            <div>
                <h2 class="h2 mb-2">Requirements</h2>
                <ul class="list-disc space-y-1 pl-5 text-sm">
                    <?php foreach ($requirements as $requirement): ?>
                        <li><?= e($requirement['RequirementText']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="flex flex-wrap gap-2">
            <?php foreach ($skills as $skill): ?>
                <span class="chip"><?= e($skill['SkillName']) ?></span>
            <?php endforeach; ?>
        </div>

        <?php if ($project['AssignmentID'] && ($isOwner || $isHired)): ?>
            <section class="card">
                <h2 class="h2 mb-4">The work</h2>
                <dl class="mb-6 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                    <div><dt class="text-steel">Freelancer</dt><dd><a class="btn-link" href="/freelancer.php?id=<?= $project['FreelancerID'] ?>"><?= e($project['FreelancerName']) ?></a></dd></div>
                    <div><dt class="text-steel">Agreed price</dt><dd><?= money($project['AgreedPrice']) ?></dd></div>
                    <div><dt class="text-steel">Started</dt><dd><?= nice_date($project['StartedAt']) ?></dd></div>
                    <div><dt class="text-steel"><?= $project['CompletedAt'] ? 'Completed' : ($project['DeliveredAt'] ? 'Delivered' : 'Due') ?></dt>
                        <dd><?= nice_date($project['CompletedAt'] ?? $project['DeliveredAt'] ?? $project['DueDate']) ?></dd></div>
                </dl>

                <?php if ($isHired && $project['Status'] === 'In Progress'): ?>
                    <form method="post" data-confirm="Mark this work as delivered?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="deliver">
                        <button class="btn">Mark as delivered</button>
                    </form>
                <?php elseif ($isOwner && $project['Status'] === 'Delivered'): ?>
                    <form method="post" data-confirm="Confirm the work is complete? A payment of <?= money($project['AgreedPrice']) ?> will be created.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="complete">
                        <button class="btn">Confirm completion</button>
                    </form>
                <?php elseif (in_array($project['Status'], ['In Progress', 'Delivered'])): ?>
                    <p class="muted">Waiting for the <?= $isOwner ? 'freelancer to deliver' : 'client to confirm' ?>.</p>
                <?php endif; ?>

                <?php
                $payment = job_payment($job);
                $reviews = job_reviews($job);
                $isClient = $isOwner;
                $isDone = $project['Status'] === 'Completed';
                $otherName = $isOwner ? $project['FreelancerName'] : $project['ClientName'];
                require __DIR__ . '/../src/partials/job-panel.php';
                ?>
            </section>
        <?php endif; ?>

        <?php if ($isOwner && $proposals): ?>
            <section>
                <h2 class="h2 mb-4">Proposals (<?= count($proposals) ?>)</h2>
                <div class="space-y-4">
                    <?php foreach ($proposals as $proposal): ?>
                        <div class="card">
                            <div class="flex items-start gap-4">
                                <?= avatar($proposal['FullName']) ?>
                                <div class="min-w-0 flex-1">
                                    <p class="font-medium"><a class="hover:underline" href="/freelancer.php?id=<?= $proposal['FreelancerID'] ?>"><?= e($proposal['FullName']) ?></a> <?= status_badge($proposal['Status']) ?></p>
                                    <p class="muted"><?= e($proposal['Headline']) ?> &middot; <?= rating_text($proposal['Rating'], (int) $proposal['ReviewCount']) ?></p>
                                    <p class="mt-3 text-sm"><?= e($proposal['CoverLetter']) ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-medium"><?= money($proposal['Price']) ?></p>
                                    <p class="muted"><?= $proposal['DeliveryDays'] ?> days</p>
                                </div>
                            </div>
                            <?php if ($proposal['Status'] === 'Submitted' && $project['Status'] === 'Open'): ?>
                                <div class="mt-4 flex justify-end gap-2">
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="decline">
                                        <input type="hidden" name="proposal" value="<?= $proposal['ProposalID'] ?>">
                                        <button class="btn-light">Decline</button>
                                    </form>
                                    <form method="post" data-confirm="Hire <?= e($proposal['FullName']) ?> for <?= money($proposal['Price']) ?>? Other proposals will be declined.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="hire">
                                        <input type="hidden" name="proposal" value="<?= $proposal['ProposalID'] ?>">
                                        <button class="btn">Hire</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <aside class="space-y-6">
        <div class="card">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-steel">Budget</dt><dd class="font-medium"><?= money($project['BudgetMin']) ?>–<?= money($project['BudgetMax']) ?></dd></div>
                <div class="flex justify-between"><dt class="text-steel">Proposals close</dt><dd><?= nice_date($project['ApplyBy']) ?></dd></div>
                <div class="flex justify-between"><dt class="text-steel">Work due</dt><dd><?= nice_date($project['DueDate']) ?></dd></div>
                <div class="flex justify-between"><dt class="text-steel">Proposals</dt><dd><?= $project['ProposalCount'] ?></dd></div>
            </dl>
        </div>

        <?php if ($isOwner && $project['Status'] === 'Open'): ?>
            <form method="post" data-confirm="Cancel this project? Pending proposals will be declined.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cancel">
                <button class="btn-light w-full">Cancel project</button>
            </form>
        <?php endif; ?>

        <?php if ($matches): ?>
            <div class="card">
                <h2 class="mb-1 font-medium">Suggested freelancers</h2>
                <p class="muted mb-4">Ranked by matching skills, then rating.</p>
                <ul class="space-y-3">
                    <?php foreach ($matches as $match): ?>
                        <li class="flex items-center gap-3">
                            <?= avatar($match['FullName'], 'size-8 text-xs') ?>
                            <div class="min-w-0 text-sm">
                                <a class="font-medium hover:underline" href="/freelancer.php?id=<?= $match['FreelancerID'] ?>"><?= e($match['FullName']) ?></a>
                                <p class="text-xs text-steel"><?= $match['MatchingSkills'] ?> of <?= $match['RequiredSkills'] ?> skills<?= $match['Rating'] ? ' &middot; ' . number_format($match['Rating'], 1) . ' ★' : '' ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if (!$isOwner && $myProposal && $myProposal['Status'] !== 'Withdrawn'): ?>
            <div class="card text-sm">
                <p class="mb-1 font-medium">Your proposal <?= status_badge($myProposal['Status']) ?></p>
                <p class="muted"><?= money($myProposal['Price']) ?> in <?= $myProposal['DeliveryDays'] ?> days</p>
                <?php if ($myProposal['Status'] === 'Submitted'): ?>
                    <form method="post" class="mt-3" data-confirm="Withdraw your proposal?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="withdraw">
                        <input type="hidden" name="proposal" value="<?= $myProposal['ProposalID'] ?>">
                        <button class="btn-link">Withdraw</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php elseif (!$isOwner && $acceptingProposals): ?>
            <form method="post" class="card space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="propose">
                <h2 class="font-medium">Send a proposal</h2>
                <?php if (!$user): ?>
                    <a class="btn w-full" href="/login.php?next=<?= urlencode($here) ?>">Log in to apply</a>
                <?php else: ?>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label" for="price">Your price ($)</label>
                            <input class="field" id="price" name="price" type="number" min="1" step="1" required>
                        </div>
                        <div>
                            <label class="label" for="days">Days</label>
                            <input class="field" id="days" name="days" type="number" min="1" max="365" required>
                        </div>
                    </div>
                    <div>
                        <label class="label" for="cover">How would you do it?</label>
                        <textarea class="field" id="cover" name="cover" rows="5" required maxlength="2000"></textarea>
                    </div>
                    <button class="btn w-full">Send proposal</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
