<?php $__env->startSection('title', 'Create account'); ?>
<?php $__env->startSection('main_class', 'narrow'); ?>

<?php $__env->startSection('content'); ?>
<div class="card">
    <h1>Create a parent account</h1>
    <p class="sub">NGO staff accounts are set up by the NGO, so this form is for parents only.</p>

    <form method="POST" action="<?php echo e(route('register.submit')); ?>" novalidate>
        <?php echo csrf_field(); ?>
        <?php $__currentLoopData = [
            ['PFName', 'First name', 'text', 'given-name'],
            ['PLName', 'Last name', 'text', 'family-name'],
            ['email', 'Email address', 'email', 'email'],
            ['phoneNo', 'Phone number', 'tel', 'tel'],
        ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$field, $label, $type, $ac]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <label for="<?php echo e($field); ?>"><?php echo e($label); ?> <span class="req">*</span></label>
            <input id="<?php echo e($field); ?>" name="<?php echo e($field); ?>" type="<?php echo e($type); ?>" value="<?php echo e(old($field)); ?>" autocomplete="<?php echo e($ac); ?>"
                   class="<?php echo e($errors->has($field) ? 'invalid' : ''); ?>" required>
            <?php $__errorArgs = [$field];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <label for="password">Password <span class="req">*</span></label>
        <input id="password" name="password" type="password" autocomplete="new-password"
               class="<?php echo e($errors->has('password') ? 'invalid' : ''); ?>" required>
        <?php if($errors->has('password')): ?><div class="err"><?php echo e($errors->first('password')); ?></div><?php else: ?><div class="hint">At least 8 characters, with letters and numbers.</div><?php endif; ?>

        <label for="password_confirmation">Confirm password <span class="req">*</span></label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>

        <button class="btn block" type="submit">Register</button>
    </form>

    <div class="or">or</div>
    <a class="btn sec block" style="margin-top:14px" href="<?php echo e(route('google.redirect')); ?>">Sign up with Google</a>
    <p style="text-align:center;margin-top:20px">Already have an account? <a href="<?php echo e(route('login')); ?>"><b>Log in</b></a></p>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/auth/register.blade.php ENDPATH**/ ?>