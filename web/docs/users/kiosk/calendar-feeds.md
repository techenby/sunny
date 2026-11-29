---
title: Calendar Feeds
description: Add Proton Calendar, Google Calendar, or other iCal feeds to your kiosk, Dashboard, and mobile app.
group: User Guides
icon: calendar-days
order: 3
tags: [kiosk, calendars, mobile]
---

# Calendar Feeds

Calendar feeds display events from an external calendar across SunnyHome—on your
kiosk **Calendar**, the kiosk screensaver (**Next up**), the main app
**Dashboard** (**Coming up**), and the **mobile app**. Each feed needs an
iCalendar (`.ics`) URL from your calendar provider.

Calendar feeds are read-only. Changes made in SunnyHome do not update the
original calendar. SunnyHome refreshes feeds every 15 minutes, so new or edited
events may take a short time to appear. Each team can connect up to 25 calendar
feeds.

> [!WARNING]
> Treat a calendar feed URL like a password. Anyone with the URL may be able to
> view your calendar. Do not paste it into email, chat, or other public places.

## Add a feed

1. Open **Kiosk** from the sidebar.
2. Select **Calendar** in the Kiosk configuration sidebar.
3. Select **Add feed**.

> [!TIP]
> You can also add, edit, or remove calendar feeds from the
> [mobile app](/docs/users/mobile-app#calendar-on-mobile) under **Calendar →
> More (…) → Calendars**.

![The Calendar feeds page with the Add Calendar Feed button highlighted.](/images/kiosk/calendar-feeds/kiosk-calendar-feeds.png)

Enter the following details:

- **Name**: A recognizable name, such as `Personal`, `Family`, or `Work`.
- **URL**: The iCalendar URL copied from Proton Calendar, Google Calendar, or
  another calendar provider. You can paste a `webcal://` or `webcals://` link
  as it is; SunnyHome saves it as `https://`.
- **Color**: The color used for this feed's events on the kiosk.

![The Add Feed form with fields for a name, URL, and color.](/images/kiosk/calendar-feeds/kiosk-add-feed.png)

Select **Create** to add the feed. Repeat these steps for each calendar you
want to display.

## Get your calendar URL

Choose your calendar provider below for step-by-step instructions.

::: tabs group="calendar-provider"
--- Proton Calendar

1. Open [Proton Calendar](https://calendar.proton.me/).
2. Under **My calendars**, open the menu next to the calendar you want to add.
3. Select **Share**.

![The Share option in a Proton Calendar menu.](/images/kiosk/calendar-feeds/proton-share-menu.png)

4. Select **Share with anyone**.

![The Proton Calendar sharing dialog with Share with anyone selected.](/images/kiosk/calendar-feeds/proton-share-with-anyone.png)

5. Choose the access level for the feed. **Full view** includes event details;
   use a more limited option if the kiosk should only show availability.
6. Optionally enter a label so you can identify the link later.
7. Select **Create**.

![The Proton Calendar form for creating a public calendar link.](/images/kiosk/calendar-feeds/proton-create-public-link.png)

8. Select **Copy link**.

![The generated Proton Calendar link and Copy link button.](/images/kiosk/calendar-feeds/proton-copy-link.png)

Return to SunnyHome's **Add Feed** form, paste the link into **URL**, choose a
name and color, and select **Create**.

![A Proton Calendar URL entered in the kiosk Add Feed form.](/images/kiosk/calendar-feeds/kiosk-add-proton-feed.png)

--- Google Calendar

Google Calendar must be opened in a desktop browser to copy an iCal address.

1. Open [Google Calendar](https://calendar.google.com/).
2. Under **My calendars**, open the menu next to the calendar you want to add.
3. Select **Settings and sharing**.

![The Settings and sharing option in a Google Calendar menu.](/images/kiosk/calendar-feeds/google-settings-and-sharing.png)

4. Scroll to **Integrate calendar**.
5. Under **Secret address in iCal format**, select the copy button.

![The Google Calendar Integrate calendar section with the secret iCal address.](/images/kiosk/calendar-feeds/google-secret-ical-address.png)

> [!TIP]
> Use the **Secret address in iCal format** unless you intentionally made the
> calendar public. The public iCal address does not work for a private
> calendar.

Return to SunnyHome's **Add Feed** form, paste the address into **URL**, choose
a name and color, and select **Create**.
:::

## Troubleshoot failing feeds

If SunnyHome cannot fetch a feed, it displays a **Failing** badge and error
message on the **Kiosk → Calendar** configuration page (as well as a warning
indicator in the kiosk calendar header and mobile Calendar view). Common causes
include:

- Using Google Calendar's public iCal URL instead of the **Secret address in
  iCal format** for a private calendar.
- A revoked or expired sharing link in your calendar provider.

Edit the feed to paste a fresh URL, or remove the feed if you no longer use it.

## Remove access

Removing a feed stops SunnyHome from displaying it, but does not invalidate
the feed URL. If a URL was exposed or should no longer work, revoke or reset it
in Proton Calendar or Google Calendar as well.
