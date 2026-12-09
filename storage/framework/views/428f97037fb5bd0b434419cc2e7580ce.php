<?php $__env->startSection('title', 'Add Picture Card'); ?>
<?php $__env->startSection('main_class', 'narrow'); ?>

<?php $__env->startSection('content'); ?>
<?php if($errors->has('upload')): ?>
    <div class="alert e" role="alert"><?php echo e($errors->first('upload')); ?></div>
<?php endif; ?>
<a href="<?php echo e(route('communication.board', $child->childID)); ?>">&larr; Back to board</a>
<h1 style="text-align:center;margin-top:10px">Add Picture Card</h1>
<p class="sub" style="text-align:center">Upload your own picture. It will only be shown on your boards.</p>

<form class="card" method="POST" action="<?php echo e(route('communication.upload.store', $child->childID)); ?>" enctype="multipart/form-data" novalidate>
    <?php echo csrf_field(); ?>
    <label for="cardName">Card name</label>
    <input id="cardName" name="cardName" value="<?php echo e(old('cardName')); ?>" placeholder="e.g. Grandma" maxlength="100"
           class="<?php echo e($errors->has('cardName') ? 'invalid' : ''); ?>">
    <?php $__errorArgs = ['cardName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

    <label for="categoryName">Category</label>
    <select id="categoryName" name="categoryName" class="<?php echo e($errors->has('categoryName') ? 'invalid' : ''); ?>">
        <option value="">Select a category</option>
        <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <option value="<?php echo e($category); ?>" <?php echo e(old('categoryName') === $category ? 'selected' : ''); ?>><?php echo e($category); ?></option>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </select>
    <?php $__errorArgs = ['categoryName'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

    <label for="imageFile">Picture</label>
    <input id="imageFile" name="imageFile" type="file" accept="image/jpeg,image/png,image/webp" style="border:none;padding:0;min-height:0">
    <div class="hint">JPG, PNG or WebP, up to <?php echo e(config('aesss.card_max_kb') / 1024); ?> MB.</div>
    <?php $__errorArgs = ['imageFile'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><div class="err"><?php echo e($message); ?></div><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
    <div class="preview" id="preview">Preview</div>

    <label for="speechText">What should the card say?</label>
    <input id="speechText" name="speechText" value="<?php echo e(old('speechText')); ?>" placeholder="e.g. I want to see Grandma" maxlength="255">
    <div class="hint">Leave it empty to use the card name.</div>

    <button class="btn block" type="submit">Upload card</button>
</form>

<script>
document.getElementById('imageFile').addEventListener('change', function () {
    const box = document.getElementById('preview');
    const f = this.files[0];
    box.innerHTML = 'Preview';
    if (f && f.type.startsWith('image/')) {
        const img = new Image();
        img.src = URL.createObjectURL(f);
        box.innerHTML = '';
        box.appendChild(img);
    }
});
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/communication/upload.blade.php ENDPATH**/ ?>