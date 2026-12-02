# SunnyHome

SunnyHome keeps a household's things, recipes, lists and routines. The phone app works offline and keeps its copy in step with the server.

## The phone and the server

**Server**:
The SunnyHome web app that holds each team's data, which the phone keeps in step with.
_Avoid_: Sunny, the backend, the API

**Local change**:
A change someone makes on the phone, which the phone shows straight away and keeps until the **Server** accepts it.
_Avoid_: pending write, offline edit, draft

**Queued change**:
A **Local change** still waiting in the **Outbox** to reach the **Server**.
_Avoid_: unsent write, pending change

**Refused change**:
A **Queued change** the **Server** turned down. The person can read why and discard it, which puts back what the **Server** has.
_Avoid_: failed write, rejected write, error

**Outbox**:
The phone's ordered list of **Queued changes**.
_Avoid_: queue, pending writes

**Server-only action**:
Something the phone can't do on its own, which changes nothing until the **Server** answers (copying or moving to another team, a share link, an invite).
_Avoid_: online action, server call

**Sync**:
Sending the **Outbox** to the **Server** and taking back the **Server**'s latest copy of the team's data.
_Avoid_: push, refresh, upload
