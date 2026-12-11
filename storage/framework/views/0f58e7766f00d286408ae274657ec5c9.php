

<?php $__env->startSection('title', 'View Profile'); ?>

<?php $__env->startSection('content'); ?>
<div class="row">
    <div>
        <h1>View Profile</h1>
        <p class="sub">Your account details and your children.</p>
    </div>
    <a class="btn" href="<?php echo e(route('profile.edit')); ?>">Edit profile</a>
</div>

<div class="card">
    <table>
        <tr><th style="width:35%">User ID</th><td><?php echo e($user->userID); ?></td></tr>
        <tr><th>First name</th><td><?php echo e($user->PFName); ?></td></tr>
        <tr><th>Last name</th><td><?php echo e($user->PLName); ?></td></tr>
        <tr><th>Email</th><td><?php echo e($user->email); ?></td></tr>
        <tr><th>Phone number</th><td><?php echo e($user->phoneNo ?: 'Not provided yet'); ?></td></tr>
        <tr><th>Street</th><td><?php echo e($user->street ?: 'Not provided yet'); ?></td></tr>
        <tr><th>City</th><td><?php echo e($user->city ?: 'Not provided yet'); ?></td></tr>
        <tr><th>Postcode</th><td><?php echo e($user->postcode ?: 'Not provided yet'); ?></td></tr>
    </table>
    <?php if($user->getFullAddress() === null): ?>
        <p class="hint">Please add your address with Edit profile. It is needed before you can add a child, because each child's home address is copied from it.</p>
    <?php endif; ?>
</div>

<h2 style="margin:26px 0 10px">My children</h2>
<div class="card">
    <?php if($children->isEmpty()): ?>
        <p class="sub" style="margin:0">No child profiles yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Name</th><th>IC / MyKid No.</th><th>Date of birth</th><th>Relationship</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><a href="<?php echo e(route('children.show', $child->childID)); ?>"><b><?php echo e($child->Cname); ?></b></a></td>
                    <td><?php echo e($child->childIC); ?></td>
                    <td><?php echo e($child->DOB->format('d M Y')); ?></td>
                    <td><?php echo e($child->relationship); ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/profile/show.blade.php ENDPATH**/ ?>