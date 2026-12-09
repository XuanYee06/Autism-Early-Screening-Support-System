<?php ($editing = $child !== null); ?>
<?php $__env->startSection('title', $editing ? 'Edit child profile' : 'Add child profile'); ?>

<?php $__env->startSection('content'); ?>
<p><a href="<?php echo e(route('children.index')); ?>">&larr; My Children</a></p>
<h1><?php echo e($editing ? 'Edit child profile' : 'Add child profile'); ?></h1>
<p class="sub">Fields marked <span class="req">*</span> are required. Details follow BPPOKU Bahagian A.</p>

<?php if($errors->has('ic') && str_contains($errors->first('ic'), 'already exists')): ?>
    <div class="alert e" role="alert"><?php echo e($errors->first('ic')); ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST" action="<?php echo e($editing ? route('children.update', $child->childID) : route('children.store')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php if($editing): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>

        <label for="childName">Full name (as in birth certificate) <span class="req">*</span></label>
        <input id="childName" name="childName" value="<?php echo e(old('childName', $child->childName ?? '')); ?>" required
               class="<?php echo e($errors->has('childName') ? 'invalid' : ''); ?>">
        <?php $__errorArgs = ['childName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <div class="grid2">
            <div>
                <label for="ic">IC / MyKid number <span class="req">*</span></label>
                <?php if($editing): ?>
                    <input id="ic" value="<?php echo e($child->ic); ?>" readonly>
                    <div class="hint">IC number cannot be changed.</div>
                <?php else: ?>
                    <input id="ic" name="ic" value="<?php echo e(old('ic')); ?>" placeholder="YYMMDD-PB-###G" required
                           class="<?php echo e($errors->has('ic') ? 'invalid' : ''); ?>">
                    <?php $__errorArgs = ['ic'];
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
                <label for="dateOfBirth">Date of birth <span class="req">*</span></label>
                <?php if($editing): ?>
                    <input id="dateOfBirth" value="<?php echo e($child->dateOfBirth->format('d/m/Y')); ?>" readonly>
                <?php else: ?>
                    <input id="dateOfBirth" name="dateOfBirth" type="date" value="<?php echo e(old('dateOfBirth')); ?>" max="<?php echo e(now()->toDateString()); ?>" required
                           class="<?php echo e($errors->has('dateOfBirth') ? 'invalid' : ''); ?>">
                    <?php if($errors->has('dateOfBirth')): ?><div class="err"><?php echo e($errors->first('dateOfBirth')); ?></div><?php else: ?><div class="hint">Must match the first 6 digits of the IC (YYMMDD).</div><?php endif; ?>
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

        <label for="address">Home address <span class="req">*</span></label>
        <textarea id="address" name="address" rows="2" required class="<?php echo e($errors->has('address') ? 'invalid' : ''); ?>"><?php echo e(old('address', $child->address ?? '')); ?></textarea>
        <?php $__errorArgs = ['address'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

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