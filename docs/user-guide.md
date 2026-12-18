# User guide

This guide is for the five demonstration roles on the fictional vessel **MV Northern
Resolute**. All data is synthetic.

## Sign in

1. Open the application and sign in at `/login`.
2. Use one of the seeded accounts:

   | Role | Email |
   |---|---|
   | Chief Engineer | `chief@cmms.test` |
   | Technician | `technician@cmms.test` |
   | Viewer | `viewer@cmms.test` |
   | Storekeeper | `storekeeper@cmms.test` |
   | Maintenance Supervisor | `supervisor@cmms.test` |

3. The password is the value configured in `CMMS_DEMO_PASSWORD` for the environment.
   It is not stored in the repository; use the credentials provided through the approved
   private channel. All five seeded accounts share `CMMS_DEMO_PASSWORD`; separate
   per-account credentials are recommended for any real deployment.
4. After five failed attempts from the same email and address, login is rate limited
   for a minute.
5. Use **Sign out** in the header when switching roles.
6. Inactive accounts cannot sign in. If an account is made inactive, its existing
   session is ended on the next request and remember-me cookies are rejected.

The header shows only the sections your role can use. Hidden buttons are not the
security boundary: direct requests are also rejected.

## In-app Help

Every role has a **Help** item at the bottom of the sidebar (top row on mobile)
leading to `/help` — the in-app **Help & User Guide**. It contains nine topics
(getting started, assets, maintenance plans, work orders, spares, meter readings,
reports and history, roles and permissions, troubleshooting) with numbered
step-by-step instructions, real success and error message examples, and a search
box. Actions your role may perform are marked **✓ For your role**; nothing is
hidden from any role. This repository guide remains the full written reference;
the in-app page is the quick, always-available version and never duplicates the
enforced permissions — it mirrors them.

## Chief Engineer

### Review the dashboard

The dashboard shows plan due states and work-order counts. **Due** and **Overdue** are
separate buckets; a dual-trigger plan is counted once. **Incomplete** means a required
baseline or meter reading is missing, not that the plan is up to date.

Only the Chief Engineer sees the **Recent activity** card with the latest audit events;
other roles do not see that card and cannot open the audit trail.

### Create or edit an asset

1. Go to **Assets** → **New asset**.
2. Enter code, name, subsystem, location, criticality and service status.
3. Tick **running-hour meter** for machinery whose maintenance is hour-based.
4. The meter box cannot be unticked while meter readings or running-hour/dual-trigger
   plans exist for the asset. It can be unticked when only calendar plans exist.
5. Save. The asset page lists its plans and latest reading.

### Create or edit a maintenance plan

1. Go to **Plans** → **New plan**.
2. Choose the asset and trigger:
   - **Calendar**: interval days and last completed date.
   - **Running hours**: interval hours and last completed hours.
   - **Dual**: both.
   Running-hour and dual plans require an asset with a running-hour meter; calendar
   plans may use an asset without a meter. Switching an existing plan to running-hour or
   dual on a meterless asset is rejected with an asset field error.
3. Complete the task description. A dual plan cannot be saved or activated while a
   baseline is missing; the field is highlighted.
4. Save. The plan page shows the computed status and next threshold.

### Create and assign a work order

1. Open a plan with status due, overdue or incomplete.
2. Under **Work orders**, choose an **active** Technician and create the order. The
   list excludes inactive users and other roles; direct requests with any other
   assignee are rejected with an `assigned_to_id` error.
3. A plan can have only one active order. A second attempt is refused with a clear
   message; the database enforces the same rule.

### Return work

1. Open the submitted order.
2. Enter a return reason and choose **Return to in progress**.
3. The previous submission is retained with the reason; the technician can resubmit.

### Approve and close

1. Check the completion date, hours and evidence on the submitted order.
2. Choose **Approve and close** and confirm.
3. The plan baseline moves to the **actual** completion values. The order becomes
   read-only history and appears under **History**.

Closing twice is refused; the baseline does not move twice.

### Spares

- **Spares** lists balances, reorder levels and low/out-of-stock badges.
- Open an item to see movements. Use **Record a receipt** or **Correct stock level**.
- Corrections require a reason and are audited. Balances cannot go negative.

### Audit and exports

- **Audit** shows actor, action, record, reason and changes. Only the Chief Engineer
  can see it.
- CSV links export plans, work orders, spares, history and the audit trail.

## Technician

### Start and complete work

1. Open **Work orders**; only orders assigned to you are listed for action.
2. Open the order and choose **Start work**.
3. When finished, choose **Submit for approval** and provide:
   - completion date;
   - running hours at completion (required for hour-based plans);
   - completion evidence.
4. If the Chief Engineer returns it, the reason is shown and you can resubmit.

You cannot close an order, return it, manage plans/assets or change stock balances.

### Record a meter reading

1. Go to **Meter readings**.
2. Choose an asset with a running-hour meter, enter the cumulative hours and the
   reading time. Assets without a running-hour meter are not listed and direct requests
   for them are rejected with an `asset_id` error.
3. A reading lower than the previous accepted value is rejected. Ask the Chief
   Engineer to record an explained correction if the meter was replaced.

### Issue a spare

1. Open a spare item, choose an active work order, quantity and optional note.
2. The issue is refused if the quantity exceeds the balance.

## Viewer

- Can read the dashboard, assets, plans, work orders, spares, meter readings and
  closed history.
- Cannot create, edit, start, submit, return, close, issue, receive, correct or open
  the audit trail.
- Direct write requests return 403 and leave data unchanged.

## Storekeeper

*(Lecturer-approved Stage 1 scope change.)*

- Can receive stock on any spare item (quantity and optional reference note).
- Can correct a stock level with a mandatory `reason`; without one the form is
  rejected and the quantity is unchanged.
- Can issue spares against **any** active work order, not only one assigned to them.
- Can read the dashboard, assets, plans, work orders, spares, meter readings and
  history pages.
- Cannot create, assign, start, submit, return or close work orders, edit plans or
  assets, record meter readings, or open the audit trail. Direct requests return 403
  and leave data unchanged.

## Maintenance Supervisor

*(Lecturer-approved Stage 2 scope change.)*

- Can **assign and reassign** a work order while it is `open` or `in_progress`, and
  only to an active Technician. Inactive users and users with any other role are
  rejected with a field error.
- Can **return** a `submitted` work order to `in_progress` with a mandatory reason;
  the return is written to the audit trail.
- Can read every page except the audit trail, and can export the CSV reports.
- Cannot **close** work orders — closure and the maintenance baseline stay with the
  Chief Engineer. Cannot create, start or submit work orders.
- Cannot manage assets, maintenance plans, stock or meter readings. Direct requests
  return 403 and leave data unchanged.

## Common validation messages

| Message area | Meaning |
|---|---|
| `last_completed_hours` / `last_completed_on` | A dual or hour/date trigger is missing its baseline. |
| `completion_evidence` | Submission needs a description of the work and result. |
| `completed_hours` | Hour-based plans need the actual running hours at completion. |
| `reason` | A return needs a non-empty explanation. |
| `reading_hours` | The new cumulative reading is lower than the accepted one. |
| `asset_id` | Running-hour and dual plans need an asset with a running-hour meter; meter readings need an asset with a running-hour meter. |
| `has_running_hour_meter` | The running-hour meter cannot be removed while meter readings or running-hour/dual plans exist for the asset. |
| `assigned_to_id` | The assignee must be an active Technician. |
| `spare` / `quantity` | The issue exceeds available stock or is not a positive quantity. |
| `work_order` | The requested transition is not allowed in the current state. |

## Phone use

The layout collapses to a single column and tables scroll horizontally. Use the
navigation toggle in the header. Forms keep labels above inputs and show validation
messages under the affected field.
