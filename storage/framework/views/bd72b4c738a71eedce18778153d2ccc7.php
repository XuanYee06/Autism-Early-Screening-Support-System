<?php $__env->startSection('title', 'M-CHAT-R screening'); ?>

<?php $__env->startSection('content'); ?>
<a href="<?php echo e(route('screening.index')); ?>">&larr; Choose another child</a>
<h1 style="margin-top:10px">M-CHAT-R screening</h1>
<p class="sub">For <b><?php echo e($child->childName); ?></b> (<?php echo e($child->getAgeInMonths()); ?> months). Answer about how your child <i>usually</i> behaves.
    If you have seen a behaviour only a few times and your child does not usually do it, answer No. All 20 questions are required.</p>

<?php if($error): ?>
    <div class="alert e" role="alert"><?php echo e($error); ?></div>
<?php elseif(! empty($unanswered)): ?>
    <div class="alert e" role="alert">Please answer all 20 questions. The unanswered questions are highlighted.</div>
<?php endif; ?>

<form method="POST" action="<?php echo e(route('screening.submit', $child->childID)); ?>" class="card">
    <?php echo csrf_field(); ?>
    <?php $__currentLoopData = $questions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n => $text): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php ($missing = in_array($n, $unanswered, true)); ?>
        <fieldset class="q <?php echo e($missing ? 'missing' : ''); ?>" id="q<?php echo e($n); ?>">
            <legend><span class="qn"><?php echo e($n); ?>.</span> <?php echo e($text); ?></legend>
            <label class="opt"><input type="radio" name="answers[<?php echo e($n); ?>]" value="Yes" <?php echo e(($answers[$n] ?? null) === 'Yes' ? 'checked' : ''); ?>> Yes</label>
            <label class="opt"><input type="radio" name="answers[<?php echo e($n); ?>]" value="No" <?php echo e(($answers[$n] ?? null) === 'No' ? 'checked' : ''); ?>> No</label>
            <?php if($missing): ?>
                <div class="err">Please answer this question.</div>
            <?php endif; ?>
        </fieldset>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

    <div style="display:flex;gap:10px;margin-top:20px">
        <a class="btn sec" href="<?php echo e(route('screening.index')); ?>">Cancel</a>
        <button class="btn" type="submit">Submit answers</button>
    </div>
    <p class="disc">Based on the M-CHAT-R (Robins, Fein &amp; Barton, 2009). Results are early screening information only and are not a medical diagnosis.</p>
</form>

<?php if(! empty($unanswered)): ?>
<script>document.getElementById('q<?php echo e($unanswered[0]); ?>').scrollIntoView({block: 'center'});</script>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/screening/questionnaire.blade.php ENDPATH**/ ?>