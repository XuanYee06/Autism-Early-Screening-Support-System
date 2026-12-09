<?php $__env->startSection('title', 'Set a new password'); ?>
<?php $__env->startSection('main_class', 'narrow'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <h1>Set a new password</h1>
    <p class="sub">Use at least 8 characters with both letters and numbers.</p>

    <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="alert e" role="alert"><?php echo e($message); ?> <a href="<?php echo e(route('password.request')); ?>">Request a new link</a></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

    <form method="POST" action="<?php echo e(route('password.update')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="token" value="<?php echo e($token); ?>">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="<?php echo e(old('email', $email)); ?>" required>

        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required
               class="<?php echo e($errors->has('password') ? 'invalid' : ''); ?>">
        <?php $__errorArgs = ['password'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn block" type="submit">Update password</button>
    </form>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/auth/reset-password.blade.php ENDPATH**/ ?>