# Child Mode and interface update

## What was added
**Child Mode** (communication assistance). The parent sets it up once. After that the child opens the picture board alone from a Home-screen icon, with no login.

Parent steps (Communication Board > child > "Child Mode"):
1. Choose a 4-digit PIN.
2. Open the link on the child's tablet or phone.
3. Add it to the Home screen (Android: Install. iPhone/iPad: Share > Add to Home Screen).

Child side:
- Only the picture board shows. There are no menus or links.
- Tap pictures to build a sentence, then press "Say it".
- "Quick needs" shows the parent's favourite cards first.
- Works without internet. Taps are saved on the device and sent later.
- Tapping an urgent card (Help, Hurt) sends the parent a notification (at most once every 10 minutes per child).
- The "Parent" button needs the PIN.

Parent can make a new link (the old one stops working) or turn Child Mode off at any time.

All existing communication features are unchanged (board, favourites, personalise, my picture cards, upload, history).

## Interface changes (original look kept)
- Every button-like link now has a border (Edit, Delete, header links, ghost buttons). Delete is red with a bin icon.
- Log in, Register, Forgot password and Reset password use a split layout: picture and quote on the left, white rounded box on the right.
- M-CHAT-R Yes/No answers are large rounded-square buttons.
- The child's board uses the same light look as the rest of the system.

## New / changed files
- app/Http/Controllers/KidModeController.php
- database/migrations/2026_12_19_000001_add_child_mode_to_children_table.php  (run `php artisan migrate`)
- routes/web.php (Child Mode routes added)
- app/Models/Child.php, User.php, Notification.php; config/aesss.php
- resources/views/communication/{kid,childmode,children,board}.blade.php, partials/kid-tile.blade.php
- resources/views/auth/*.blade.php, layouts/app.blade.php (guest split layout, stylesheet link)
- resources/views/screening/questionnaire.blade.php (Yes/No buttons)
- public/css/aesss-theme.css, public/js/aesss-ui.js, public/img/login-art.svg, public/pwa/*
- lang/ms.json, lang/zh.json (new texts)
- tests/Feature/ChildModeTest.php

## Notes
- Chrome shows "Install" only on `localhost` or `https`.
- Do not commit `.env` or `database/database.sqlite`.
