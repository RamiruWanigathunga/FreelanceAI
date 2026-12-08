<?php
require __DIR__ . '/../src/bootstrap.php';

$search = input('q');
$skillId = int_input('skill');
$maxBudget = int_input('budget');

$sorts = [
    'new' => 'p.CreatedAt DESC',
    'budget' => 'p.BudgetMax DESC',
    'deadline' => 'p.ApplyBy ASC',
];
$sort = array_key_exists(input('sort'), $sorts) ? input('sort') : 'new';

$where = ["p.Status = 'Open'", 'p.ApplyBy >= CAST(GETDATE() AS DATE)'];
$params = [];

if ($search !== '') {
    $where[] = '(p.Title LIKE ? OR p.Description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($skillId) {
    $where[] = 'EXISTS (SELECT 1 FROM ProjectSkills ps WHERE ps.ProjectID = p.ProjectID AND ps.SkillID = ?)';
    $params[] = $skillId;
}
if ($maxBudget) {
    $where[] = 'p.BudgetMin <= ?';
    $params[] = $maxBudget;
}

$projects = fetch_all(
    'SELECT p.ProjectID, p.Title, p.Description, p.BudgetMin, p.BudgetMax, p.ApplyBy, c.DisplayName,
            (SELECT STRING_AGG(s.SkillName, \'|\') FROM ProjectSkills ps JOIN Skills s ON s.SkillID = ps.SkillID
              WHERE ps.ProjectID = p.ProjectID) AS Skills,
            (SELECT COUNT(*) FROM Proposals pr WHERE pr.ProjectID = p.ProjectID AND pr.Status = \'Submitted\') AS ProposalCount
     FROM Projects p
     JOIN ClientProfiles c ON c.ClientID = p.ClientID
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY ' . $sorts[$sort],
    $params
);
$skills = fetch_all('SELECT SkillID, SkillName FROM Skills WHERE IsActive = 1 ORDER BY SkillName');

$title = 'Find work';
require __DIR__ . '/../src/layout/header.php';
?>
<h1 class="h1 mb-6">Find work</h1>

<form class="mb-8 flex flex-wrap gap-3">
    <label class="sr-only" for="q">Keyword</label>
    <input class="search w-64" id="q" name="q" type="search" placeholder="Keyword" value="<?= e($search) ?>">
    <label class="sr-only" for="skill">Skill</label>
    <select class="filter" id="skill" name="skill">
        <option value="">Any skill</option>
        <?php foreach ($skills as $skill): ?>
            <option value="<?= $skill['SkillID'] ?>" <?= $skillId === (int) $skill['SkillID'] ? 'selected' : '' ?>><?= e($skill['SkillName']) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="budget">Budget</label>
    <select class="filter" id="budget" name="budget">
        <option value="">Any budget</option>
        <?php foreach ([1000, 2000, 5000] as $amount): ?>
            <option value="<?= $amount ?>" <?= $maxBudget === $amount ? 'selected' : '' ?>>Starts under <?= money($amount) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="sr-only" for="sort">Sort</label>
    <select class="filter" id="sort" name="sort">
        <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Newest</option>
        <option value="budget" <?= $sort === 'budget' ? 'selected' : '' ?>>Highest budget</option>
        <option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Closing soon</option>
    </select>
    <?= search_button('Filter projects') ?>
</form>

<?php if (!$projects): ?>
    <p class="muted">No open projects match that. Try fewer filters.</p>
<?php endif; ?>

<div class="space-y-4">
    <?php foreach ($projects as $project): ?>
        <a class="card-link" href="/project.php?id=<?= $project['ProjectID'] ?>">
            <div class="flex items-start justify-between gap-6">
                <p class="font-medium text-ink"><?= e($project['Title']) ?></p>
                <p class="shrink-0 font-medium"><?= money($project['BudgetMin']) ?>–<?= money($project['BudgetMax']) ?></p>
            </div>
            <p class="muted mt-1 line-clamp-2"><?= e($project['Description']) ?></p>
            <div class="mt-3 flex flex-wrap items-center gap-2">
                <?php foreach (explode('|', (string) $project['Skills']) as $skill): ?>
                    <span class="chip"><?= e($skill) ?></span>
                <?php endforeach; ?>
                <span class="ml-auto text-xs text-steel"><?= e($project['DisplayName']) ?> &middot; <?= $project['ProposalCount'] ?> proposals &middot; closes <?= nice_date($project['ApplyBy']) ?></span>
            </div>
        </a>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
