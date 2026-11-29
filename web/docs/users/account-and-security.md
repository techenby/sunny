---
title: Account and Security
description: Update your profile, change your password, set up two-factor authentication or passkeys, choose a theme, and delete your account.
group: User Guides
icon: shield-check
order: 7
tags: [account, security]
---

# Account and Security

Manage your personal account details, sign-in security, and theme preferences
from **Settings** in your account menu at the bottom of the sidebar.

## Profile and email

Open **Settings → Profile** to update your **Name** or **Email** address, then
select **Save**.

If you change your email address, SunnyHome marks the new address unverified
and sends a new verification link. Open that link to confirm the change.

## Change your password

1. Open **Settings → Security**.
2. Enter your **Current password**, **New password**, and **Confirm password**.
3. Select **Save**.

> [!IMPORTANT]
> Changing your password automatically signs out every other browser session,
> HTTP API token, and connected AI assistant so only your current session stays
> active.

## Two-factor authentication (2FA)

Two-factor authentication adds a six-digit code from an authenticator app
(such as 1Password, Authy, Google Authenticator, or Apple Passwords) whenever
you sign in with your password.

1. Open **Settings → Security**.
2. Under **Two-factor authentication**, select **Enable 2FA**.
3. Scan the QR code with your authenticator app, or enter the setup key
   manually.
4. Enter the six-digit code from your authenticator app to confirm setup.

Once enabled, view and save your **recovery codes** in a safe place. Each
recovery code can be used once to sign in if you lose access to your
authenticator app. You can regenerate recovery codes or select **Disable 2FA**
from the same section later.

> [!TIP]
> On the SunnyHome mobile app, two-factor authentication works at sign-in with
> either an authenticator code or a recovery code, but enabling, disabling, or
> regenerating recovery codes must be done on the website.

## Passkeys

Passkeys let you sign in on the web without typing a password, using Face ID,
Touch ID, Windows Hello, or a hardware security key.

1. Open **Settings → Security**.
2. Under **Passkeys**, select **Add passkey**.
3. Give the passkey a recognizable **Passkey name** (for example, `MacBook Pro`
   or `iPhone`).
4. Select **Register passkey** and follow your browser or device prompt.

Each saved passkey shows when it was added and when it was last used. Use the
trash button next to a passkey and confirm **Remove passkey** to revoke it.

If your browser does not support WebAuthn passkeys, SunnyHome lets you know on
the Security page.

## Appearance

Open **Settings → Appearance** to switch between **Light**, **Dark**, and
**System** themes. This preference is saved in your current browser and is
separate from a [kiosk display's appearance](/docs/users/kiosk/display-settings).

## Delete your account

You can permanently delete your account from **Settings → Profile** (or from
**Settings → Delete account** in the mobile app):

1. Scroll to **Delete account**.
2. Select **Delete account**, enter your current password, and confirm.

What happens when your account is deleted:

- Your account, your personal team, and any other teams where you are the only
  member are permanently deleted along with all of their recipes, inventory,
  lists, routines, and photos.
- In shared teams that have other members, your personal lists and routines are
  deleted, while shared household items stay with the team.

> [!WARNING]
> If you are the **Owner** of a shared team that still has other members,
> SunnyHome blocks account deletion until you open **Manage teams** and either
> transfer ownership to another member (**Make owner**) or remove the remaining
> members.

> [!DANGER]
> Account deletion is permanent and cannot be undone.
