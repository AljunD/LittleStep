# LittleStep — Mobile (Guardian App)

Expo / React Native app (TypeScript) that guardians use to view their children's ECCD progress. It is a client of the LittleStep Laravel backend's guardian API (`/api/v1/guardian/*`). See [`../backend/README.md`](../backend/README.md).

**Stack:** Expo SDK 58, React Native 0.88, React 19, React Navigation (stack), `expo-secure-store`.

## Setup

1. Start the backend and make sure it is reachable from your device or emulator. For Laragon, that is `http://<host>/LittleStep/backend/public`.
2. Install dependencies:

   ```bash
   cd mobile
   npm install
   ```

3. Create `.env` from `.env.example` and set the backend's **public** URL. Do not add `/api`:

   ```bash
   # Physical device with Expo Go: use your computer's LAN IP
   EXPO_PUBLIC_API_URL=http://192.168.x.x/LittleStep/backend/public
   # Android emulator:
   # EXPO_PUBLIC_API_URL=http://10.0.2.2/LittleStep/backend/public
   ```

   In development, if this variable is unset, the app falls back to the Expo dev-server host plus `/LittleStep/backend/public`. Outside development, the URL must use HTTPS. Restart Expo after changing `.env`.

   On the web in development, the app calls its own origin instead, and the dev server forwards `/api`, `/privacy` and `/auth/forgot-password` to this URL (`metro.config.js`), because the page's Content-Security-Policy only allows its own origin.

4. Start the app:

   ```bash
   npx expo start      # then press a (Android), i (iOS), w (web), or scan the QR code with Expo Go
   ```

To sign in you need a guardian account created by a teacher in the web app, with a **verified** email.

## Scripts

| Command           | Description                    |
|-------------------|--------------------------------|
| `npm start`       | Start the Expo dev server      |
| `npm run android` | Start and open on Android      |
| `npm run ios`     | Start and open on iOS          |
| `npm run web`     | Start and open in the browser  |
| `npm run lint`    | Run ESLint (`expo lint`)       |
| `npx tsc --noEmit`| Type-check                     |

## Release builds and Google Play

- **App identity:** set in `app.json`. The name is **LittleStep**, and the Android package and iOS bundle ID are **`ph.littlestep.guardian`** (permanent once uploaded to Google Play). The deep-link scheme is `littlestep`.
- **Icons:** in `assets/images/` (app icon, Android adaptive and monochrome layers, splash, web favicon). They're made from the LittleStep mark; replace them with a higher-resolution logo when one is available.
- **Builds:** EAS Build profiles are in `eas.json`. `preview` makes an installable **APK** for testers; `production` makes the **AAB** for Google Play and raises the version code automatically.
  - The tester APK has ARM code only (the `env` setting in `preview`), which is what every Android phone uses, 32-bit and 64-bit. That keeps it at about 38 MB. Google Play builds each phone's download from the one AAB, so there is one app for every phone (see [Low-, mid- and high-end phones](#low--mid--and-high-end-phones)).
  - Both read `EXPO_PUBLIC_API_URL` from EAS environment variables (`eas env:create`), not from `.env`, so a build always points at the live **https** server.
  - A build without it shows "not connected to the server" instead of reaching a wrong address.
  - The project is linked to the Expo account **peinzein** (`owner` and `extra.eas.projectId` in `app.json`; builds at https://expo.dev/accounts/peinzein/projects/littlestep). `EXPO_PUBLIC_API_URL` is set to `https://littlestep.wasmer.app` for both profiles, and the Android signing keystore is stored by Expo.
  - Build a tester APK: `eas login` (or `eas login --device`, which signs in through a link in the browser), then `eas build -p android --profile preview`. When it finishes, the build page has the APK download link and a QR code to install it. The link expires after 14 days.
  - **What gets uploaded:** `eas build` uploads the repository from its root, with a one-commit copy of its git history, minus what `.easignore` (at the repository root) leaves out: that git copy (5 MB, holding every committed file), everything outside `mobile/`, generated folders such as `android/`, and secrets such as `.env` files and keys. That keeps the upload at about 1.3 MB (77 files). While `.easignore` exists, EAS ignores every `.gitignore` file (EAS CLI 28 on Windows skips the `.gitignore` files inside folders anyway, so without it the upload was 417 MB), so add any new secret file pattern to `.easignore` too.
- **iPhone (web app):** iOS can't install the APK, and the App Store needs a paid Apple Developer account. Instead, iPhone users open **https://littlestep.wasmer.app/app** in Safari and tap **Share → Add to Home Screen**. It opens full screen with the LittleStep icon. Like any web session, guardians sign in each time (no Remember me).
  - Every Wasmer deploy builds it (`backend/deploy/wasmer/build.sh` runs `expo export --platform web`). `experiments.baseUrl` in `app.json` (`/app`) sets the path, so `npm run web` also opens at `/app` locally.
  - `public/` holds the web page template (`index.html`: home-screen tags, a Content-Security-Policy that only allows the app's own origin, and the "Loading LittleStep…" message shown until the app has downloaded), `manifest.json` and the home-screen icons made from `assets/images/icon.png`.
  - The first visit downloads about 1.8 MB. To keep it small, import icons as `import Ionicons from "@expo/vector-icons/Ionicons"` (importing from `@expo/vector-icons` adds every icon set), and save photos and drawings as JPEG.
- **Privacy policy:** shown in the browser from the Login screen and Profile → Privacy Policy (`services/web-pages.ts`, which opens `<server>/privacy`).
- **Publishing:** see [`PLAY_STORE.md`](PLAY_STORE.md) for the full checklist: one-time setup commands, closed testing (12 testers for 14 days on new personal accounts), the demo account for reviewers, draft Data safety answers and the store listing text. Store graphics are in `store/`.

## Project structure

```
App.tsx                 Entry point: stack navigator and session restore on launch
screens/                One file per screen (Welcome, Login, SelectStudent, Dashboard, ECCDChecklist, Profile, ...)
services/guardianApi.ts All backend calls, token storage, response validation, error messages
types/                  Environment typings (EXPO_PUBLIC_API_URL)
hooks/use-app-theme.tsx Display mode (light / dark / system) context and persistence
constants/theme.ts      Colors, including the DarkColors palette
components/, hooks/     Shared UI helpers (bottom menu, pop-ups, child photo, log out, loading data)
```

The app does **not** use expo-router. Navigation is a single React Navigation stack defined in `App.tsx`, and new screens must be registered there.

- **Bottom menu:** `components/bottom-menu.tsx` (Home, ECCD Checklist, Profile). It returns to the screen that is already open instead of stacking a new copy, so Back from the ECCD Checklist or Profile always goes to the Dashboard.
- **Back on the web:** `hooks/use-browser-back.ts` gives the browser one history entry per open screen, so its Back button closes one screen instead of the whole app (closing the app would sign the guardian out).
- **Scrolling on the web:** `cardStyle: { flex: 1 }` in `App.tsx` keeps each screen as tall as the window. Without it, screens can't scroll in a browser.

## How it works

- **Startup:** while `restoreGuardianSession()` checks for a stored token and validates it against `/guardian/profile`, `App.tsx` shows the branded **Splash** (`screens/SplashScreen.tsx`: teal background, logo card and tagline) for at least 1.6 s. The whole app is wrapped in `SafeAreaProvider`, because the splash reads safe-area insets before the navigator mounts. Then the app opens:
  - **SelectStudent** for a guardian who is still signed in. If the saved sign-in can't be checked, e.g. without internet, it is kept, and SelectStudent shows the problem with a **Try again** button.
  - **Login** for everyone else who has opened the app before.
  - **Start** on the first launch: the same splash as a route, so the logo stays put while a **Let's Get Started** button fades in. Opening Login marks the intro as seen on the device (`services/device-preferences.ts`).
- **Welcome (onboarding):** reached from Start's **Let's Get Started**. It has three swipeable pages: Welcome to LittleStep, See every milestone, and Support learning at home. Each has an illustration ringed by ECCD domain badges, page dots, **Skip**, and **Next**. **Get Started** on the last page opens Login.
- **Select Student:** lists the guardian's children, with **Log Out** at the top. A guardian with one child goes straight to that child's Dashboard (unless they came from **Switch Student**, or still have to answer the temporary password reminder). Without a linked child, it says so and offers **Check again**.
- **Dashboard result card:** shows the latest **finished** evaluation (all 7 areas scored), so a result doesn't disappear when the teacher starts the next one. A line below then says how far the next evaluation is. Until one is finished, the card shows the one in progress.
- **Login errors:** a failed sign-in shows an alert card above the fields with a title and next step. The cases are: wrong email or password (fields outlined in red), email not verified, too many attempts, server unreachable, and session ended. The form shakes and the phone gives an error haptic. The shake is skipped when Reduce Motion is on. Editing a field clears its red outline.
- **Forgot password:** after asking, Login's **Forgot password?** opens the server's Forgot Password page in the browser (`services/web-pages.ts`). Once the new password is saved, that site's confirmation page has an **Open LittleStep App** button.
- **Logging out:** every log-out button asks first (`hooks/use-logout.tsx`), then revokes the token and returns to Login. The sign-in is removed from the device even if the server can't be reached.
- **Pop-ups:** ask questions with `AppDialog` (`components/app-dialog.tsx`) and show short messages with `showMessage()` (`services/message.ts`). `Alert.alert` shows nothing on the web.
- **API layer:** every request goes through `requestJson()` in `services/guardianApi.ts`. It applies a 15-second timeout, attaches the bearer token, and checks the response shape with runtime type guards. Failures are converted into a `GuardianApiError` with a plain message for the guardian (the `MESSAGES` list at the top of the file). Add new endpoints there rather than calling `fetch` from screens.
- **Tokens:** these are Sanctum tokens that expire after 12 hours, or after 30 days with **Remember me**. The password is never stored. With **Remember me**, the token is saved in the device's secure storage (iOS Keychain, readable only while the device is unlocked and never synced to other devices; Android Keystore). Otherwise it is kept in memory only. The checkbox appears only where secure storage is available, so it is hidden on web. If a stale or corrupted stored entry (e.g. after a reinstall) blocks saving or reading, it is deleted and the save is retried once. If the token still can't be saved, it is revoked on the server and the reason is shown. Any 401/403 response clears the stored token.
- **Child photos:** `ChildPhoto` (`components/child-photo.tsx`) shows them. They are protected by the same auth as the API. `getGuardianChildPhotoSource()` checks that the photo URL points to the configured backend, fetches the image with the bearer token, accepts only JPEG/PNG/GIF up to 5 MB, and returns a `data:` URI. The token never reaches `<Image>` or its cache, and this works on web, where images can't send auth headers. The Dashboard and student list show a spinner while a photo loads and the person placeholder if there's no photo or it fails to load. A failed photo doesn't block the rest of the screen.
  - Photos that loaded are kept in memory for 10 minutes (at most 6, emptied at every sign-in and sign-out), so going back and forth between screens doesn't download them again. A photo the teacher replaces shows up after those 10 minutes, or at the next sign-in. Missing or failed photos are asked for again each time.
  - A download cut off part-way (weak signal, or the 15-second limit) counts as failed: its size must match the server's `Content-Length`. On Android, Expo's `fetch` (which replaces React Native's in SDK 58) hands over a cut-off body as if it were complete, and that photo would otherwise show half grey.
  - On Android, `resizeMethod="resize"` decodes the photo at the size it's shown, not at full size.
- **Responsive layout:** screens work from small phones (320 pt) up to tablets and desktop browsers. `Layout` in `constants/theme.ts` sets the limits:
  - `maxContentWidth` (640) and `maxFormWidth` (380) center and cap content on wide screens, so phones look the same as before.
  - `compactHeight` / `smallWidth` switch on tighter spacing for short or narrow phones.
  - `tallHeight` (1000) marks screens taller than any phone, such as a tablet held upright. On a phone the Dashboard spreads its sections over the screen; on a taller screen it keeps them together at the top, without big empty gaps.
  - Every screen's main content scrolls when it doesn't fit (short phones, large system font sizes).
  - With a large system font, the Dashboard's score column grows with the text size (`fontScale` from `useWindowDimensions()`), so "Standard score" never splits inside a word, and development-area names wrap to two lines instead of being cut off.
  - The text boxes on Login and Change Password have `paddingVertical: 0`. With Android's default padding, large system text no longer fits inside the 50-point box; the box then keeps every drag that starts on it, and the screen can't be scrolled from there (on a small phone that hides the Save New Password button). Give new text boxes in a fixed-height box the same.
  - Android 15 and newer draw the app under the status bar. A control pinned to the top with `position: "absolute"` ignores `SafeAreaView`'s padding, so it adds `useSafeAreaInsets().top` itself (the Login back arrow does).
  - Login and Change Password stay above the keyboard.
  - Text is 12 pt or larger.
  - Sizes come from `useWindowDimensions()`, not a one-time `Dimensions.get()`, so they follow window resizes.
- **Development areas (Domain screen):** tapping a Recent Activity card on the Dashboard, or any of the 7 development areas on the ECCD Checklist screen, opens `screens/DomainScreen.tsx`. It shows:
  - an evaluation selector (1st/2nd/3rd Eval, with the date, or "Not yet"). It opens on the latest evaluation with a score for this area
  - the raw score, scaled score, and how many skills were assessed
  - the interpretation of the scaled score (e.g. "Average development"), with a "Why this result?" link
  - every checklist item with ✓ (present), — (not present), or a clock icon (not yet assessed), plus the teacher's comment
  - **Things to try at home:** the items marked — in the latest evaluation of this area
  - a "No results yet" panel when the teacher hasn't recorded that evaluation
  - loading and error-with-retry states, and pull-to-refresh

  Data comes from `getGuardianChildDomain()` (`GET /guardian/children/{id}/domains/{domain}`). Domain names, icons and colors live in `constants/eccd-domains.ts` (official Child's Record 2 order).
- **Why this result? (Insights screen):** the Dashboard's result card, the Domain screen's "Why this result?" link and each notification open `screens/InsightsScreen.tsx` at that evaluation. For each evaluation with a date, it shows:
  - the standard score and overall interpretation, or how many of the 7 areas are scored so far. A sum of scaled scores outside the official table shows as "below 37" or "above 138" (the API's `standard_score_label`, read through `standardScoreText()` in `services/guardianApi.ts`). The Dashboard's result card does the same.
  - notes, e.g. items not answered yet, or an age outside the 3y1m–5y11m range
  - the numbered scoring steps: age in 30-day months, age band, raw score, scaled score, sum, standard score
  - each area's ✓ count, scaled score and interpretation (tap an area to open it)
  - "Things to try at home" for every area
  - a note that results suggest development and are not a diagnosis

  Data comes from `getGuardianChildInsights()` (`GET /guardian/children/{id}/insights`). The text is produced by the backend expert system, so it always matches what the teacher sees. The screen is read-only.
- **Recent Activities:** the Dashboard shows the 3 domains the teacher updated most recently, newest first, with the date, using `recent_activity` from the dashboard API. Domains with nothing recorded are left out; when there are none at all, it says "Nothing recorded yet". The Dashboard reloads whenever it comes back into view and supports pull-to-refresh, so a new teacher entry moves that domain to the front.
- **Profile screens** (`screens/profile/`):
  - **Profile:** shows the signed-in guardian's name, email and relationship. Its **Session** card has **Switch Student** (back to Select Student) and **Log Out**, the same actions as the Dashboard quick actions.
  - **Guardian Details** and **Child Details:** show every stored field (contact number, address; birthday, school, both parents, siblings, birth order).
  - **Contact Us:** lists the teacher handling each child, with Call / Text buttons.
  - **Notifications:** one row per evaluation of each child, finished or in progress, with the time the teacher last recorded something in it, newest first. It's built from each child's dashboard (`rounds`), since there are no push notifications. Tapping a row opens **Why This Result?** at that evaluation.
  - **Language:** hidden, because the app is English-only for now. `LanguageScreen.tsx` (which saves English/Filipino on the device) is still in the code, but nothing opens it.
  - **Change Password** (`ChangePasswordScreen`):
    - The form takes the current password, a new password and its confirmation, each with a show/hide toggle.
    - It checks the server's rules before sending: at least 12 characters, at most 72 bytes, different from the current password, and the two new entries must match.
    - The server's own field errors appear under the matching input. The button shows "Saving..." while the request runs.
    - On success it shows a confirmation. The server keeps this session and signs out the guardian's other devices.
    - It calls `changeGuardianPassword()` (`PUT /guardian/password`).
- **Opening the app from the verification email:** the app's URL scheme is `littlestep` (`app.json`). After a guardian verifies their email, the backend's confirmation page opens `littlestep://login?verified=1`. In Expo Go it opens `exp://<host>:8081/--/login?verified=1`; set `GUARDIAN_APP_LOGIN_URL` on the backend to match.
  - **What handles it:** `linking` in `App.tsx` (native only) shows **Login** with "Your email is verified. Log in with your email and password to continue."
  - **What's accepted:** only the `login` path, and only the `verified=1` value. Other paths and query parameters are ignored, so a link can't open a protected screen or put its own text on screen.
  - **Already signed in:** the link is ignored (`hasGuardianSession()`).
  - **No automatic sign-in:** the guardian always signs in with their own password.
  - **After a password reset:** the page shown once a guardian has saved a new password has the same button, with a plain `littlestep://login` link.
  - **Back button:** when the app was opened straight on Login, Login has no back arrow.
  - **After changing the scheme:** rebuild development and store builds. Expo Go doesn't need a rebuild.
- **Temporary password reminder:** guardians start with a password their teacher set, usually a random temporary one shown to the teacher once.
  - **When it shows:** the login response's `must_change_password` is true until the guardian changes that password, so **Select Student** shows a pop-up asking them to change it (`components/password-reminder.tsx`).
  - **Its buttons:** **Change Password** opens the Change Password screen. **Remind me later** hides it until the next sign-in.
  - **Profile hint:** while the temporary password is still in use, Profile → Change Password says so.
  - **Where the state lives:** `guardianApi.ts` (`shouldShowPasswordReminder()`, `dismissPasswordReminder()`, `isUsingDefaultPassword()`).
  - **Storage:** with Remember me, the flag sits in secure storage next to the token, so the reminder returns after an app restart. Otherwise it is kept in memory. It is cleared on sign-out, on a 401/403, and once the password is changed.
  - **No hardcoded password:** the app never stores or compares passwords itself. The server's `must_change_password` decides.
- **Loading data on a screen:** use `useApiResource(loader)` (`hooks/use-api-resource.ts`).
  - It loads when the screen comes into view and provides `retry` and pull-to-refresh.
  - On a 401/403 it sends the guardian back to Login (`guardianApi` has already cleared the token). Screens that send data (like Change Password) get the same behavior from `useSessionEndedRedirect()`.
  - Pair it with `LoadingState` / `ErrorState` / `EmptyState` from `components/screen-state.tsx`, and with `ReadOnlyField` for detail rows. When reloading fails but something is already on the screen, keep it and show `RefreshNotice` above it ("This may be out of date"). Never show "no results" because of an error.
  - `services/format.ts` has the shared date and name formatting.
- **Display mode:** Profile → Display lets the guardian choose **Light** (default), **Dark**, or **System** (follows the device setting and updates live). The choice is held in `hooks/use-app-theme.tsx` (`AppThemeProvider` wraps the app in `App.tsx`) and saved on the device (SecureStore on iOS/Android, `localStorage` on web). Screens call `useAppTheme()` and apply `DarkColors` from `constants/theme.ts` when `isDark` is true. Light mode keeps each screen's original colors. Dark mode applies to every screen and the navigation background. On the illustrated screens (Welcome, Login, Select Student, Dashboard, ECCD Checklist), the artwork is dimmed and the logo sits on a light badge so it stays readable. Category and activity cards keep their pastel colors in both modes. New screens should follow the same pattern: import `useAppTheme()` and add `isDark && darkStyles.*` overrides.

## Low-, mid- and high-end phones

There is one app for every phone. The same build adjusts to the phone it runs on, so there is no separate "lite" version.

- **Supported:** Android 7.0 (API 24) and newer, 32-bit and 64-bit ARM phones, from small screens (480 × 800) up to tablets. iPhones and computers use the web app.
- **Download size:** Google Play builds each phone's download from the one AAB, with only that phone's chip type and picture sizes. The tester APK has both ARM chip types in one file.

**What keeps it light:**

- **No unused packages.** `react-native-reanimated`, `react-native-worklets`, `expo-image`, `expo-symbols` and `@react-navigation/bottom-tabs` were removed, with the Expo template files that used them; no screen used them. That is 5 fewer native libraries (about 5 MB of code per chip type) and 0.9 MB less JavaScript.
- **Pictures are decoded at the size shown.** `resizeMethod="resize"` is on the background pictures and child photos (Android only). Without it, Android decodes the full 1080 × 1920 Login background (about 8 MB of memory) even on a 480 × 800 phone.
- **Photos are downloaded once per sign-in** (see Child photos above), which saves mobile data.
- **Only the permissions it uses** (`android.blockedPermissions` in `app.json`; see [`PLAY_STORE.md`](PLAY_STORE.md)).
- Already in place: Hermes, React Native's New Architecture, R8 code shrinking in release builds, JPEG pictures, a single icon font, and animations on the native driver.

**Measured** on December 12, 2026 with release builds, on Android emulators on a laptop. Use the numbers to compare before and after, not as what a real phone will show.

| Phone | Android | Memory | Cores | Screen |
|---|---|---|---|---|
| Low end (`LittleStep_Low`, Nexus S profile) | 7.0, 32-bit | 1.5 GB | 2 | 480 × 800, 240 dpi |
| Mid range (`LittleStep_Phone`, Pixel 8 profile) | 16, 64-bit | 4 GB | 4 | 1080 × 2400, 420 dpi |
| High end / tablet (`LittleStep_Tablet16K`, Pixel Tablet profile) | 16, 64-bit, 16 KB pages | 4 GB | 4 | 2560 × 1600, 320 dpi |

| Memory used (total PSS, MB) | Low end, before → after | Mid range, before → after |
|---|---|---|
| Start screen | 50.6 → 44.7 | 69.1 → 58.9 |
| Login | 68.7 → 57.3 | 92.5 → 82.4 |
| Children list | 96.3 → 76.8 | 128.6 → 114.6 |
| Dashboard | 102.4 → 78.6 | 137.9 → 118.6 |
| Dashboard after 3 more visits | 111.4 → 85.9 | 146.8 → 124.7 |

- **App size:** native code per chip type 23.6 → 18.6 MB, JavaScript 2.9 → 2.0 MB. Tester APK (ARM) 38.4 MB; AAB 29.8 MB.
- **Photo downloads** to open the children list and the Dashboard, then come back to the Dashboard 3 times: 6 → 2.
- **Start time:** about the same as before. On the low-end emulator the first frame takes about 1.0 s and the Start button shows after about 3.8 s (that includes the splash's 1.6 s minimum and the button's fade-in); on the mid-range emulator 1.6 s and 4.6 s.

**Tested** on December 12, 2026 with release builds, on the three emulators above (the tablet in landscape and in portrait). Scripts on the laptop tapped through the app and took screenshots. Every check passed on every emulator:

- First launch and the introduction, Login, and a wrong password.
- Signing in with two children: the children list, the Dashboard, **Why this result?**, and the ECCD Checklist with one development area (Back returns to the Dashboard).
- Profile, Notifications, Contact Us, Personal Information, Guardian Details, Child Details and Change Password.
- Dark mode (Profile → Display), and logging out (it asks first).
- A temporary password with one child (the change-password reminder, then the Dashboard), and an account with no linked child (the message and **Check again**).
- System font at 130 %: Login, the children list, the Dashboard, Insights, the checklist, a development area, Profile, Guardian and Child Details, and Change Password. Long text wraps and the screens scroll, also when the drag starts on a text box; nothing is cut off.
- Slow and broken connections, on the low-end emulator:
  - On a slow EDGE connection (about 237 kbit/s, 80–400 ms delay) the children list showed in 4.4–4.9 s, the Dashboard in 1.9–2.5 s and Insights in 2.0–2.5 s, with 2 photo downloads.
  - With the server down, the Dashboard kept what it showed and added "This may be out of date", Insights showed "LittleStep is taking too long to answer" with **Try again**, and signing in showed "Can't sign in right now". When the server came back, **Try again** and pull-to-refresh worked.
  - A photo cut off mid-download shows the placeholder, not a half-grey picture.

After hours of use, the Android 16 emulators sometimes stopped connecting for about 20 seconds; other programs on the emulator stalled too. The app showed "taking too long" as designed. Restarting the emulator fixed it.

**Rules for new code:**

- Add a package only when a screen uses it, and remove it when nothing does. Every native package adds code to every phone's download, even if nothing calls it.
- Give big pictures and photos `resizeMethod="resize"`, and save them as JPEG no bigger than needed (the largest, the Login background, is 1080 × 1920).
- Keep `useNativeDriver: Platform.OS !== "web"` on animations, as the Login shake and the splash do.
- Check new screens on the low-end emulator (small screen, little memory), on the tablet emulator in both orientations, and with the system font at its largest.

## Expo documentation

This project targets Expo SDK 58. Use the versioned docs at https://docs.expo.dev/versions/v58.0.0/, because APIs differ between SDK versions.
