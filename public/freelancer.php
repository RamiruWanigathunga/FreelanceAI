<?php
// Public freelancer profile. We filter reviews so we only show feedback they got as a freelancer.
require __DIR__ . '/../src/bootstrap.php';

$freelancerId = int_input('id');
$freelancer = fetch_one(
    'SELECT v.*, f.Bio, f.PortfolioUrl, u.Email
     FROM vw_FreelancerSummary v
     JOIN FreelancerProfiles f ON f.FreelancerID = v.FreelancerID
     JOIN Users u ON u.UserID = v.UserID
     WHERE v.FreelancerID = ?',
    [$freelancerId]
) ?? not_found();

if ($freelancer['AccountStatus'] !== 'Active' && !(current_user()['IsAdmin'] ?? false)) {
    not_found();
}

$skills = fetch_all('SELECT s.SkillName FROM FreelancerSkills fs JOIN Skills s ON s.SkillID = fs.SkillID WHERE fs.FreelancerID = ?', [$freelancerId]);
$services = fetch_all('SELECT ServiceID, Title, Price, DeliveryDays FROM Services WHERE FreelancerID = ? AND IsActive = 1', [$freelancerId]);

$reviews = fetch_all(
    'SELECT r.Rating, r.Comment, r.CreatedAt, u.FullName, COALESCE(p.Title, o.TitleAtOrder) AS JobTitle
     FROM Reviews r
     JOIN Users u ON u.UserID = r.ReviewerID
     LEFT JOIN Assignments a ON a.AssignmentID = r.AssignmentID
     LEFT JOIN Projects p ON p.ProjectID = a.ProjectID
     LEFT JOIN Proposals pr ON pr.ProposalID = a.ProposalID
     LEFT JOIN ServiceOrders o ON o.OrderID = r.OrderID
     LEFT JOIN Services s ON s.ServiceID = o.ServiceID
     WHERE r.RevieweeID = ? AND COALESCE(pr.FreelancerID, s.FreelancerID) = ?
     ORDER BY r.CreatedAt DESC',
    [$freelancer['UserID'], $freelancerId]
);

$title = $freelancer['FullName'];
require __DIR__ . '/../src/layout/header.php';
?>
<div class="grid gap-10 lg:grid-cols-[1fr_18rem]">
    <div class="space-y-8">
        <div class="flex items-center gap-5">
            <?= avatar($freelancer['FullName'], 'size-16 text-xl') ?>
            <div>
                <h1 class="h1"><?= e($freelancer['FullName']) ?></h1>
                <p class="text-slate"><?= e($freelancer['Headline']) ?></p>
            </div>
        </div>

        <p class="whitespace-pre-line leading-relaxed"><?= e($freelancer['Bio']) ?></p>

        <div class="flex flex-wrap gap-2">
            <?php foreach ($skills as $skill): ?>
                <span class="chip"><?= e($skill['SkillName']) ?></span>
            <?php endforeach; ?>
        </div>

        <?php if ($services): ?>
            <section>
                <h2 class="h2 mb-3">Services</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <?php foreach ($services as $service): ?>
                        <a class="card-link" href="/service.php?id=<?= $service['ServiceID'] ?>">
                            <p class="font-medium"><?= e($service['Title']) ?></p>
                            <p class="muted mt-2"><?= money($service['Price']) ?> &middot; <?= $service['DeliveryDays'] ?> days</p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section>
            <h2 class="h2 mb-3">Reviews</h2>
            <?php if (!$reviews): ?><p class="muted">No reviews yet.</p><?php endif; ?>
            <?php foreach ($reviews as $review): ?>
                <div class="border-t border-hairline-soft py-4">
                    <p class="text-sm"><span class="stars"><?= str_repeat('★', (int) $review['Rating']) ?></span> <span class="font-medium"><?= e($review['JobTitle']) ?></span></p>
                    <?php if ($review['Comment']): ?><p class="mt-1 text-sm">"<?= e($review['Comment']) ?>"</p><?php endif; ?>
                    <p class="mt-1 text-xs text-muted"><?= e($review['FullName']) ?> &middot; <?= nice_date($review['CreatedAt']) ?></p>
                </div>
            <?php endforeach; ?>
        </section>
    </div>

    <aside class="space-y-4">
        <dl class="card grid grid-cols-2 gap-4 text-sm">
            <div><dt class="text-steel">Rating</dt><dd class="text-lg font-medium"><?= $freelancer['Rating'] ? number_format($freelancer['Rating'], 1) . ' ★' : '–' ?></dd></div>
            <div><dt class="text-steel">Reviews</dt><dd class="text-lg font-medium"><?= $freelancer['ReviewCount'] ?></dd></div>
            <div><dt class="text-steel">Jobs done</dt><dd class="text-lg font-medium"><?= $freelancer['CompletedJobs'] ?></dd></div>
            <div><dt class="text-steel">Skills</dt><dd class="text-lg font-medium"><?= $freelancer['SkillCount'] ?></dd></div>
        </dl>
        <?php if (current_user()): ?>
            <a class="btn w-full" href="mailto:<?= e($freelancer['Email']) ?>">Email <?= e(explode(' ', $freelancer['FullName'])[0]) ?></a>
        <?php endif; ?>
        <?php if ($freelancer['PortfolioUrl']): ?>
            <a class="btn-light w-full" href="<?= e($freelancer['PortfolioUrl']) ?>" rel="noopener nofollow" target="_blank">Portfolio</a>
        <?php endif; ?>
    </aside>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
