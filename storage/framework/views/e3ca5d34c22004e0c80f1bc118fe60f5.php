<?php $__env->startSection('title', 'My Children'); ?>

<?php $__env->startSection('content'); ?>
<div class="row">
    <div>
        <h1>My Children</h1>
        <p class="sub">Profiles follow the JKM BPPOKU (Pindaan 2019) Bahagian A format.</p>
    </div>
    <a class="btn" href="<?php echo e(route('children.create')); ?>">+ Add child profile</a>
</div>

<div class="card">
    <?php if($children->isEmpty()): ?>
        <p class="sub" style="margin:0">No child profiles yet.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Name</th><th>IC / MyKid No.</th><th>Date of birth</th><th>Gender</th><th>Relationship</th><th></th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $children; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $child): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><b><?php echo e($child->childName); ?></b></td>
                    <td><?php echo e($child->ic); ?></td>
                    <td><?php echo e($child->dateOfBirth->format('d M Y')); ?></td>
                    <td><?php echo e($child->gender); ?></td>
                    <td><?php echo e($child->relationship); ?></td>
                    <td style="white-space:nowrap">
                        <a href="<?php echo e(route('children.edit', $child->childID)); ?>">Edit</a>
                        <form method="POST" action="<?php echo e(route('children.destroy', $child->childID)); ?>" style="display:inline;margin-left:12px"
                              onsubmit="return confirm('Delete this child profile? This cannot be undone.');">
                            <?php echo csrf_field(); ?>
                            <?php echo method_field('DELETE'); ?>
                            <button type="submit" class="linkbtn danger">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/children/index.blade.php ENDPATH**/ ?>