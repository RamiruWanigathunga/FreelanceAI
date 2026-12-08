<?php
// New project form. We check budget and date order here first, then call sp_CreateProject to save everything.
require __DIR__ . '/../src/bootstrap.php';

require_client();
$user = current_user();
$error = null;

if (is_post()) {
    $skillIds = array_map('intval', (array) ($_POST['skills'] ?? []));

    if ((float) input('budget_min') > (float) input('budget_max')) {
        $error = 'The lowest budget cannot be more than the highest.';
    } elseif (input('apply_by') > input('due_date')) {
        $error = 'Proposals need to close before the work is due.';
    }

    if (!$error) {
        try {
            $projectId = fetch_value(
                'EXEC sp_CreateProject @UserID = ?, @Title = ?, @Description = ?, @BudgetMin = ?, @BudgetMax = ?,
                      @ApplyBy = ?, @DueDate = ?, @Requirements = ?, @SkillIDs = ?',
                [
                    $user['UserID'], input('title'), input('description'),
                    (float) input('budget_min'), (float) input('budget_max'),
                    input('apply_by'), input('due_date'),
                    input('requirements'), implode(',', $skillIds),
                ]
            );
            flash('Project posted. Proposals will show up here.');
            redirect('/project.php?id=' . $projectId);
        } catch (PDOException $e) {
            $error = db_error_message($e);
        }
    }
}

$skills = fetch_all('SELECT SkillID, SkillName FROM Skills WHERE IsActive = 1 ORDER BY SkillName');
$picked = array_map('intval', (array) ($_POST['skills'] ?? []));

$title = 'Post a project';
require __DIR__ . '/../src/layout/header.php';
?>
<div class="mx-auto max-w-2xl">
    <h1 class="h1 mb-6">Post a project</h1>

    <?php if ($error): ?>
        <p class="flash flash-error"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" class="space-y-5">
        <?= csrf_field() ?>
        <div>
            <label class="label" for="title">Title</label>
            <input class="field" id="title" name="title" required maxlength="150" value="<?= e(input('title')) ?>">
        </div>
        <div>
            <label class="label" for="description">What do you need?</label>
            <textarea class="field" id="description" name="description" rows="5" required maxlength="4000"><?= e(input('description')) ?></textarea>
        </div>
        <div>
            <label class="label" for="requirements">Requirements</label>
            <span class="hint" id="req-hint">One per line</span>
            <textarea class="field" id="requirements" name="requirements" rows="4" aria-describedby="req-hint"><?= e(input('requirements')) ?></textarea>
        </div>
        <fieldset>
            <legend class="label">Skills needed</legend>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($skills as $skill): ?>
                    <label class="chip cursor-pointer">
                        <input type="checkbox" class="sr-only" name="skills[]" value="<?= $skill['SkillID'] ?>" <?= in_array((int) $skill['SkillID'], $picked) ? 'checked' : '' ?>>
                        <?= e($skill['SkillName']) ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="label" for="budget_min">Budget from ($)</label>
                <input class="field" id="budget_min" name="budget_min" type="number" min="1" required value="<?= e(input('budget_min')) ?>">
            </div>
            <div>
                <label class="label" for="budget_max">Budget to ($)</label>
                <input class="field" id="budget_max" name="budget_max" type="number" min="1" required value="<?= e(input('budget_max')) ?>">
            </div>
            <div>
                <label class="label" for="apply_by">Proposals close</label>
                <input class="field" id="apply_by" name="apply_by" type="date" min="<?= date('Y-m-d') ?>" required value="<?= e(input('apply_by')) ?>">
            </div>
            <div>
                <label class="label" for="due_date">Work due</label>
                <input class="field" id="due_date" name="due_date" type="date" min="<?= date('Y-m-d') ?>" required value="<?= e(input('due_date')) ?>">
            </div>
        </div>
        <button class="btn">Post project</button>
    </form>
</div>
<?php require __DIR__ . '/../src/layout/footer.php'; ?>
