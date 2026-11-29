---
title: Display Settings and Features
description: Customize kiosk appearance, calendar views, weather, rotation, screensaver, night mode, and paired displays.
group: User Guides
icon: cog-6-tooth
order: 2
tags: [kiosk, calendars]
---

# Display Settings and Features

Once you have [paired a kiosk display](/docs/users/kiosk/getting-started), you
can preview how it fits your screen and customize how it looks and behaves from
**Kiosk** in the main sidebar.

## Preview your kiosk

Open **Kiosk → Preview** to test your kiosk layout from any computer before
mounting a tablet or monitor:

- Enter the display's **Width** and **Height** in pixels (defaults to `1020` by
  `600`).
- Use the swap button beside the size fields to switch between landscape and
  portrait dimensions.
- The badge next to **Open preview** shows the current zoom percentage when the
  preview is scaled down to fit your browser window.
- Select **Open preview** to open the live kiosk view in a new browser tab.

## Configure kiosk settings

Open **Kiosk → Settings** and select **Save** after making changes.

### Who can change which settings

- **Owners and Admins** can change all kiosk settings, including timezone, week
  start, appearance, calendar view, event style, rotation, weather address, and
  paired displays.
- **Members** can change **Screensaver**, **Return to calendar**, and **Night
  mode**.

### Timezone, week start, and appearance

- **Timezone** controls the kiosk clock, when daily routines roll over at
  midnight, and calendar event times.
- **Week starts on** sets the first day of the week (`Sunday` through
  `Saturday`) for the kiosk calendar.
- **Appearance** sets the kiosk theme to **Light**, **Dark** (default), or
  **System**, independent of your personal browser appearance setting.

### Calendar layout and event style

- **Calendar opens on** chooses the default calendar view when the kiosk loads:
  - **Automatic** opens **Month** on large displays (at least 1280px wide) and
    **Week** on smaller screens.
  - Choose **Day**, **Week**, or **Month** to always open in that view.
- **Event style** controls how calendar event cards are colored:
  - **Stripe** shows a neutral card with a colored left border.
  - **Tinted** adds a soft color wash matching the feed color.
  - **Filled** fills the entire card with the feed color and adjusts text
    contrast automatically.

![The same kiosk events in the Stripe, Tinted, and Filled event styles, from left to right.](/images/kiosk/display-settings/kiosk-event-styles.png)

From left to right: **Stripe**, **Tinted**, and **Filled**.

### Rotation

If your tablet or wall display ignores browser or operating-system orientation
settings, choose **0°**, **90°**, **180°**, or **270°** under **Rotation** to
rotate the entire kiosk interface inside the browser.

### Weather

Enter a location under **Address for weather** (address, city, state, and ZIP)
to show current temperature, weather conditions, and daily high and low
temperatures in the kiosk sidebar and on the screensaver. Weather refreshes
every 30 minutes.

Pick the address from the suggestions that appear as you type, so the kiosk can
find its location. The address is optional: leave it blank, or clear it, to hide
the weather.

> [!NOTE]
> If you self-host SunnyHome, the weather tile requires `OPENWEATHER_API_KEY`
> and address autocomplete requires `MAPBOX_API_KEY`. See
> [Host Your Own SunnyHome](/docs/users/self-hosting#optional-services).

### Screensaver, Return to calendar, and Night mode

- **Screensaver** dims into a full-screen clock, date, weather summary, and
  **Next up** calendar event after the chosen idle period (**Never**, or 1 to
  30 minutes; default **5 minutes**). The display shifts slightly every minute
  to help reduce screen burn-in. Tap anywhere to wake it.
- **Return to calendar** switches the kiosk back to today's calendar after the
  chosen idle time (**Never**, or 5 to 60 minutes; default **10 minutes**).
- **In-progress routine hold:** While the kiosk **Routines** board has a
  routine that is partway done, both **Screensaver** and **Return to calendar**
  wait 30 minutes instead so the screen stays up while someone finishes their
  steps.
- **Night mode** replaces the regular screensaver with a dim red clock on a
  pure black background between the **Starts** and **Ends** times you set
  (defaults to `22:00` to `06:00`).

![The kiosk screensaver with a clock, the date, and the next event, beside the dim red night mode clock.](/images/kiosk/display-settings/kiosk-screensaver-and-night-mode.png)

The screensaver (left) and night mode (right).

### Paired displays

At the bottom of **Kiosk → Settings**, **Paired displays** lists every device
currently paired with the team along with when it was paired and last seen.
Team owners and admins can select **Forget** on any display to disconnect it
and send it back to the QR pairing screen.

## Use the kiosk calendar

On the display, select **Calendar** in the kiosk sidebar:

- Switch between **Day**, **Week**, and **Month** views, or use the arrows and
  **Today** to move through dates.
- Open the feed filter menu in the header to temporarily hide or show
  individual calendar feeds.
- When a calendar feed matches a team member's email address as an attendee,
  invitations awaiting a response appear with a dashed outline, and declined
  events appear crossed out (and are hidden from the screensaver's **Next up**
  preview).
- If one or more feeds fail to refresh, a warning icon appears in the calendar
  header listing the affected feeds. See
  [Calendar Feeds](/docs/users/kiosk/calendar-feeds) to troubleshoot or update
  the feed URL.

![The kiosk week view with the feed filter open, a pending invitation with a dashed edge on Thursday, and a declined event crossed out on Wednesday.](/images/kiosk/display-settings/kiosk-calendar-invitations.png)

> [!NOTE]
> The **Meals** item in the kiosk sidebar is a placeholder for upcoming meal
> planning features.
