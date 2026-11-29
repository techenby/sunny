---
title: Teams and Households
description: Separate household data, invite people, manage roles, transfer ownership, and leave or delete teams.
group: User Guides
icon: users
order: 6
tags: [household, teams]
---

# Teams and Households

A team is a shared SunnyHome workspace. Recipes, inventory, routines, lists,
calendar feeds, and kiosk settings belong to a team so different households or
groups can keep their information separate.

Every account starts with a **Personal** team. You can also create or join other
teams (each account can own up to 10 teams).

## Switch teams

Use the team switcher near the top of the main sidebar, then select the team
you want to use. SunnyHome updates the page to show that team's information.

Always check the current team before adding or editing shared information. API
and MCP actions also use the account's currently selected team unless their
documentation says otherwise. If you ask a connected AI assistant to switch
teams, your current team in the web app changes too; see
[Connect an AI Assistant](/docs/users/ai-assistants).

## Create a team

You can create a team from the team switcher or from **Settings → Teams**:

1. Select **New team**.
2. Enter a team name.
3. Select **Create team**.

The creator becomes the team's **Owner** and SunnyHome switches to the new team.

## Invite someone

1. Open **Settings → Teams**.
2. Open the team you manage.
3. Select **Invite member**.
4. Enter the person's email address and choose **Admin** or **Member**.
5. Select **Send invitation**.

Invitations expire after three days. The recipient must sign in with the same
email address that received the invitation and verify it. Pending invitations
appear automatically on the recipient's **Dashboard** (and in the mobile app's
**Summary** and **Settings** screens), where they can accept or decline. After
accepting, SunnyHome switches their account to the joined team.

A pending invitation can be cancelled from the team's settings page.

## Understand roles

| Role | Access |
| --- | --- |
| Owner | Full control: manage member roles, transfer ownership, remove members, manage all kiosk settings and paired displays, and delete the team. |
| Admin | Can rename the team, create or cancel invitations, and manage all kiosk settings and paired displays. |
| Member | Can use all shared household features (recipes, inventory, routines, lists, calendar feeds) and adjust kiosk screensaver, return-to-calendar, and night mode settings. Cannot manage team settings or members. |

Only the **Owner** role is protected from reassignment or removal. Owners can
change another person's role or remove them from the team.

## Transfer ownership

On a non-personal team, the current **Owner** can transfer ownership to another
member from the team's settings page by choosing **Make owner** for that member.
The new owner gains full control, and the previous owner becomes an **Admin**.

If you want to [delete your account](/docs/users/account-and-security#delete-your-account)
while you are the owner of a shared team that still has other members, you must
transfer ownership or remove the remaining members first.

## Leave a team

Members and Admins on a non-personal team can leave it from **Settings → Teams**
(or from **Team Settings** in the mobile app). Leaving switches your account
back to your personal team and removes your access to the shared team.

Personal teams cannot be left or deleted.

## Delete a team

Team owners can delete a non-personal team from its settings page on the
website. Type the team's exact name to confirm. Deleting a team permanently
removes its shared data and deletes its memberships. Anyone who was actively
using that team is switched to another available team, usually their personal
team.

> [!DANGER]
> Team deletion is destructive and cannot be undone. Review the confirmation
> carefully before continuing.
