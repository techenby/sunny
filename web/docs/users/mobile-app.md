---
title: Mobile App
description: Use SunnyHome on iOS and Android with offline support, Cook mode timers, bulk photo scanning, and QR label printing.
group: User Guides
icon: device-phone-mobile
order: 8
tags: [mobile, offline]
---

# Mobile App

The SunnyHome mobile app brings your household's routines, lists, recipes,
calendars, and inventory to iOS and Android phones. It stores a local copy of
your household data so you can keep using SunnyHome even when you are offline,
such as in a grocery store, basement, or garage.

The mobile app is designed for phones in portrait orientation and connects to
`sunnyhome.app`. If you self-host SunnyHome, see
[Host Your Own SunnyHome](/docs/users/self-hosting#connect-ai-assistants-and-the-mobile-app).

## Get around the app

After signing in (and completing the first-time home setup if your account is
new), five tabs appear along the bottom:

- **Summary** shows pending team invitations, **Coming up** events for today
  and tomorrow, recent recipes, and recent inventory items. Pull down to sync
  right away, tap the gear icon for **Settings**, or use the **+** menu for
  quick actions (**New recipe**, **Add to inventory**, **Bulk add**).
- **Today** shows the day's calendar events and active routines. Use
  **Previous day**, **Today**, and **Next day** to browse up to 7 days back and
  8 days forward, or select **All routines** to create and edit routines and
  their steps.
- **Inventory** browses **Places in your home** and **Not in a place yet**,
  searches item names and extra detail values, scans QR labels, and opens
  **Recently deleted**.
- **Recipes** searches your cookbook, imports recipes from URLs, starts **Cook**
  mode, remixes recipes, and shares public links.
- **Lists** manages **To-do**, **Shopping**, and **Wish list** items with fast
  inline entry and optional links on wish lists.

## Offline mode and syncing

SunnyHome keeps a local database and thumbnail cache on your phone. Changes you
make offline are queued automatically and synced as soon as you have a
connection.

### What works offline

- Viewing synced teams, recipes, inventory items and photos, lists, routines,
  **Today** and **Tomorrow** routine schedules, and the last synced calendar
  events.
- Creating, editing, deleting, moving, and reordering inventory items and
  photos, restoring or permanently deleting items in **Recently deleted**, and
  using **Bulk add**.
- Creating, editing, remixing, and deleting recipes, and using **Cook** mode.
- Creating, editing, checking off, unchecking all, and deleting list items and
  lists.
- Creating, editing, and reordering routines and steps, and checking off steps
  for today or past days.
- Generating inventory QR code labels.

### What requires a connection

- Signing in, registering, verifying your email, or resetting your password.
- Changing your profile, password, or deleting your account.
- Team management (creating or renaming a team, changing timezone or week
  start, inviting members, accepting or declining invitations, changing roles,
  or leaving a team).
- Importing a recipe from a URL, turning a public recipe link on or off, saving
  a shared recipe, or copying a recipe to another team.
- Inventory **Make copies** and **Move to another team**.
- Adding, editing, or removing calendar feeds, refreshing calendar events, and
  viewing routine days beyond today and tomorrow.

### When syncing happens

The app syncs automatically when you open a screen with stale data, every 60
seconds while active, right after you save a change, and periodically in the
background. Pull down on **Summary** (or **Calendar**) whenever you want to
force a sync.

If the server rejects a change that was saved while you were offline—for
example, because an item was deleted on another device—a **Not saved** card
appears on that record explaining why. You can edit the record to try again or
select **Discard change** to revert it.

## Bulk add to inventory

**Bulk add** lets you photograph several belongings in a row and file them into
the same place or storage container at once:

1. Open **Inventory** and select **+ → Bulk add** (or **+ → Bulk add** from
   **Summary**).
2. Choose where the items belong under **Adding to**.
3. Select **Take photos** or **Choose photos** (up to 5 photos at a time from
   your library).
4. Review each item's name and quantity, edit anything that needs adjustment,
   and confirm to add them all.

Your work stays saved as a draft per team until you submit it or choose
**Start over**.

- **Continuous camera (iOS):** Taking photos keeps the camera open between
  shots and includes a **+1** button to add another copy of the item you just
  photographed without taking a second photo.
- **Optional name suggestions (iOS 27 with Apple Intelligence):** Off unless
  you turn on **Suggest names from photos** in **Settings → Privacy**. The
  setting only appears on iPhones that support it. When it's on, SunnyHome runs
  on-device to suggest a name, category, and quantity for each photo. Photos
  never leave your device for identification. You can also add an optional hint
  under **What are you scanning?** to improve suggestions. When it's off, you
  name each item yourself.

## Scan and print inventory labels

Every synced inventory entry has its own scannable QR label:

- **Print a label:** Open an inventory entry, open the **More (…)** menu, and
  select **Print label**. From there you can **Copy name**, **Copy link**, or
  **Share for printing** to send the QR image to a label printer app (such as
  Niimbot) or AirPrint. New items created offline show **Print label** once they
  have synced.
- **Scan a label:** Tap **Scan label** in the **Inventory** search bar and point
  your camera at a SunnyHome QR label. SunnyHome switches to the right team
  automatically and opens the entry. If the item was moved to **Recently
  deleted**, SunnyHome tells you and offers a shortcut to open it there.

## Cook mode on mobile

Open any recipe with ingredients or instructions and select **Cook** to launch
a hands-free cooking view:

- Your screen stays awake automatically (**Screen stays on**) until you leave
  Cook mode, and your progress is saved locally for 12 hours.
- **Prep** lets you adjust **Servings** to scale ingredient amounts and check
  off ingredients as you gather them.
- **Cook** steps through instructions one at a time and automatically detects
  durations (up to 4 hours) to offer one-tap **Start timer** buttons.
- Running timers schedule a local notification when time is up—tapping the
  notification returns you to Cook mode. On **iOS**, running timers also appear
  as a **Live Activity** countdown on your Lock Screen and Dynamic Island.

## Calendar on mobile

Tap **Coming up** on **Summary** to open the **Calendar** agenda, which shows
the next six weeks (42 days) of events from your team's connected iCal feeds.

Open **More (…) → Calendars** to add, edit, or remove calendar feeds directly
from your phone. Like on the kiosk, calendar events in SunnyHome are read-only.

## Settings, appearance, and privacy

Tap the gear icon on **Summary** to open **Settings**:

- Switch teams, accept or decline pending invitations, create a **New team**, or
  open your current team's settings (rename, timezone, week start, members, and
  invitations).
- Update your **Account** name or email, change your **Password**, **Log out**,
  or **Delete account**.
- Under **Privacy**, choose whether to **Suggest names from photos** in Bulk
  add (on supported iPhones) and whether to **Share crash reports**. Both are
  off by default.
- The app automatically follows your phone's system light or dark appearance.

## What still requires the website

A few account and household tasks open the SunnyHome website in an in-app
browser or must be done on the web:

- Setting up or managing **Two-factor authentication**, **Passkeys**, and
  **API tokens / AI assistants** (linked via **Settings → Security settings**).
- Transferring team ownership (**Make owner**) or **deleting a team** (linked
  via **Team Settings → Open team page**).
- Pairing and configuring a [kiosk display](/docs/users/kiosk/getting-started).
