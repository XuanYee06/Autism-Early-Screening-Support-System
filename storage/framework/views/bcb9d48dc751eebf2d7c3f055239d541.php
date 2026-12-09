<?php $__env->startSection('title', 'AAC Board'); ?>

<?php $__env->startSection('content'); ?>
<a href="<?php echo e(route('communication.index')); ?>">&larr; Back to child list</a>
<div class="row" style="margin-top:10px">
    <div>
        <h1>AAC Board</h1>
        <p class="sub" style="margin:0"><?php echo e($child->childName); ?> &middot; tap a picture to hear it</p>
    </div>
    <div style="display:flex;gap:8px">
        <a class="btn sm sec" href="<?php echo e(route('communication.history', $child->childID)); ?>">History</a>
        <a class="btn sm" href="<?php echo e(route('communication.upload', $child->childID)); ?>">Add picture card</a>
    </div>
</div>

<nav class="tabs" aria-label="Categories">
    <a href="<?php echo e(route('communication.board', $child->childID)); ?>" class="<?php echo e($selected === null ? 'on' : ''); ?>">All</a>
    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('communication.board', ['childID' => $child->childID, 'category' => $category])); ?>"
           class="<?php echo e($selected === $category ? 'on' : ''); ?>"><?php echo e($category); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>

<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $cards): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($cards->isNotEmpty()): ?>
        <h2 class="cat"><?php echo e($category); ?></h2>
        <div class="aac">
            <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="tile" data-card="<?php echo e($card->cardID); ?>" data-say="<?php echo e($card->speechText); ?>">
                    <?php if($card->isCustom): ?><span class="mine">My card</span><?php endif; ?>
                    <img src="<?php echo e($card->imageURL); ?>" alt="">
                    <span><?php echo e($card->cardName); ?></span>
                </button>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
    <?php endif; ?>
<?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

<div id="bubble" class="bubble" hidden aria-live="polite"></div>

<script>
(function () {
    const tapUrl = <?php echo json_encode(route('communication.tap', $child->childID), 512) ?>;
    const csrf = <?php echo json_encode(csrf_token(), 15, 512) ?>;
    const bubble = document.getElementById('bubble');
    let hideTimer;

    // Table 4.13 playAudio(): speak the card's text with the Web Speech API.
    function playAudio(text) {
        try {
            if (!('speechSynthesis' in window)) return false;
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.rate = 0.9;
            window.speechSynthesis.speak(u);
            return true;
        } catch (e) {
            return false;
        }
    }

    document.querySelectorAll('.tile').forEach(function (tile) {
        tile.addEventListener('click', function () {
            const text = tile.dataset.say;
            playAudio(text);                       // US005 E1: if audio fails, the highlight below still confirms the tap

            document.querySelectorAll('.tile.on').forEach(t => t.classList.remove('on'));
            tile.classList.add('on');
            bubble.textContent = text;
            bubble.hidden = false;
            clearTimeout(hideTimer);
            hideTimer = setTimeout(() => { bubble.hidden = true; tile.classList.remove('on'); }, 2500);

            // Record the tap (tapCard → recordClick → CommunicationLogDA.createLogEntry).
            fetch(tapUrl, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf},
                body: JSON.stringify({cardID: tile.dataset.card}),
                credentials: 'same-origin'
            }).catch(function () {});
        });
    });
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\aesss\resources\views/communication/board.blade.php ENDPATH**/ ?>