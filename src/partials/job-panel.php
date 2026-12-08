<?php
// Shared payment, review, and complaint block we reuse on both project.php and order.php.
$alreadyReviewed = in_array(user_id(), array_column($reviews, 'ReviewerID'));
$jobQuery = isset($job['assignment']) ? 'assignment=' . $job['assignment'] : 'order=' . $job['order'];
?>
<div class="space-y-6">
    <?php if ($payment): ?>
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-sm font-medium">Payment <?= status_badge($payment['Status']) ?></p>
                <p class="muted"><?= money($payment['Amount']) ?><?= $payment['PaidAt'] ? ' paid on ' . nice_date($payment['PaidAt']) : ', ' . money($payment['Outstanding']) . ' outstanding' ?></p>
            </div>
            <?php if ($isClient && $payment['Status'] === 'Pending'): ?>
                <form method="post" data-confirm="Record a payment of <?= money($payment['Amount']) ?>? This is a simulated payment.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="pay">
                    <button class="btn">Pay <?= money($payment['Amount']) ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php foreach ($reviews as $review): ?>
        <div class="border-t border-hairline-soft pt-4">
            <p class="text-sm"><span class="font-medium"><?= e($review['FullName']) ?></span> <span class="stars"><?= str_repeat('★', (int) $review['Rating']) ?></span></p>
            <?php if ($review['Comment']): ?>
                <p class="muted mt-1"><?= e($review['Comment']) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($isDone && !$alreadyReviewed): ?>
        <form method="post" class="space-y-3 border-t border-hairline-soft pt-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="review">
            <fieldset>
                <legend class="label">Rate <?= e($otherName) ?></legend>
                <div class="flex gap-2">
                    <?php for ($i = 1; $i <= 5; $i++): ?>
                        <label class="chip cursor-pointer">
                            <input type="radio" class="sr-only" name="rating" value="<?= $i ?>" required> <?= $i ?> ★
                        </label>
                    <?php endfor; ?>
                </div>
            </fieldset>
            <label class="sr-only" for="comment">Comment</label>
            <textarea class="field" id="comment" name="comment" rows="2" placeholder="A few words (optional)"></textarea>
            <button class="btn-light">Post review</button>
        </form>
    <?php endif; ?>

    <p class="text-right"><a class="btn-link text-steel" href="/complaint.php?<?= $jobQuery ?>">Report a problem</a></p>
</div>
