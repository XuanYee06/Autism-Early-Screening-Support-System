<?php $__env->startSection('title', 'Parent Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<h1>Welcome, <?php echo e($authUser->fullName); ?></h1>
<p class="sub">Your children and what you can do next.</p>

<?php if(($unreadCount ?? 0) > 0): ?>
    
    <div class="banner" role="status">
        <span>You have <b><?php echo e($unreadCount); ?></b> new screening <?php echo e($unreadCount === 1 ? 'reminder' : 'reminders'); ?>.</span>
        <a class="btn sm" href="<?php echo e(route('notifications.index')); ?>">View</a>
    </div>
<?php endif; ?>

<div class="card">
    <div class="row">
        <h2>My children</h2>
        <a class="btn" href="<?php echo e(route('children.create')); ?>">+ Add child profile</a>
    </div>

    <?php if($children->isEmpty()): ?>
        <p class="sub" style="margin-top:12px">You have not added a child yet. Add a profile before starting the M-CHAT-R screening.</p>
    <?php else: ?>
        <table style="margin-top:12px">
            <thead><tr><th>Child</th><th>Age</th><th></th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><b><?php echo e($child->childName); ?></b></td>
                    <td><?php echo e($child->getAgeInMonths()); ?> months</td>
                    <td style="text-align:right;white-space:nowrap">
                        <a href="<?php echo e(route('children.show', $child->childID)); ?>">View profile</a>
                        &nbsp;&middot;&nbsp; <a href="<?php echo e(route('screening.start', $child->childID)); ?>">M-CHAT-R test</a>
                        &nbsp;&middot;&nbsp; <a href="<?php echo e(route('communication.board', $child->childID)); ?>">AAC board</a>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="disc">M-CHAT-R results are early screening information only and are not a medical diagnosis.</p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/parent/dashboard.blade.php ENDPATH**/ ?>