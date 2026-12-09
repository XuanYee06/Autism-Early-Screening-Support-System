<?php $__env->startSection('title', 'Notifications'); ?>
<?php $__env->startSection('main_class', 'narrow wide'); ?>

<?php $__env->startSection('content'); ?>
<?php if($errors->has('notification')): ?>
    <div class="alert e" role="alert"><?php echo e($errors->first('notification')); ?></div>
<?php endif; ?>
<h1 style="text-align:center">Notifications</h1>
<p class="sub" style="text-align:center">Reminders about your child's screening results.</p>

<?php $__empty_1 = true; $__currentLoopData = $notifications; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
    <div class="card note <?php echo e($n->getIsRead() ? '' : 'unread'); ?>">
        <div class="row">
            <b><?php if (! ($n->getIsRead())): ?><span class="dot"></span><?php endif; ?> Screening reminder</b>
            <?php if (! ($n->getIsRead())): ?><span class="badge new">New</span><?php endif; ?>
        </div>
        <p style="margin:8px 0"><?php echo e($n->getMessage()); ?></p>
        <div class="row">
            <span class="hint" style="margin:0"><?php echo e($n->createdDate->format('d M Y, h:i A')); ?></span>
            <div style="display:flex;align-items:center;gap:14px">
                <?php if($n->getIsRead()): ?>
                    <span class="hint" style="margin:0"><b>Read</b></span>
                <?php else: ?>
                    <form method="POST" action="<?php echo e(route('notifications.read', $n->getNotificationID())); ?>">
                        <?php echo csrf_field(); ?>
                        <?php echo method_field('PATCH'); ?>
                        <button class="btn sm sec" type="submit">Mark as read</button>
                    </form>
                <?php endif; ?>
                <form method="POST" action="<?php echo e(route('notifications.destroy', $n->getNotificationID())); ?>"
                      onsubmit="return confirm('Delete this notification? This cannot be undone.');">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                    <button type="submit" class="linkbtn danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
    <div class="card"><p class="sub" style="margin:0">No notifications are available.</p></div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/notifications/index.blade.php ENDPATH**/ ?>