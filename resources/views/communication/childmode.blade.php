{{-- View Layer: parent's Child Mode page (P003). Set a PIN once; the child then uses the board alone. --}}
@extends('layouts.app')
@section('title', __('Child Mode'))
@section('main_class', 'wide')

@section('content')
<a href="{{ route('communication.board', $child->childID) }}">&larr; {{ __('Back to :name\'s board', ['name' => $child->CFName]) }}</a>

<div class="hero-kid">
    <div>
        <h1>{{ __('Child Mode for :name', ['name' => $child->CFName]) }}</h1>
        <p>{{ __('Your child opens the picture board from the Home screen icon, with no login. You set it up once.') }}</p>
    </div>
    <span class="kid-state {{ $on ? 'on' : '' }}">{{ $on ? __('On') : __('Off') }}</span>
</div>

@if (! $on)
    <div class="card">
        <h2><span class="secno">1</span>{{ __('Choose a parent PIN') }}</h2>
        <p class="sub">{{ __('The PIN keeps your child inside the board. Only you can leave it. Choose 4 numbers that your child cannot guess.') }}</p>
        <form method="POST" action="{{ route('kid.save', $child->childID) }}" novalidate>
            @csrf
            <div class="grid2">
                <div>
                    <label for="pin">{{ __('New PIN (4 numbers)') }}</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="new-password" class="{{ $errors->has('pin') ? 'invalid' : '' }}" required>
                </div>
                <div>
                    <label for="pin_confirmation">{{ __('Type the PIN again') }}</label>
                    <input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="new-password" required>
                </div>
            </div>
            @error('pin')<div class="err">{{ $message }}</div>@enderror

            <label for="lang">{{ __('Language of the spoken words') }}</label>
            <select id="lang" name="lang">
                <option value="en" @selected($lang === 'en')>{{ __('English') }}</option>
                <option value="ms" @selected($lang === 'ms')>{{ __('Bahasa Melayu') }}</option>
                <option value="zh" @selected($lang === 'zh')>中文</option>
            </select>
            <button class="btn block" type="submit">{{ __('Turn on Child Mode') }}</button>
        </form>
    </div>
@else
    <div class="card">
        <h2><span class="secno">1</span>{{ __('Open the board on your child\'s device') }}</h2>
        <p class="sub">{{ __('Open this link on the tablet or phone your child will use. You can also send it to that device.') }}</p>
        <div class="linkbox">
            <input id="playUrl" type="text" value="{{ $playUrl }}" readonly aria-label="{{ __('Child Mode link') }}">
            <button type="button" class="btn sec" id="copyUrl">{{ __('Copy link') }}</button>
        </div>
        <div class="actions" style="margin-top:12px">
            <a class="btn" href="{{ $playUrl }}">{{ __('Open Child Mode now') }}</a>
        </div>
        <p class="hint">{{ __('Keep this link private. Anyone with it can open :name\'s board (not any other part of the account).', ['name' => $child->CFName]) }}</p>
    </div>

    <div class="card">
        <h2><span class="secno">2</span>{{ __('Put the board on the Home screen') }}</h2>
        <p class="sub">{{ __('Do this once on the child\'s device. After that, the child taps the icon and the board opens full screen, even without internet.') }}</p>
        <div class="grid2">
            <div class="how">
                <h3>{{ __('Android (Chrome)') }}</h3>
                <ol class="steps">
                    <li>{{ __('Open the link above in Chrome.') }}</li>
                    <li>{{ __('Tap the "Install" button at the top, or the ⋮ menu and then "Install app".') }}</li>
                    <li>{{ __('Tap "Install". The icon appears on the Home screen.') }}</li>
                </ol>
            </div>
            <div class="how">
                <h3>{{ __('iPhone / iPad (Safari)') }}</h3>
                <ol class="steps">
                    <li>{{ __('Open the link above in Safari.') }}</li>
                    <li>{{ __('Tap the Share button, then "Add to Home Screen".') }}</li>
                    <li>{{ __('Tap "Add". The icon appears on the Home screen.') }}</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="card">
        <h2><span class="secno">3</span>{{ __('How it works for your child') }}</h2>
        <ul class="ticks">
            <li>{{ __('The board shows only picture cards. There are no menus or other pages.') }}</li>
            <li>{{ __('Tap a picture to hear it. Tap several pictures and press "Say it" to speak a whole sentence.') }}</li>
            <li>{{ __('Your Favourites show first as "Quick needs". Hidden cards are not shown.') }}</li>
            <li>{{ __('Every tap is saved to :name\'s history. Taps made without internet are saved on the device and sent later.', ['name' => $child->CFName]) }}</li>
            <li>{{ __('If your child taps an urgent card (:cards), you get a notification straight away.', ['cards' => implode(', ', (array) config('aesss.kid_urgent_cards'))]) }}</li>
            <li>{{ __('To leave the board, press "Parent" and type your PIN.') }}</li>
        </ul>
    </div>

    <div class="card">
        <h2>{{ __('Settings') }}</h2>
        <form method="POST" action="{{ route('kid.save', $child->childID) }}" novalidate>
            @csrf
            <div class="grid2">
                <div>
                    <label for="pin">{{ __('Change PIN (leave empty to keep it)') }}</label>
                    <input id="pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="new-password" class="{{ $errors->has('pin') ? 'invalid' : '' }}">
                </div>
                <div>
                    <label for="pin_confirmation">{{ __('Type the new PIN again') }}</label>
                    <input id="pin_confirmation" name="pin_confirmation" type="password" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="new-password">
                </div>
            </div>
            @error('pin')<div class="err">{{ $message }}</div>@enderror
            <label for="lang">{{ __('Language of the spoken words') }}</label>
            <select id="lang" name="lang">
                <option value="en" @selected($lang === 'en')>{{ __('English') }}</option>
                <option value="ms" @selected($lang === 'ms')>{{ __('Bahasa Melayu') }}</option>
                <option value="zh" @selected($lang === 'zh')>中文</option>
            </select>
            <div class="actions" style="margin-top:16px"><button class="btn" type="submit">{{ __('Save changes') }}</button></div>
        </form>

        <hr class="sep">
        <div class="row">
            <div>
                <b>{{ __('Lost the device or want a new link?') }}</b>
                <p class="hint" style="margin:2px 0 0">{{ __('A new link makes the old link stop working. You then open the new link on the device again.') }}</p>
            </div>
            <form method="POST" action="{{ route('kid.renew', $child->childID) }}" onsubmit="return confirm(@js(__('Make a new link? The old link will stop working.')))">@csrf<button class="btn sec" type="submit">{{ __('Make a new link') }}</button></form>
        </div>
        <div class="row" style="margin-top:14px">
            <div>
                <b>{{ __('Turn off Child Mode') }}</b>
                <p class="hint" style="margin:2px 0 0">{{ __('The link and the PIN are removed. You can turn it on again later.') }}</p>
            </div>
            <form method="POST" action="{{ route('kid.disable', $child->childID) }}" onsubmit="return confirm(@js(__('Turn off Child Mode for :name?', ['name' => $child->CFName])))">@csrf @method('DELETE')<button class="btn danger" type="submit">{{ __('Turn off') }}</button></form>
        </div>
    </div>

    <script>
        document.getElementById('copyUrl').addEventListener('click', function () {
            const i = document.getElementById('playUrl'), b = this;
            i.select();
            (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(function () { document.execCommand('copy'); });
            const old = b.textContent; b.textContent = @js(__('Copied')); setTimeout(function () { b.textContent = old; }, 1800);
        });
    </script>
@endif
@endsection
