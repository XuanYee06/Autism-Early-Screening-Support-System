<?php $__env->startSection('title', 'Screening result'); ?>

<?php $__env->startSection('content'); ?>
<?php ($labels = ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk']); ?>
<h1>Screening result</h1>
<p class="sub">For <?php echo e($child->childName); ?> &middot; <?php echo e($test->dateTaken->format('d M Y')); ?></p>

<div class="card">
    <div style="display:flex;align-items:baseline;gap:12px">
        <span class="score"><?php echo e($test->totalScore); ?></span><span class="sub" style="margin:0">out of 20</span>
        <span class="badge risk-<?php echo e(strtolower($result->riskLevel)); ?>"><?php echo e($labels[$result->riskLevel]); ?></span>
    </div>

    <h2 style="margin-top:16px">Recommended next steps</h2>
    <p><?php echo e($result->communicationSummary); ?></p>

    <?php if($reminderError): ?>
        <div class="alert e" role="alert"><?php echo e($reminderError); ?></div>
    <?php elseif($result->needsReminder() && $result->followUpCount > 0): ?>
        <div class="alert ok" role="status">A follow-up reminder has been created for you.</div>
    <?php endif; ?>

    <a class="btn" style="margin-top:14px" href="<?php echo e(route('screening.index')); ?>">Back to screening</a>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/screening/result.blade.php ENDPATH**/ ?>