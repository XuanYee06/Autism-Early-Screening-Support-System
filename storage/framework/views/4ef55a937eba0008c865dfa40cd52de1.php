<?php $__env->startSection('title', 'Forgot password'); ?>
<?php $__env->startSection('main_class', 'narrow'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <a href="<?php echo e(route('login')); ?>">&larr; Back to log in</a>
    <h1 style="margin-top:12px">Forgot your password?</h1>
    <p class="sub">Enter the email you registered with and we will send you a link to set a new password.</p>

    <form method="POST" action="<?php echo e(route('password.email')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" value="<?php echo e(old('email')); ?>" autocomplete="email" required
               class="<?php echo e($errors->has('email') ? 'invalid' : ''); ?>">
        <?php $__errorArgs = ['email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <button class="btn block" type="submit">Send reset link</button>
    </form>

    <?php if(session('dev_link')): ?>
        <p style="word-break:break-all;margin-top:16px">
            <a href="<?php echo e(session('dev_link')); ?>"><?php echo e(session('dev_link')); ?></a>
        </p>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/auth/forgot-password.blade.php ENDPATH**/ ?>