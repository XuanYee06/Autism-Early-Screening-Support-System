<?php $__env->startSection('title', 'Log in'); ?>
<?php $__env->startSection('main_class', 'narrow'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <h1><?php echo e(__('Log in')); ?></h1>
    <p class="sub"><?php echo e(__('Select your role, then log in. You will be taken to your own portal.')); ?></p>

    <?php if($errors->any()): ?>
        <div class="alert e" role="alert"><?php echo e($errors->first()); ?></div>
    <?php endif; ?>

    <form method="POST" action="<?php echo e(route('login.submit')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php ($role = old('role', 'PARENT')); ?>
        <label><?php echo e(__('I am a')); ?></label>
        <div class="seg" role="radiogroup">
            <label class="<?php echo e($role === 'PARENT' ? 'on' : ''); ?>"><input type="radio" name="role" value="PARENT" <?php echo e($role === 'PARENT' ? 'checked' : ''); ?>> <?php echo e(__('Parent')); ?></label>
            <label class="<?php echo e($role === 'NGO_STAFF' ? 'on' : ''); ?>"><input type="radio" name="role" value="NGO_STAFF" <?php echo e($role === 'NGO_STAFF' ? 'checked' : ''); ?>> <?php echo e(__('NGO Staff')); ?></label>
        </div>

        <label for="email"><?php echo e(__('Email address')); ?></label>
        <input id="email" name="email" type="email" value="<?php echo e(old('email')); ?>" autocomplete="email" required
               class="<?php echo e($errors->has('email') ? 'invalid' : ''); ?>">

        <label for="password"><?php echo e(__('Password')); ?></label>
        <input id="password" name="password" type="password" autocomplete="current-password" required
               class="<?php echo e($errors->has('password') ? 'invalid' : ''); ?>">

        <div class="row" style="margin-top:10px">
            <span></span>
            <a href="<?php echo e(route('password.request')); ?>"><?php echo e(__('Forgot password?')); ?></a>
        </div>
        <button class="btn block" type="submit"><?php echo e(__('Log in')); ?></button>
    </form>

    <div class="or">or</div>
    <a class="btn sec block" style="margin-top:14px" href="<?php echo e(route('google.redirect')); ?>"><?php echo e(__('Sign in with Google')); ?></a>

    <p style="text-align:center;margin-top:20px"><?php echo e(__('New parent? ')); ?><a href="<?php echo e(route('register')); ?>"><b><?php echo e(__('Create an account')); ?></b></a></p>
</div>
<script>
    // Highlight the chosen role button.
    document.querySelectorAll('.seg input').forEach(function (r) {
        r.addEventListener('change', function () {
            document.querySelectorAll('.seg label').forEach(function (l) { l.classList.toggle('on', l.contains(r) && r.checked); });
        });
    });
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/auth/login.blade.php ENDPATH**/ ?>