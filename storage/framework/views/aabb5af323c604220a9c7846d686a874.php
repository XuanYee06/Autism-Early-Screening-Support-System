<?php $__env->startSection('title', 'Communication History'); ?>

<?php $__env->startSection('content'); ?>
<a href="<?php echo e(route('communication.index')); ?>">&larr; Back to child list</a>
<h1 style="text-align:center;margin-top:10px">Communication History</h1>
<p class="sub" style="text-align:center"><?php echo e($child->childName); ?> &middot; the pictures that were tapped</p>

<form method="GET" action="<?php echo e(route('communication.history', $child->childID)); ?>" style="display:flex;gap:10px;justify-content:center;align-items:flex-end">
    <div>
        <label for="date" style="margin-top:0">Date</label>
        <input id="date" type="date" name="date" value="<?php echo e($date); ?>" max="<?php echo e(now()->toDateString()); ?>" style="width:auto">
    </div>
    <button class="btn" type="submit">Show</button>
</form>

<div class="card" style="margin-top:18px">
    <?php if($error): ?>
        <div class="alert e" role="alert" style="margin:0"><?php echo e($error); ?></div>
    <?php elseif($logs->isEmpty()): ?>
        <p class="sub" style="margin:0"><?php echo e(\App\Http\Controllers\CommunicationController::NO_LOGS); ?></p>
    <?php else: ?>
        <p class="sub"><?php echo e($logs->count()); ?> <?php echo e($logs->count() === 1 ? 'tap' : 'taps'); ?> on <?php echo e(\Illuminate\Support\Carbon::parse($date)->format('d M Y')); ?></p>
        <table>
            <thead><tr><th>Time</th><th>Card</th><th>Category</th></tr></thead>
            <tbody>
            <?php $__currentLoopData = $logs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $log): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr>
                    <td><?php echo e($log->clickTimestamp->format('h:i:s A')); ?></td>
                    <td><b><?php echo e($log->cardName); ?></b></td>
                    <td><span class="chip"><?php echo e($log->categoryName); ?></span></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/communication/history.blade.php ENDPATH**/ ?>