<?php $__env->startSection('title', 'Screening Statistics'); ?>

<?php $__env->startSection('content'); ?>
<h1 style="text-align:center">Screening Statistics</h1>
<p class="sub" style="text-align:center">Summary of the completed M-CHAT-R screenings.</p>

<?php if($error): ?>
    <div class="alert e" role="alert"><?php echo e($error); ?></div>
<?php elseif($report['totalResults'] === 0): ?>
    <div class="card"><p class="sub" style="margin:0"><?php echo e(\App\Http\Controllers\AnalyticsController::NO_RECORDS); ?></p>
        <a class="btn sec" style="margin-top:14px" href="<?php echo e(route('ngo.dashboard')); ?>">Back to dashboard</a></div>
<?php else: ?>
    <div class="stats">
        <div class="card stat"><b><?php echo e($report['childrenScreened']); ?></b><span>Children screened</span></div>
        <div class="card stat"><b><?php echo e($report['totalResults']); ?></b><span>Screening results</span></div>
        <div class="card stat"><b><?php echo e($report['mediumOrHigh']); ?></b><span>Medium or high risk</span></div>
    </div>

    <div class="card">
        <h2 style="color:var(--brand)">Risk distribution</h2>
        <?php $__currentLoopData = ['LOW' => 'Low risk', 'MEDIUM' => 'Medium risk', 'HIGH' => 'High risk']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $level => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <?php ($d = $report['distribution'][$level]); ?>
            <div class="bar-row">
                <span class="bar-label"><?php echo e($label); ?></span>
                <span class="bar"><span class="fill <?php echo e(strtolower($level)); ?>" style="width:<?php echo e($d['percent']); ?>%"></span></span>
                <span class="bar-val"><b><?php echo e($d['count']); ?></b> (<?php echo e($d['percent']); ?>%)</span>
            </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <p class="disc">The risk distribution is counted from the screening results. Only totals are shown; no child or parent details.</p>
    </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/ngo/statistics.blade.php ENDPATH**/ ?>