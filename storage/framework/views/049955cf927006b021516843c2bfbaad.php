<?php $__env->startSection('title', 'M-CHAT-R screening'); ?>

<?php $__env->startSection('content'); ?>
<h1>M-CHAT-R screening</h1>
<p class="sub">Choose the child you want to screen. The test is for children aged <?php echo e($minAge); ?> to <?php echo e($maxAge); ?> months.</p>

<div class="card">
    <h2>My children</h2>
    <table style="margin-top:8px">
        <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
        <tbody>
        <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($age = $child->getAgeInMonths()); ?>
            <tr>
                <td><b><?php echo e($child->childName); ?></b></td>
                <td>
                    <?php echo e($age); ?> months
                    <?php if($age < $minAge || $age > $maxAge): ?>
                        <div class="hint">Outside the <?php echo e($minAge); ?> to <?php echo e($maxAge); ?> month range</div>
                    <?php endif; ?>
                </td>
                <td style="text-align:right"><a class="btn sm" href="<?php echo e(route('screening.start', $child->childID)); ?>">Start test</a></td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/screening/children.blade.php ENDPATH**/ ?>