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
    <a href="<?php echo e(route('communication.board', $child->childID)); ?>" class="<?php echo e($selected === null ? 'on' : ''); ?>"><?php echo e(__('All')); ?></a>
    <?php $__currentLoopData = $categories; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('communication.board', ['childID' => $child->childID, 'category' => $category])); ?>"
           class="<?php echo e($selected === $category ? 'on' : ''); ?>"><?php echo e(__($category)); ?></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</nav>

<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:6px 0 14px">
    <label for="vol" style="font-weight:600"><?php echo e(__('Volume')); ?></label>
    <input id="vol" type="range" min="0" max="100" step="5" value="100" style="width:160px;min-height:0;padding:0;border:0;background:transparent;accent-color:#1D4E9E;cursor:pointer" aria-label="Card volume">
    <span id="volNum" class="hint" style="margin:0;min-width:42px">100%</span>
    <label for="voice" style="font-weight:600"><?php echo e(__('Voice')); ?></label>
    <select id="voice" style="max-width:240px" aria-label="Card voice"></select>
    <button type="button" id="testSound" class="btn sm sec"><?php echo e(__('Test sound')); ?></button>
</div>

<?php $__currentLoopData = $groups; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $category => $cards): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
    <?php if($cards->isNotEmpty()): ?>
        <h2 class="cat"><?php echo e(__($category)); ?></h2>
        <div class="aac">
            <?php $__currentLoopData = $cards; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $card): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <button type="button" class="tile" data-card="<?php echo e($card->cardID); ?>" data-say="<?php echo e(__($card->speechText)); ?>">
                    <?php if($card->isCustom): ?><span class="mine">My card</span><?php endif; ?>
                    <img src="<?php echo e($card->imageURL); ?>" alt="">
                    <span><?php echo e(__($card->cardName)); ?></span>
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

    // Volume and voice are remembered in this browser.
    const volInput = document.getElementById('vol');
    const volNum = document.getElementById('volNum');
    const voiceSel = document.getElementById('voice');
    let settings = {volume: 1, voice: ''};
    try { settings = Object.assign(settings, JSON.parse(localStorage.getItem('aacSound') || '{}')); } catch (e) {}
    function saveSettings() { try { localStorage.setItem('aacSound', JSON.stringify(settings)); } catch (e) {} }

    volInput.value = Math.round(settings.volume * 100);
    volNum.textContent = volInput.value + '%';

    const speechLang = <?php echo json_encode(app()->getLocale(), 15, 512) ?>;
    const langTag = {en: 'en-US', ms: 'ms-MY', zh: 'zh-CN'}[speechLang] || 'en-US';

    function loadVoices() {
        if (!('speechSynthesis' in window)) { voiceSel.disabled = true; return; }
        const voices = window.speechSynthesis.getVoices();
        if (!voices.length) return;
        const matches = v => v.lang.toLowerCase().startsWith(speechLang);
        const sorted = voices.slice().sort(function (a, b) {
            return (matches(b) - matches(a)) || a.name.localeCompare(b.name);
        });
        voiceSel.innerHTML = '';
        sorted.forEach(function (v) {
            const o = document.createElement('option');
            o.value = v.name;
            o.textContent = v.name + ' (' + v.lang + ')';
            voiceSel.appendChild(o);
        });
        const saved = sorted.find(v => v.name === settings.voice);
        voiceSel.value = (saved && matches(saved)) ? saved.name : sorted[0].name;
    }
    loadVoices();
    if ('speechSynthesis' in window) window.speechSynthesis.onvoiceschanged = loadVoices;

    // Table 4.13 playAudio(): speak the card's text with the Web Speech API.
    function playAudio(text) {
        try {
            if (!('speechSynthesis' in window)) return false;
            window.speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(text);
            u.rate = 0.9;
            u.lang = langTag;
            u.volume = settings.volume;            // 0 to 1; 1 is the loudest the browser allows
            const v = window.speechSynthesis.getVoices().find(x => x.name === voiceSel.value);
            if (v) { u.voice = v; u.lang = v.lang; }
            window.speechSynthesis.speak(u);
            return true;
        } catch (e) {
            return false;
        }
    }

    volInput.addEventListener('input', function () {
        settings.volume = volInput.value / 100;
        volNum.textContent = volInput.value + '%';
        saveSettings();
    });
    voiceSel.addEventListener('change', function () {
        settings.voice = voiceSel.value;
        saveSettings();
        playAudio('Hello');
    });
    document.getElementById('testSound').addEventListener('click', function () {
        playAudio('Hello, can you hear me?');
    });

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