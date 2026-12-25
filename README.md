# AESSS – Autism Early Screening Support System

AESSS is a web system that helps parents screen toddlers for early signs of autism with the M-CHAT-R questionnaire, communicate with picture cards, and stay in touch with an NGO.

> The results are early screening information only. They are not a medical diagnosis.

Group G7 LogicForge. This is the whole system built from **SDD v4 (6/12/2026)**:

| Package | Use cases | Controller(s) | Entities | Data access |
|---|---|---|---|---|
| P001 User Management | UC01 Authenticate Account, UC02 Manage Profile | `AuthController`, `ChildProfileController`, middleware `AuthenticateJWT` | `User`, `Child` | `UserDA`, `ChildDA` |
| P002 Screening | UC03 M-CHAT-R Test, UC04 View Result | `ScreeningController` | `ScreeningTest`, `ScreeningResult` | `ScreeningTestDA`, `ScreeningResultDA` |
| P003 Communication | UC05 Communicate, UC06 View Log | `CommunicationController` | `CommunicationBoard`, `PictureCard`, `CommunicationLog` | `CommunicationBoardDA`, `PictureCardDA`, `CommunicationLogDA` |
| P004 Metrics Signals | UC07 View Statistics, UC08 Receive Reminder | `AnalyticsController`, `NotificationController` | `Notification` | `NotificationDA` |

Layers follow the package diagrams. The View layer is in `resources/views`, the Domain layer in `app/Http` and `app/Models`, and the Data Access layer in `app/DataAccess`. Controllers never query tables directly. Class and method names follow the method specification tables (Tables 4.1–4.20). Tables and columns follow Section 5.2, and the pages follow Section 6.2.

## 1. Requirements

- PHP 8.2 or newer, with the `pdo_sqlite` or `pdo_mysql`, `mbstring`, `fileinfo` and `openssl` extensions
- Composer 2
- MySQL 8 (database `aesss_db`, Section 5.1) or SQLite for quick testing

## 2. Set up

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"   # paste into JWT_SECRET in .env
```

**Database.** SQLite works out of the box:

```bash
touch database/database.sqlite      # Windows: type nul > database\database.sqlite
```

For MySQL, set these in `.env`:

```env
DB_CONNECTION=mysql
DB_DATABASE=aesss_db
DB_USERNAME=root
DB_PASSWORD=
```

Then run:

```bash
php artisan migrate --seed     # tables + 19 default AAC picture cards + the first NGO staff account
php artisan storage:link       # so uploaded picture cards can be shown
php artisan serve
```

Open http://127.0.0.1:8000.
- **Parent:** click *Get started*, then *Create an account*.
- **NGO staff:** log in with `ngo.staff@aesss.test` / `ChangeMe123`. You can change these with `SEED_NGO_EMAIL` and `SEED_NGO_PASSWORD` before seeding.

**Optional services:**
- **Follow-up reminders (UC08):** run `php artisan schedule:work`, or add `php artisan schedule:run` to cron every minute. It runs `aesss:follow-up-reminders` daily at 09:00.
- **Sign in with Google:** fill in `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`.
- **Password reset emails:** `MAIL_MAILER=log` writes them to `storage/logs/laravel.log`.
- **Cloud storage for picture cards:** set `AESSS_CARD_DISK=s3` and the `AWS_*` keys. You also need `composer require league/flysystem-aws-s3-v3`.

## 3. Tests

There are 44 feature tests: 21 for P001, 10 for P002, 7 for P003 and 6 for P004. `phpunit.xml` already uses an in-memory SQLite database.

```bash
php artisan test
# or: vendor/bin/phpunit --testdox
```

## 4. Where each requirement is handled

### P001 User Management
| Requirement | Where |
|---|---|
| Register (parents only), validation, duplicate email, bcrypt | `AuthController::registerUser`, `validateDetails`, `checkDuplicateEmail`, `User::setPassword` |
| Login, "Invalid email" / "Invalid password", role selector (Fig. 6.2.1.2) | `AuthController::login` |
| JWT in HttpOnly cookie, 60-minute inactivity timeout, RBAC | `AuthController::generateJWT`, `AuthenticateJWT::handle` |
| Sign in with Google, forgot / reset password, logout | `loginWithGoogle`, `handleGoogleCallback`, `sendResetLink`, `resetPassword`, `logout` |
| Add / view / edit / delete child (BPPOKU, IC YYMMDD-PB-###G) | `ChildProfileController` (`addChild`, `validateIcFormat`, `checkDuplicate`, `editChild`, `deleteChild`) |

### P002 Screening
| Requirement | Where |
|---|---|
| Child list, age check, 20 questions (SD004) | `displayChildList`, `startTest`, `isAgeEligible`, `getQuestions` (`config/mchat.php`) |
| All 20 answered, otherwise highlight (US003 A2) | `ScreeningTest::getUnansweredQuestions`, `submitTest` |
| Scoring: items 2, 5, 12 score "Yes", others score "No"; 0–2 Low, 3–7 Medium, 8–20 High | `ScreeningTest::calculateScore`, `determineRiskLevel` |
| Test and result saved in one transaction; save error keeps the answers (US003 E1) | `saveTestAndResult` |
| Result page with next steps and disclaimer (SD006) | `displayRiskResult`, `ScreeningResult::generateSummary` |
| Reminder for Medium/High, created once | `triggerReminder` → `NotificationController::processScreeningResult` |

### P003 Communication
| Requirement | Where |
|---|---|
| Board grouped by category, category tabs | `openAACBoard`, `selectCategory`, `PictureCardDA::getCardsByCategory` |
| Text-to-speech the moment a card is tapped; visual highlight if audio fails (US005 E1) | `playAudio()` in `resources/views/communication/board.blade.php` (Web Speech API, in the browser) |
| Every tap logged with time | `tapCard`, `recordClick`, `CommunicationLogDA::createLogEntry` |
| Custom picture card (US005 A2): JPG/PNG/WebP up to 2 MB, seen only by its owner | `uploadPictureCard`, `PictureCard::isVisibleTo` |
| History for a selected date, "No records available for this date" | `getLogs`, `CommunicationLogDA::retrieveLogs` |

### P004 Metrics Signals
| Requirement | Where |
|---|---|
| Automatic reminder with recommended action (US008) | `processScreeningResult`, `determineRecommendedAction`, `createNotification` |
| Notification list, "Mark as read", banner and badge in the Parent Portal | `getParentNotifications`, `markNotificationAsRead`, `parent/dashboard.blade.php` |
| Scheduled follow-up reminders (Sprint 4) | `app/Console/Commands/SendFollowUpReminders.php`, `routes/console.php` |
| NGO dashboard and statistics: children screened, results, risk distribution, totals only | `AnalyticsController` (`viewStatistics`, `generateAnalyticsReport`, `getTotalChildrenScreened`, `calculateRiskCount`) |
| No records (US007 A1) or a load error (US007 E2) shows a message | `ngo/statistics.blade.php` |

## 5. Where the code differs from the SDD text (fix the SDD or the code)

1. **M-CHAT-R age range.** Table 4.12 (`isAgeEligible`) and Section 5.2.3 say 16–30 months, but US003 and Figure 6.2.2.1 say 18–24. The code uses 16–30, the official M-CHAT-R range. To use 18–24, set `AESSS_MCHAT_MIN_MONTHS=18` and `AESSS_MCHAT_MAX_MONTHS=24`.
2. **Reminder method name.** Table 4.12 `triggerReminder()` calls `notificationController.createReminder()`, which is not in Table 4.17. The code calls `processScreeningResult()`.
3. **Typo.** Table 4.17 `markNotificationaAsRead` is spelled `markNotificationAsRead` in the code.
4. **`Notification.createdDate`.** It is `DATETIME`, not `VARCHAR(10)`, because Figure 6.2.4.1 shows the time and the list is sorted by it.
5. **`User::authenticate()`.** It returns false when the stored password is empty. Table 4.1 step 4 says true, which would let anyone log into a Google-created account with any password.
6. **Not in the method tables but shown in Section 6.2:**
   - `ChildProfileController::deleteChild` (Fig. 6.2.1.9)
   - the login role selector (Fig. 6.2.1.2)
   - `CommunicationController::displayChildList`, `showUploadForm` (Figs. 6.2.3.1, 6.2.3.5)
   - `AnalyticsController::showDashboard` (Fig. 6.2.4.3)
   - `CommunicationBoardDA`
7. **Empty results.** `PictureCardDA::getCardsByCategory` and `CommunicationLogDA::retrieveLogs` return an empty list instead of NULL when nothing is found.
8. **Not built.** Section 5.1 mentions custom notification messages written by NGO staff, but there is no method or screen for it, so it is not built.

## 6. Known limits

- Logging out deletes the token cookie. A copied token still works until its 60-minute window ends, because there is no server-side block list.
- The Web Speech API voice depends on the browser and device. Chrome and Edge have English voices built in.

## 7. Features

**Parent portal**
- Register, log in (email or Google) and manage a profile with address
- Add child profiles, with an eligibility check for ages 18–24 months
- Take the M-CHAT-R screening and read the result and reports
- AAC communication board with picture cards, voice and history
- Notifications and follow-up reminders

**NGO staff portal**
- Dashboard, inbox and children records
- Statistics and reports, with export to Excel
- Edit the M-CHAT-R questions
- Manage therapists and send notifications

Available in English, Bahasa Melayu and Chinese.

## 8. Technology

- Laravel 11 (PHP 8.2 or newer) and Blade views
- MySQL database
- JWT login (firebase/php-jwt) and Google sign-in (Laravel Socialite)
- Web Speech API for the picture-card voices
- PHPUnit feature tests

## 9. Installation (Windows with Laragon)

1. Install Laragon (laragon.org) and Git.
2. Clone the project:

        git clone https://github.com/XuanYee06/Autism-Early-Screening-Support-System.git

3. Double-click `setup.bat` and wait until it says "Setup complete".
4. Optional: double-click `configure.bat` to enter Google sign-in keys and Gmail settings.
5. Double-click `start.bat`, then open http://127.0.0.1:8000

## 10. Demo account and tests

Parents register themselves. For the NGO portal, a demo staff account is created by the seeder:

- Email: `ngo.staff@aesss.test`
- Password: `ChangeMe123` 

Run the tests with:

        php artisan test

## 11. Project structure

| Folder | Purpose |
|---|---|
| `app/Models` | Entities such as User, Child, ScreeningTest |
| `app/DataAccess` | Database queries |
| `app/Http/Controllers` | Page and form logic |
| `resources/views` | Blade pages |
| `routes/web.php` | All routes |
| `database/migrations` | Table definitions |
| `lang` | Malay and Chinese translations |
| `tests/Feature` | Automated tests |