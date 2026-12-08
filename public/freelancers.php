<?php
require __DIR__ . '/../src/bootstrap.php';

$search = input('q');
$skillId = int_input('skill');

$sorts = [
    'rating' => 'Rating DESC, ReviewCount DESC',
    'jobs' => 'CompletedJobs DESC',
];
$sort = array_key_exists(input('sort'), $sorts) ? input('sort') : 'rating';

$where = ["v.AccountStatus = 'Active'"];
$params = [];

if ($search !== '') {
    $where[] = '(v.FullName LIKE ? OR v.Headline LIKE ?)';
    array_push($params, "%$search%", "%$search%");
}
if ($skillId) {
    $where[] = 'EXISTS (SELECT 1 FROM FreelancerSkills fs WHERE fs.FreelancerID = v.FreelancerID AND fs.SkillID = ?)';
    $params[] = $skillId;
}

$freelancers = fetch_all(
    'SELECT v.*,
            (SELECT STRING_AGG(s.SkillName, \'|\') FROM FreelancerSkills fs JOIN Skills s ON s.SkillID = fs.SkillID
              WHERE fs.FreelancerID = v.FreelancerID) AS Skills
     FROM vw_FreelancerSummary v
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ' . $sorts[$sort],
    $params
);
$skills = fetch_all('SELECT SkillID, SkillName FROM Skills WHERE IsActive = 1 ORDER BY SkillName');

$title = 'Talent';
require __DIR__ . '/../src/layout/header.php';
?>
<h1 class="h1 mb-6">Talent</h1>

<form class="mb-8 flex flex-wrap gap-3">
    <label class="sr-only" for="q">Name or headline</label>
    <input class="search w-64" id="q" name="q" type="search" placeholder="Name or headline" value="<?= e($search) ?>">
    <label class="sr-only" for="skill">Skill</label>
    <select class="filter" id="skill" name="skill">
        <option value="">Any skill</option>
        <?php foreach ($skills as $skill): ?>
            <option value="<?= $skill['SkillID'] ?>" <?= $skillId === (int) $skill['SkillID'] ? 'selected' : '' ?>><?= e($skill['SkillName']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="sort">Sort</label>
    <select class="filter" id="sort" name="sort">
        <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Best rated</option>
        <option value="jobs" <?= $sort === 'jobs' ? 'selected' : '' ?>>Most jobs done</option>
    </select>
    <?= search_button('Filter talent') ?>
</form>

<?php if (!$freelancers): ?>
    <p class="muted">Nobody matches that yet.</p>
<?php endif; ?>

<div class="grid gap-4 sm:grid-cols-2">
    <?php foreach ($freelancers as $freelancer): ?>
        <a class="card-link flex gap-4" href="/freelancer.php?id=<?= $freelancer['FreelancerID'] ?>">
            <?= avatar($freelancer['FullName'], 'size-12') ?>
            <div class="min-w-0">
                <p class="font-medium text-ink"><?= e($freelancer['FullName']) ?></p>
                <p class="muted"><?= e($freelancer['Headline']) ?></p>
                <p class="mt-1 text-xs text-steel"><?= rating_text($freelancer['Rating'], (int) $freelancer['ReviewCount']) ?> &middot; <?= $freelancer['CompletedJobs'] ?> jobs</p>
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <?php foreach (array_filter(explode('|', (string) $freelancer['Skills'])) as $skill): ?>
                        <span class="chip"><?= e($skill) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
