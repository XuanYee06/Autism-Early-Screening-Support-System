

<?php $__env->startSection('title', 'Edit profile'); ?>

<?php $__env->startSection('content'); ?>
<p><a href="<?php echo e(route('profile.show')); ?>">&larr; View Profile</a></p>
<h1>Edit profile</h1>
<p class="sub">Fields marked <span class="req">*</span> are required. Your address is copied to each child's profile.</p>

<div class="card">
    <form method="POST" action="<?php echo e(route('profile.update')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php echo method_field('PUT'); ?>

        <label for="userID">User ID</label>
        <input id="userID" value="<?php echo e($user->userID); ?>" readonly>

        <div class="grid2">
            <div>
                <label for="PFName">First name <span class="req">*</span></label>
                <input id="PFName" name="PFName" value="<?php echo e(old('PFName', $user->PFName)); ?>" required
                       class="<?php echo e($errors->has('PFName') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['PFName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label for="PLName">Last name <span class="req">*</span></label>
                <input id="PLName" name="PLName" value="<?php echo e(old('PLName', $user->PLName)); ?>" required
                       class="<?php echo e($errors->has('PLName') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['PLName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>

        <label for="email">Email address <span class="req">*</span></label>
        <?php if(empty($user->password)): ?>
            <input id="email" value="<?php echo e($user->email); ?>" readonly>
            <div class="hint">This account signs in with Google, so the email cannot be changed.</div>
        <?php else: ?>
            <input id="email" name="email" type="email" value="<?php echo e(old('email', $user->email)); ?>" required
                   class="<?php echo e($errors->has('email') ? 'invalid' : ''); ?>">
            <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php endif; ?>

        <label for="phoneNo">Phone number <span class="req">*</span></label>
        <input id="phoneNo" name="phoneNo" type="tel" value="<?php echo e(old('phoneNo', $user->phoneNo)); ?>" placeholder="012-3456789" required
               class="<?php echo e($errors->has('phoneNo') ? 'invalid' : ''); ?>">
        <?php $__errorArgs = ['phoneNo'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <label for="street">Street <span class="req">*</span></label>
        <input id="street" name="street" value="<?php echo e(old('street', $user->street)); ?>" required
               class="<?php echo e($errors->has('street') ? 'invalid' : ''); ?>">
        <?php $__errorArgs = ['street'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <div class="grid2">
            <div>
                <label for="city">City <span class="req">*</span></label>
                <input id="city" name="city" value="<?php echo e(old('city', $user->city)); ?>" required
                       class="<?php echo e($errors->has('city') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['city'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div>
                <label for="postcode">Postcode <span class="req">*</span></label>
                <input id="postcode" name="postcode" inputmode="numeric" maxlength="5" value="<?php echo e(old('postcode', $user->postcode)); ?>" required
                       class="<?php echo e($errors->has('postcode') ? 'invalid' : ''); ?>">
                <?php $__errorArgs = ['postcode'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>

        <div style="display:flex;gap:12px;margin-top:22px">
            <a class="btn sec" href="<?php echo e(route('profile.show')); ?>">Cancel</a>
            <button class="btn" type="submit">Save changes</button>
        </div>
    </form>
</div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/profile/edit.blade.php ENDPATH**/ ?>