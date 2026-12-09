<?php $__env->startSection('title', 'Communication board'); ?>

<?php $__env->startSection('content'); ?>
<h1>Communication board</h1>
<p class="sub">Choose the child who will use the picture board.</p>

<div class="card">
    <h2>My children</h2>
    <table style="margin-top:8px">
        <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
        <tbody>
        <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <tr>
                <td><b><?php echo e($child->childName); ?></b></td>
                <td><?php echo e($child->getAgeInMonths()); ?> months</td>
                <td style="text-align:right;white-space:nowrap">
                    <a class="btn sm sec" href="<?php echo e(route('communication.history', $child->childID)); ?>">View history</a>
                    <a class="btn sm" href="<?php echo e(route('communication.board', $child->childID)); ?>">Open board</a>
                </td>
            </tr>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <p class="disc">The communication board is a support tool for everyday communication and does not replace professional therapy.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/communication/children.blade.php ENDPATH**/ ?>