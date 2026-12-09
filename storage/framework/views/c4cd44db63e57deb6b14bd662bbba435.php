<?php $__env->startSection('title', $child->childName); ?>

<?php $__env->startSection('content'); ?>
<p><a href="<?php echo e(route('children.index')); ?>">&larr; My Children</a></p>
<div class="card">
    <div class="row">
        <h1><?php echo e($child->childName); ?></h1>
        <a class="btn sec" href="<?php echo e(route('children.edit', $child->childID)); ?>">Edit</a>
    </div>
    <table style="margin-top:12px">
        <tr><th style="width:35%">IC / MyKid number</th><td><?php echo e($child->ic); ?></td></tr>
        <tr><th>Date of birth</th><td><?php echo e($child->dateOfBirth->format('d M Y')); ?> (<?php echo e($child->getAgeInMonths()); ?> months)</td></tr>
        <tr><th>Gender</th><td><?php echo e($child->gender); ?></td></tr>
        <tr><th>Home address</th><td><?php echo e($child->address); ?></td></tr>
        <tr><th>Your relationship</th><td><?php echo e($child->relationship); ?></td></tr>
    </table>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/children/show.blade.php ENDPATH**/ ?>