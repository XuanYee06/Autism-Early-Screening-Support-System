<?php ($editing = $child !== null); ?>
<?php $__env->startSection('title', $editing ? 'Edit child profile' : 'Add child profile'); ?>

<?php $__env->startSection('content'); ?>
<p><a href="<?php echo e(route('children.index')); ?>">&larr; My Children</a></p>
<h1><?php echo e($editing ? 'Edit child profile' : 'Add child profile'); ?></h1>
<p class="sub">Fields marked <span class="req">*</span> are required. Details follow BPPOKU Bahagian A.</p>

<?php if($errors->has('childIC') && str_contains($errors->first('childIC'), 'already exists')): ?>
    <div class="alert e" role="alert"><?php echo e($errors->first('childIC')); ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="<?php echo e($editing ? route('children.update', $child->childID) : route('children.store')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

        <div class="grid2">
            <div>
                <label for="CFName">First name <span class="req">*</span></label>
                <input id="CFName" name="CFName" value="<?php echo e(old('CFName', $child->CFName ?? '')); ?>" required
                    class="<?php echo e($errors->has('CFName') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['CFName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label for="CLName">Last name <span class="req">*</span></label>
                <input id="CLName" name="CLName" value="<?php echo e(old('CLName', $child->CLName ?? '')); ?>" required
                    class="<?php echo e($errors->has('CLName') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['CLName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>

        <div class="grid2">
            <div>
                <label for="childIC">IC / MyKid number <span class="req">*</span></label>
                <?php if($editing): ?>
                    <input id="childIC" value="<?php echo e($child->childIC); ?>" readonly>
                    <div class="hint">IC number cannot be changed.</div>
                <?php else: ?>
                    <input id="childIC" name="childIC" value="<?php echo e(old('childIC')); ?>" placeholder="YYMMDD-PB-###G" required
                           class="<?php echo e($errors->has('childIC') ? 'invalid' : ''); ?>">
                    <?php $__errorArgs = ['childIC'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                <?php endif; ?>
            </div>
            <div>
                <label for="DOB">Date of birth <span class="req">*</span></label>
                <?php if($editing): ?>
                    <input id="DOB" value="<?php echo e($child->DOB->format('d/m/Y')); ?>" readonly>
                <?php else: ?>
                    <input id="DOB" name="DOB" type="date" value="<?php echo e(old('DOB')); ?>" max="<?php echo e(now()->toDateString()); ?>" required
                           class="<?php echo e($errors->has('DOB') ? 'invalid' : ''); ?>">
                    <?php if($errors->has('DOB')): ?><div class="err"><?php echo e($errors->first('DOB')); ?></div><?php else: ?><div class="hint">Must match the first 6 digits of the IC (YYMMDD).</div><?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <label>Gender <span class="req">*</span></label>
        <?php if($editing): ?>
            <input value="<?php echo e($child->gender); ?>" readonly>
        <?php else: ?>
            <?php $__currentLoopData = ['Male', 'Female']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <label style="display:inline-flex;align-items:center;gap:6px;font-weight:normal;margin:0 18px 0 0">
                    <input type="radio" name="gender" value="<?php echo e($g); ?>" style="width:auto;min-height:0" <?php if(old('gender') === $g): echo 'checked'; endif; ?>> <?php echo e($g); ?>

                </label>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <?php $__errorArgs = ['gender'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php endif; ?>

        <label for="address">Home address</label>
        <input id="address" value="<?php echo e($address); ?>" readonly>
        <div class="hint">Copied from your address in <a href="<?php echo e(route('profile.show')); ?>">View Profile</a>. Change it there and it updates here.</div>

        <label for="relationship">Your relationship to the child <span class="req">*</span></label>
        <select id="relationship" name="relationship" required class="<?php echo e($errors->has('relationship') ? 'invalid' : ''); ?>">
            <option value="">Select…</option>
            <?php $__currentLoopData = $relationships; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <option value="<?php echo e($r); ?>" <?php if(old('relationship', $child->relationship ?? '') === $r): echo 'selected'; endif; ?>><?php echo e($r); ?></option>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </select>
        <?php $__errorArgs = ['relationship'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="<?php echo e(route('children.index')); ?>">Cancel</a>
            <button class="btn" type="submit"><?php echo e($editing ? 'Save changes' : 'Save profile'); ?></button>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/children/form.blade.php ENDPATH**/ ?>