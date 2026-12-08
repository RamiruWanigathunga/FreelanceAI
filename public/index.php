<?php
require __DIR__ . '/../src/bootstrap.php';

$projects = fetch_all(
    "SELECT TOP 4 p.ProjectID, p.Title, p.BudgetMin, p.BudgetMax, p.ApplyBy, c.DisplayName
     FROM Projects p JOIN ClientProfiles c ON c.ClientID = p.ClientID
     WHERE p.Status = 'Open' AND p.ApplyBy >= CAST(GETDATE() AS DATE)
     ORDER BY p.CreatedAt DESC"
);
$services = fetch_all(
    "SELECT TOP 4 s.ServiceID, s.Title, s.Price, s.DeliveryDays, v.FullName, v.Rating, v.ReviewCount
     FROM Services s JOIN vw_FreelancerSummary v ON v.FreelancerID = s.FreelancerID
     WHERE s.IsActive = 1 AND v.AccountStatus = 'Active'
     ORDER BY v.Rating DESC"
);
$categories = fetch_all('SELECT CategoryID, CategoryName FROM ServiceCategories WHERE IsActive = 1 ORDER BY CategoryName');
$stats = fetch_one(
    "SELECT
        (SELECT COUNT(*) FROM Users WHERE AccountStatus = 'Active') AS ActiveUsers,
        (SELECT COUNT(*) FROM Assignments WHERE CompletedAt IS NOT NULL)
            + (SELECT COUNT(*) FROM ServiceOrders WHERE Status = 'Completed') AS CompletedWorks,
        (SELECT COUNT(*) FROM Services s
         JOIN FreelancerProfiles f ON f.FreelancerID = s.FreelancerID
         JOIN Users u ON u.UserID = f.UserID
         WHERE s.IsActive = 1 AND u.AccountStatus = 'Active') AS ActiveServices"
);

require __DIR__ . '/../src/layout/header.php';

$pastels = ['pastel-yellow', 'pastel-rose', 'pastel-teal', 'pastel-coral'];
?>
<section class="py-16 text-center sm:py-24">
    <h1 class="display mx-auto max-w-5xl">
        Hire people who build with AI.<br>
        Or be one.
    </h1>
    <form action="/services.php" class="mx-auto mt-10 flex max-w-xl gap-2">
        <label class="sr-only" for="q">Search services</label>
        <input class="field" id="q" name="q" type="search" placeholder="Chatbot, OCR, forecasting...">
        <?= search_button('Search', 'btn size-11 shrink-0 px-0') ?>
    </form>
    <div class="mx-auto mt-6 flex max-w-3xl flex-wrap justify-center gap-2" aria-label="Browse AI service categories">
        <?php foreach ($categories as $category): ?>
            <a class="chip" href="/services.php?category=<?= $category['CategoryID'] ?>"><?= e($category['CategoryName']) ?></a>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-8">
    <div class="mb-6 flex items-baseline justify-between">
        <h2 class="h2">Top rated services</h2>
        <a class="btn-link" href="/services.php">See all</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($services as $i => $service): ?>
            <a class="card-pastel <?= $pastels[$i % 4] ?> flex min-h-56 flex-col" href="/service.php?id=<?= $service['ServiceID'] ?>">
                <p class="text-lg leading-snug font-medium"><?= e($service['Title']) ?></p>
                <p class="mt-2 text-sm text-slate"><?= e($service['FullName']) ?></p>
                <p class="mt-auto flex justify-between pt-6 text-sm">
                    <span class="text-slate"><?= rating_text($service['Rating'], (int) $service['ReviewCount']) ?></span>
                    <span class="font-medium"><?= money($service['Price']) ?></span>
                </p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="mt-16" aria-label="Platform at a glance">
    <div class="mb-6 flex items-baseline justify-between">
        <h2 class="h2">Platform overview</h2>
    </div>
    <dl class="grid gap-8 rounded-[var(--radius-feature)] bg-surface px-8 py-10 text-center sm:grid-cols-3 sm:px-12 sm:py-12">
        <div>
            <dd class="text-5xl leading-[1.1] font-medium tracking-[-1.5px] text-ink sm:text-[64px]"><?= (int) $stats['ActiveUsers'] ?></dd>
            <dt class="mt-2 text-sm text-steel">Active users</dt>
        </div>
        <div>
            <dd class="text-5xl leading-[1.1] font-medium tracking-[-1.5px] text-ink sm:text-[64px]"><?= (int) $stats['CompletedWorks'] ?></dd>
            <dt class="mt-2 text-sm text-steel">Completed works</dt>
        </div>
        <div>
            <dd class="text-5xl leading-[1.1] font-medium tracking-[-1.5px] text-ink sm:text-[64px]"><?= (int) $stats['ActiveServices'] ?></dd>
            <dt class="mt-2 text-sm text-steel">AI services</dt>
        </div>
    </dl>
</section>

<section class="mt-16">
    <div class="mb-6 flex items-baseline justify-between">
        <h2 class="h2">New projects</h2>
        <a class="btn-link" href="/projects.php">See all</a>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <?php foreach ($projects as $project): ?>
            <a class="card-link" href="/project.php?id=<?= $project['ProjectID'] ?>">
                <p class="font-medium"><?= e($project['Title']) ?></p>
                <p class="muted mt-1"><?= e($project['DisplayName']) ?> &middot; <?= money($project['BudgetMin']) ?>–<?= money($project['BudgetMax']) ?> &middot; apply by <?= nice_date($project['ApplyBy']) ?></p>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php
$team = [
    ['name' => 'Ramiru Wanigathunga', 'image' => 'pic-1.png'],
    ['name' => 'Nishith Siribaddana', 'image' => 'pic-2.png'],
    ['name' => 'Roshith Nanayakkara', 'image' => 'pic-3.png'],
    ['name' => 'Arosh Gunasiri', 'image' => 'pic-4.png'],
    ['name' => 'Hiruka Ramanayaka', 'image' => 'pic-5.png'],
    ['name' => 'Didulanga Weerarathna', 'image' => 'pic-6.png'],
];
?>
<section id="team" class="mt-16 pb-4">
    <div class="mx-auto mb-12 max-w-2xl text-center">
        <h2 class="text-3xl leading-[1.15] font-medium tracking-[-0.5px] text-ink sm:text-5xl sm:tracking-[-1px]">
            Our team.
        </h2>
        <p class="mt-3 text-base leading-[1.5] font-normal text-steel sm:text-lg">
            We're the team behind FreelanceAI, a platform we built to help clients hire AI freelancers for custom projects and ready-made services.
        </p>
    </div>

    <div class="grid grid-cols-1 justify-items-center gap-8 sm:grid-cols-2 md:grid-cols-3">
        <?php foreach ($team as $member): ?>
            <div class="flex w-full max-w-[280px] flex-col items-center text-center">
                <div class="mb-4 aspect-[3/4] w-full overflow-hidden bg-surface">
                    <img src="/assets/team/<?= e($member['image']) ?>"
                         alt="<?= e($member['name']) ?>"
                         class="h-full w-full object-cover">
                </div>
                <h3 class="text-lg leading-[1.4] font-medium text-ink">
                    <?= e($member['name']) ?>
                </h3>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
