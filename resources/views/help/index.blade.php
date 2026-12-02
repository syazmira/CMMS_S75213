@extends('layouts.app')

@section('title', 'Help & User Guide')

@php
    $isChief = $viewer->isChiefEngineer();
    $isTechnician = $viewer->isTechnician();
    $isViewer = $viewer->isViewer();
    $isStorekeeper = $viewer->role->value === 'storekeeper';
    $isSupervisor = $viewer->isSupervisor();

    $canManageAssetsPlans = $isChief;
    $canCreateWorkOrder = $isChief;
    $canAssign = $isChief || $isSupervisor;
    $canStartSubmit = $isChief || $isTechnician;
    $canReturn = $isChief || $isSupervisor;
    $canClose = $isChief;
    $canReceiveCorrect = $isChief || $isStorekeeper;
    $canIssue = $isChief || $isTechnician || $isStorekeeper;
    $canMeter = $isChief || $isTechnician;
    $canAudit = $isChief;

    $you = function (bool $allowed): string {
        if (! $allowed) {
            return '';
        }

        return '<span data-help-highlight class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">✓ For your role</span>';
    };

    $roleTone = match ($viewer->role->value) {
        'chief_engineer' => 'emerald',
        'technician' => 'sky',
        'storekeeper' => 'amber',
        'supervisor' => 'indigo',
        default => 'slate',
    };

    $sections = [
        ['id' => 'getting-started', 'label' => 'A. Getting Started'],
        ['id' => 'assets', 'label' => 'B. Asset Management'],
        ['id' => 'plans', 'label' => 'C. Maintenance Plans'],
        ['id' => 'work-orders', 'label' => 'D. Work Orders'],
        ['id' => 'spares', 'label' => 'E. Spare Parts'],
        ['id' => 'meter-readings', 'label' => 'F. Meter Readings'],
        ['id' => 'reports-history', 'label' => 'G. Reports and History'],
        ['id' => 'roles', 'label' => 'H. User Roles and Permissions'],
        ['id' => 'troubleshooting', 'label' => 'I. Troubleshooting'],
    ];
@endphp

@section('content')
    <div class="mb-5 max-w-3xl">
        <p class="text-sm text-slate-600">
            New to the Ship CMMS? This guide walks you through every task, step by step.
            Green <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-200">✓ For your role</span>
            markers show what <strong>you</strong> can do right now. Nothing is hidden — you can read every topic.
        </p>

        <div class="mt-4 flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <x-badge :tone="$roleTone">You are signed in as {{ $viewer->role->label() }}</x-badge>
            <div class="min-w-0 flex-1">
                <label for="help-search" class="sr-only">Search the help guide</label>
                <input id="help-search" type="search" autocomplete="off"
                       placeholder="Search the help guide… (e.g. assign, 403, stock, close)"
                       class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
            </div>
        </div>

        <nav aria-label="Help topics" class="mt-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">On this page</p>
            <ul class="mt-2 grid gap-1 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($sections as $section)
                    <li data-toc-for="{{ $section['id'] }}">
                        <a href="#{{ $section['id'] }}" class="rounded px-1 py-0.5 text-sm text-emerald-700 hover:bg-emerald-50 hover:underline">
                            {{ $section['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <p id="help-no-results" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            No topic matches your search. Try a shorter word, or clear the box to see all topics.
        </p>
    </div>

    <div class="space-y-5">

        {{-- A. Getting Started --}}
        <x-help-section id="getting-started" icon="🧭" title="A. Getting Started"
                        keywords="access login log in sign in sign out logout session password remember dashboard home first time">
            <p><strong>Who can use this page:</strong> every role. The steps below work the same for all five roles.</p>

            <h3 class="font-semibold text-slate-900">Accessing the CMMS</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the application address in your browser (the Docker stack serves it at <code class="rounded bg-slate-100 px-1">http://localhost:8080</code>).</li>
                <li>If you are not signed in, you are redirected to the login page automatically. The address <code class="rounded bg-slate-100 px-1">/login</code> always shows the sign-in form.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Logging in</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Enter your email address (for example <code class="rounded bg-slate-100 px-1">chief@cmms.test</code>).</li>
                <li>Enter your password. Demonstration passwords are supplied privately and are never stored in the repository.</li>
                <li>Optionally tick <strong>Remember me</strong> to stay signed in on this device.</li>
                <li>Press <strong>Sign in</strong>. You land on the Dashboard at <code class="rounded bg-slate-100 px-1">/dashboard</code>.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> a wrong password shows
                “The provided credentials do not match our records.” After five failed attempts from the same
                email and address you must wait up to a minute: “Too many login attempts. Try again in 60 seconds.”
            </p>
            <p class="rounded-lg bg-emerald-50 px-3 py-2 text-emerald-900">
                <strong>Successful example:</strong> correct credentials redirect you to the Dashboard and your
                name and role appear in the top-right corner.
            </p>

            <h3 class="font-semibold text-slate-900">Logging out</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Press <strong>Sign out</strong> in the top-right corner of any page.</li>
                <li>Your session ends immediately and the login page appears. Always sign out on a shared computer.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Understanding the dashboard</h3>
            <p>The Dashboard is your overview. It contains:</p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Four counters</strong> — Overdue, Due now, Incomplete checks (plans missing a baseline or reading) and Active work orders.</li>
                <li><strong>Plans requiring attention</strong> — each due or overdue plan with the exact reason (for example “Calendar overdue: due 2026-11-23, 10 day(s) ago”).</li>
                <li><strong>Work order status</strong> — how many orders are Open, In progress, Submitted and Closed.</li>
                <li><strong>Low stock</strong> — spare parts at or below their reorder level.</li>
                <li><strong>Recent activity</strong> — the latest recorded actions.</li>
                <li><strong>Exports</strong> — quick links to the Plans, Work orders, Spares and History CSV files (every role can download these four).</li>
            </ul>
            <p>Use the sidebar (top row on mobile) to move between pages; the current page is highlighted. The sidebar always ends with <strong>Help</strong> — that is this guide.</p>
        </x-help-section>

        {{-- B. Assets --}}
        <x-help-section id="assets" icon="🏗️" title="B. Asset Management"
                        keywords="asset vessel subsystem criticality status create edit new equipment machinery">
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <span class="text-slate-600">creates and edits assets. Everyone can view them.</span>
                {!! $you($canManageAssetsPlans) !!}
            </p>

            <h3 class="font-semibold text-slate-900">Viewing assets</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Assets</strong> in the sidebar (<code class="rounded bg-slate-100 px-1">/assets</code>).</li>
                <li>Browse the table: each row is one piece of equipment, identified by its code (for example <code class="rounded bg-slate-100 px-1">AST-001</code>).</li>
                <li>Click an asset code to open its detail page, which also lists its maintenance plans and meter readings.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Understanding asset information</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Code</strong> — the short unique identifier used on plans, work orders and reports.</li>
                <li><strong>Description</strong> — plain-language name of the equipment.</li>
                <li><strong>Vessel and subsystem</strong> — where the equipment belongs (this vessel is the fictional MV Northern Resolute).</li>
                <li><strong>Criticality</strong> — how serious the consequence is if the equipment fails.</li>
                <li><strong>Service status</strong> — whether the equipment is in service, degraded or out of service.</li>
                <li><strong>Running-hour meter</strong> — whether the asset has a meter; only meter assets accept readings in section F.</li>
            </ul>

            <h3 class="font-semibold text-slate-900">Creating and editing assets (Chief Engineer only)</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the <strong>Assets</strong> page and press <strong>New asset</strong> (top of the table).</li>
                <li>Fill in the form fields and press <strong>Save</strong>. The new asset appears in the list immediately.</li>
                <li>To edit, open the asset and press <strong>Edit</strong>, change the fields, then save.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>For other roles:</strong> the New/Edit buttons are not shown. Opening
                <code class="rounded bg-slate-100 px-1">/assets/create</code> directly returns
                <strong>403 Forbidden</strong> — nothing is changed.
            </p>
        </x-help-section>

        {{-- C. Maintenance Plans --}}
        <x-help-section id="plans" icon="📅" title="C. Maintenance Plans"
                        keywords="plan schedule interval calendar running hours dual trigger baseline due overdue incomplete interval_days interval_hours">
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <span class="text-slate-600">creates and edits plans. Everyone can view them and their due status.</span>
                {!! $you($canManageAssetsPlans) !!}
            </p>

            <h3 class="font-semibold text-slate-900">Viewing maintenance plans</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Maintenance plans</strong> (<code class="rounded bg-slate-100 px-1">/plans</code>).</li>
                <li>Each row shows the plan, its asset, its trigger and a status badge — for example <em>Overdue</em>, <em>Due</em> or <em>Incomplete</em>.</li>
                <li>Click a plan to open it: you see the schedule, the current baselines, the active work order (if any) and the plan's history.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Creating and editing plans (Chief Engineer only)</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Maintenance plans</strong> and press <strong>New plan</strong>.</li>
                <li>Choose the asset, the trigger type and the interval (days and/or hours).</li>
                <li>For an <em>active</em> plan, provide the baseline: the last completion date and/or the last completion hours for that asset. The form names any missing value.</li>
                <li>Press <strong>Save</strong>. To change a plan later, open it and press <strong>Edit</strong>.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Understanding maintenance schedules</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Calendar trigger</strong> — due every <em>interval_days</em> days since the last completed date.</li>
                <li><strong>Running-hours trigger</strong> — due every <em>interval_hours</em> hours since the last recorded hours.</li>
                <li><strong>Dual trigger</strong> — both rules apply; the plan is due when <em>either</em> side is reached and is counted once in dashboard totals.</li>
                <li><strong>Exact boundaries</strong> — one step before the threshold is not due, exactly at the threshold is <em>due</em>, one step past is <em>overdue</em>.</li>
                <li><strong>Incomplete means incomplete</strong> — if a baseline or meter reading is missing, the plan reports <em>Incomplete</em> instead of pretending the value is zero.</li>
                <li><strong>One active work order per plan</strong> — while a plan has an open, in-progress or submitted order, a second one cannot be created for that plan.</li>
            </ul>
        </x-help-section>

        {{-- D. Work Orders --}}
        <x-help-section id="work-orders" icon="🛠️" title="D. Work Orders"
                        keywords="work order lifecycle create assign reassign start submit return rework close approve technician supervisor state open progress submitted">
            <h3 class="font-semibold text-slate-900">The work-order lifecycle</h3>
            <p>Every work order moves through exactly four states, with one allowed step backwards:</p>
            <ol class="list-decimal space-y-1 pl-5 font-medium text-slate-800">
                <li><x-badge tone="slate">1 · open</x-badge> created and waiting to start.</li>
                <li><x-badge tone="amber">2 · in_progress</x-badge> the technician is doing the work.</li>
                <li><x-badge tone="indigo">3 · submitted</x-badge> work is done and waiting for approval.</li>
                <li><x-badge tone="emerald">4 · closed</x-badge> approved; the plan baseline advances. Final.</li>
            </ol>
            <p>Allowed return: <x-badge tone="indigo">submitted</x-badge> → <x-badge tone="amber">in_progress</x-badge> (“return” for rework). No other jump is allowed.</p>

            <h3 class="font-semibold text-slate-900">1. Creating work orders (Chief Engineer only)</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="emerald">Chief Engineer</x-badge>{!! $you($canCreateWorkOrder) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Maintenance plans</strong> and select the plan you want to work on.</li>
                <li>In the <strong>Create work order</strong> panel, optionally choose the technician who will do the work.</li>
                <li>Press <strong>Create work order</strong>. You are taken to the new order; its state is <em>open</em>.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> if the plan already has an active order you will see
                “This plan already has an active work order.” Close or finish the existing order first.
            </p>

            <h3 class="font-semibold text-slate-900">2. Assigning and reassigning work orders</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="indigo">Maintenance Supervisor</x-badge>
                {!! $you($canAssign) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the work order (<strong>Work orders</strong> → click the order).</li>
                <li>In the <strong>Actions</strong> card, use <strong>Reassign to</strong> and pick a technician from the list.</li>
                <li>Press <strong>Assign work order</strong>. The status “Work order assigned.” confirms the change and the audit trail records the previous and new assignee.</li>
            </ol>
            <p><strong>Rules:</strong> only orders in <em>open</em> or <em>in progress</em> state can be assigned, and only to an <em>active</em> Technician.</p>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful examples:</strong> assigning a submitted or closed order —
                “Work orders can only be assigned while open or in progress.” · Choosing a non-technician —
                “Work orders can only be assigned to a Technician.” · Choosing an inactive account —
                “Inactive users cannot be assigned work orders.” · Empty selection —
                “Choose a technician to assign this work order to.”
            </p>

            <h3 class="font-semibold text-slate-900">3. Starting assigned work</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="sky">Assigned Technician</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                {!! $you($canStartSubmit) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open your work order (technicians see only their own orders in the list).</li>
                <li>Press <strong>Start work</strong> while the state is <em>open</em>.</li>
                <li>The state changes to <em>in_progress</em> and the start time is recorded.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> a technician opening someone else's order gets
                <strong>403 Forbidden</strong>; an order that is not open shows “Only open work orders can be started.”
            </p>

            <h3 class="font-semibold text-slate-900">4. Submitting completed work</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="sky">Assigned Technician</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                {!! $you($canStartSubmit) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the order while it is <em>in_progress</em>.</li>
                <li>Enter the <strong>Completion date</strong>.</li>
                <li>If the plan uses running hours, enter the <strong>Running hours at completion</strong> (it is mandatory for those plans).</li>
                <li>Type the <strong>Completion evidence</strong> — what was done and the result.</li>
                <li>Press <strong>Submit for approval</strong>. The state becomes <em>submitted</em>.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> submitting without evidence shows a completion-evidence
                error; an hours-based plan without hours shows “Running hours at completion are required for this plan.”
            </p>

            <h3 class="font-semibold text-slate-900">5. Returning submitted work for rework</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="indigo">Maintenance Supervisor</x-badge>
                {!! $you($canReturn) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the <em>submitted</em> order.</li>
                <li>Type a <strong>Return reason</strong> (at least 5 characters — say what must be redone).</li>
                <li>Press <strong>Return to in progress</strong>. The order goes back to <em>in_progress</em>, the reason is stored, and the action is written to the audit trail.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> an empty reason field is rejected before anything changes —
                the form requires a reason every time.
            </p>

            <h3 class="font-semibold text-slate-900">6. Closing work orders (Chief Engineer only)</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <span class="text-slate-600">no other role can close.</span>{!! $you($canClose) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the <em>submitted</em> order as the Chief Engineer.</li>
                <li>Review the completion date, hours and evidence shown on the page.</li>
                <li>Press <strong>Approve and close</strong> and confirm the prompt.</li>
                <li>The order becomes <em>closed</em> and <strong>the maintenance plan baseline advances</strong> using the actual completion values. A second close attempt is refused: “This work order is already closed.”</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>For every other role:</strong> the close button is not shown and a direct request returns
                <strong>403 Forbidden</strong>. The Maintenance Supervisor in particular can return work but never close it.
            </p>
        </x-help-section>

        {{-- E. Spare Parts --}}
        <x-help-section id="spares" icon="🔧" title="E. Spare Parts"
                        keywords="spare parts stock receive receipt correct correction issue quantity balance reorder inventory storekeeper">
            <h3 class="font-semibold text-slate-900">Viewing spare-part information</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Spares</strong> (<code class="rounded bg-slate-100 px-1">/spares</code>). Each row shows the code (for example <code class="rounded bg-slate-100 px-1">SP-001</code>), description, quantity and unit.</li>
                <li>Parts at or below their reorder level are flagged as low stock (also summarised on the Dashboard).</li>
                <li>Click a code to open the item: current balance, movements (every receipt, correction and issue with who did it and when) and the stock forms your role may use.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Receiving stock</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="amber">Storekeeper</x-badge>
                {!! $you($canReceiveCorrect) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the spare item.</li>
                <li>In <strong>Record a receipt</strong>, enter the quantity received and an optional reference note.</li>
                <li>Press <strong>Add stock</strong>. “Stock receipt recorded.” confirms it; the balance and a new movement row update immediately.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful examples:</strong> a Technician or Viewer pressing submit via a direct request
                gets <strong>403 Forbidden</strong>; a quantity of zero is rejected with
                “The received quantity must be greater than zero.”
            </p>

            <h3 class="font-semibold text-slate-900">Correcting stock quantities (a reason is mandatory)</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="amber">Storekeeper</x-badge>
                {!! $you($canReceiveCorrect) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the spare item and find <strong>Correct stock level</strong>.</li>
                <li>Enter the counted quantity and a <strong>reason</strong> (for example “Cycle count adjustment”).</li>
                <li>Press <strong>Record correction</strong>. “Stock correction recorded.” confirms it; the movement history keeps the old and new values.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful examples:</strong> missing reason — “A reason is required for a stock correction.”;
                a negative count — “Stock cannot be negative.”; the same value —
                “The corrected quantity matches the current stock level.”
            </p>

            <h3 class="font-semibold text-slate-900">Issuing spare parts against work orders</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="sky">Technician</x-badge>
                <x-badge tone="amber">Storekeeper</x-badge>
                {!! $you($canIssue) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open the spare item, or open the work order and use its <strong>Issue a spare</strong> card.</li>
                <li>Choose the <strong>work order</strong> the part is consumed by (an active one).</li>
                <li>Enter the quantity and an optional note, then press <strong>Issue spare</strong> / <strong>Record issue</strong>.</li>
                <li>“Spare issued and stock updated.” confirms it; the balance drops and the movement is attributed to you.</li>
            </ol>
            <p><strong>Which orders can each role issue against?</strong></p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Chief Engineer</strong> — any active work order.</li>
                <li><strong>Storekeeper</strong> — any active work order.</li>
                <li><strong>Technician</strong> — only orders assigned to them.</li>
                <li><strong>Viewer</strong> and <strong>Maintenance Supervisor</strong> — cannot issue; the form is hidden and direct requests return 403.</li>
            </ul>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>Unsuccessful example:</strong> asking for 3 when 2 are on hand shows
                “Insufficient stock for SP-002: 2.00 available, 3.00 requested.” The stock balance never goes negative.
            </p>
        </x-help-section>

        {{-- F. Meter Readings --}}
        <x-help-section id="meter-readings" icon="⏱️" title="F. Meter Readings"
                        keywords="meter reading hours cumulative running engine record decrease correction technician">
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                <x-badge tone="sky">Technician</x-badge>
                <span class="text-slate-600">Viewer, Storekeeper and Supervisor only read this page.</span>
                {!! $you($canMeter) !!}
            </p>

            <h3 class="font-semibold text-slate-900">Recording a meter reading</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>Meter readings</strong> (<code class="rounded bg-slate-100 px-1">/meter-readings</code>).</li>
                <li>In <strong>Record a reading</strong>, choose the asset — only assets with a running-hour meter are listed.</li>
                <li>Enter the cumulative hours shown on the meter and the date it was read.</li>
                <li>Press <strong>Save reading</strong>. “Meter reading recorded.” confirms it and the reading appears in the recent list.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Understanding meter-reading records</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li>Hours only go <strong>up</strong>. If you enter a lower value than the latest reading you will see: “Running hours cannot decrease. The latest recorded reading is 1702.00 h. A Chief Engineer must record an explained correction.”</li>
                <li>The only exception: a <strong>Chief Engineer</strong> may record a decrease when a note explaining the correction is supplied (for example a meter swap).</li>
                <li>The latest reading drives running-hour and dual maintenance plans — a missing reading makes those plans report <em>Incomplete</em>, never zero.</li>
                <li>Every reading records who took it and when, and is written to the audit trail.</li>
            </ul>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>For Viewer, Storekeeper and Supervisor:</strong> the recording form is not shown and a
                direct POST returns <strong>403 Forbidden</strong>.
            </p>
        </x-help-section>

        {{-- G. Reports and History --}}
        <x-help-section id="reports-history" icon="📈" title="G. Reports and History"
                        keywords="report history export csv download audit trail records closed baseline">
            <h3 class="font-semibold text-slate-900">Viewing maintenance history</h3>
            <ol class="list-decimal space-y-1 pl-5">
                <li>Open <strong>History</strong> (<code class="rounded bg-slate-100 px-1">/history</code>).</li>
                <li>You see every <em>closed</em> work order, newest first — the work order, its asset and task, completion date and hours, who approved it and when it closed. Closed orders are permanent records.</li>
                <li>Work-order detail pages also show each order's own status history and submissions.</li>
            </ol>

            <h3 class="font-semibold text-slate-900">Exporting CSV reports</h3>
            <p>Four exports are available to <strong>every role</strong> from the Dashboard's <strong>Exports</strong> card (and History also links its own file):</p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Plans CSV</strong> — schedules, triggers and baselines.</li>
                <li><strong>Work orders CSV</strong> — all orders with states and dates.</li>
                <li><strong>Spares CSV</strong> — stock levels and reorder points.</li>
                <li><strong>History CSV</strong> — the closed-order history.</li>
            </ul>
            <p>Clicking a link downloads the file straight from your browser; no extra permissions are needed.</p>

            <h3 class="font-semibold text-slate-900">Understanding audit records (Chief Engineer only)</h3>
            <p class="flex flex-wrap items-center gap-2">
                <x-badge tone="indigo">Who can do this</x-badge>
                <x-badge tone="emerald">Chief Engineer</x-badge>
                {!! $you($canAudit) !!}
            </p>
            <ol class="list-decimal space-y-1 pl-5">
                <li>As the Chief Engineer, open <strong>Audit trail</strong> in the sidebar (<code class="rounded bg-slate-100 px-1">/audit</code>).</li>
                <li>Each row shows who did what, to which record, when, the reason and the exact changes — for example a stock receipt or a work-order assignment.</li>
                <li>Press <strong>Export audit CSV</strong> to download the trail for inspection.</li>
            </ol>
            <p class="rounded-lg bg-rose-50 px-3 py-2 text-rose-800">
                <strong>For all other roles:</strong> the Audit trail link is not shown and
                <code class="rounded bg-slate-100 px-1">/audit</code> returns <strong>403 Forbidden</strong>.
                Your own actions are still recorded — they are simply not readable from the app.
            </p>
        </x-help-section>

        {{-- H. Roles --}}
        <x-help-section id="roles" icon="🔐" title="H. User Roles and Permissions"
                        keywords="roles permissions chief technician viewer storekeeper supervisor who can access denied">
            <p>There are five roles and no self-registration — each account is seeded with one role. Your own role is shown in the header and at the top of this page.</p>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-3">
                    <p class="font-semibold text-emerald-900">Chief Engineer</p>
                    <p class="mt-1 text-xs text-emerald-900">Runs the programme: assets, plans, creating/assigning work, approving returns, <strong>closing orders</strong>, receiving and correcting stock, reading the audit trail.</p>
                </div>
                <div class="rounded-lg border border-sky-200 bg-sky-50 p-3">
                    <p class="font-semibold text-sky-900">Technician</p>
                    <p class="mt-1 text-xs text-sky-900">Does the work: starts and submits <strong>their own</strong> orders, records meter readings, issues spares for their own orders.</p>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                    <p class="font-semibold text-slate-900">Viewer</p>
                    <p class="mt-1 text-xs text-slate-700">Read-only: every page, every export, no writes at all — direct requests are refused.</p>
                </div>
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3">
                    <p class="font-semibold text-amber-900">Storekeeper</p>
                    <p class="mt-1 text-xs text-amber-900">Owns the stores: receives stock, corrects stock with a reason, issues spares against <strong>any active order</strong>. No work-order changes, plans, meter readings or audit.</p>
                </div>
                <div class="rounded-lg border border-indigo-200 bg-indigo-50 p-3">
                    <p class="font-semibold text-indigo-900">Maintenance Supervisor</p>
                    <p class="mt-1 text-xs text-indigo-900">Oversees execution: assigns/reassigns open and in-progress orders to active technicians, returns submitted work for rework. <strong>Never closes orders</strong>; no plans, stock or audit.</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="mt-2 min-w-full text-left text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Action</th>
                            <th class="px-3 py-2 font-semibold">Chief</th>
                            <th class="px-3 py-2 font-semibold">Technician</th>
                            <th class="px-3 py-2 font-semibold">Viewer</th>
                            <th class="px-3 py-2 font-semibold">Storekeeper</th>
                            <th class="px-3 py-2 font-semibold">Supervisor</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        <tr><td class="px-3 py-2">Read all pages and the four CSV exports</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">✓</td></tr>
                        <tr><td class="px-3 py-2">Audit trail and audit CSV</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Create/edit assets and plans</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Create work orders</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Assign / reassign work orders</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">✓</td></tr>
                        <tr><td class="px-3 py-2">Start / submit work</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">own order</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Return submitted work</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">✓</td></tr>
                        <tr><td class="px-3 py-2">Close work orders (advances baseline)</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Record meter readings</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Receive / correct stock</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td><td class="px-3 py-2">—</td><td class="px-3 py-2">✓</td><td class="px-3 py-2">—</td></tr>
                        <tr><td class="px-3 py-2">Issue spares</td><td class="px-3 py-2">any active order</td><td class="px-3 py-2">own order</td><td class="px-3 py-2">—</td><td class="px-3 py-2">any active order</td><td class="px-3 py-2">—</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500">✓ = allowed · — = denied (a direct request returns 403 Forbidden). This table mirrors the permissions the application actually enforces on the server.</p>
        </x-help-section>

        {{-- I. Troubleshooting --}}
        <x-help-section id="troubleshooting" icon="🛟" title="I. Troubleshooting"
                        keywords="troubleshooting error 403 forbidden denied login failed stock insufficient validation cannot change stuck">
            <h3 class="font-semibold text-slate-900">Login problems</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>“The provided credentials do not match our records.”</strong> — check the email spelling and password. Demonstration passwords come from the approved private channel; they are not in the repository.</li>
                <li><strong>“Too many login attempts. Try again in 60 seconds.”</strong> — five wrong attempts lock that email briefly; wait for the countdown and try again carefully.</li>
                <li><strong>Sent back to the login page while working</strong> — your session expired (sessions last 120 minutes). Sign in again; no data was lost.</li>
                <li><strong>“Remember me” not keeping you signed in</strong> — clear cookies for the site once, then sign in again with the box ticked.</li>
            </ul>

            <h3 class="font-semibold text-slate-900">Permission denied (403 Forbidden)</h3>
            <p>A 403 means the <em>server</em> refused the action for your role — hiding a button is only a convenience, the check always happens on the server. What to do:</p>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Viewer</strong> — you can read everything and download the four CSV files, but no writes. Ask the Chief Engineer for any change.</li>
                <li><strong>Technician</strong> — you can only open and work on orders assigned to you. Need a different order? Ask the Chief Engineer or Supervisor to reassign it.</li>
                <li><strong>Storekeeper</strong> — stock receipt, correction and issue are yours; work-order lifecycle, plans, meter readings and the audit trail are not.</li>
                <li><strong>Maintenance Supervisor</strong> — you may assign and return work; closing, creating, plans, stock and audit belong to others.</li>
                <li><strong>Chief Engineer</strong> — a 403 on your own pages is unexpected; reload the page and try again, or check that you are signed in as the Chief account.</li>
            </ul>

            <h3 class="font-semibold text-slate-900">Work orders that cannot be changed</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>“Only open work orders can be started.”</strong> — the order has already moved on; refresh the page to see its current state.</li>
                <li><strong>“Only work orders in progress can be submitted.”</strong> — start it first, or it has already been submitted.</li>
                <li><strong>“Only submitted work orders can be returned.” / “Only submitted work orders can be closed.”</strong> — approve or return only what is waiting for approval.</li>
                <li><strong>“This plan already has an active work order.”</strong> — one active order per plan by design; finish the existing one first.</li>
                <li><strong>No buttons at all on the order</strong> — either the state does not allow your action, or your role cannot perform it (see section H).</li>
                <li><strong>Order is Closed</strong> — final by design; closed orders live in History. A new order can be created from the plan afterwards.</li>
            </ul>

            <h3 class="font-semibold text-slate-900">Insufficient spare-part stock</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>“Insufficient stock for SP-002: 2.00 available, 3.00 requested.”</strong> — reduce the quantity, or ask the Chief Engineer or Storekeeper to receive more stock first.</li>
                <li><strong>Part shows 0.00 or is highlighted low</strong> — it is at or below its reorder level; record a receipt (Chief Engineer or Storekeeper) on the item's page.</li>
                <li><strong>“The issued quantity must be greater than zero.”</strong> — enter a positive quantity.</li>
            </ul>

            <h3 class="font-semibold text-slate-900">Common validation errors</h3>
            <ul class="list-disc space-y-1 pl-5">
                <li><strong>Return reason / stock-correction reason missing</strong> — both forms require a non-empty reason (returns need at least 5 characters). Nothing changes until it is provided.</li>
                <li><strong>Completion evidence missing</strong> — every submission needs a description of the work and its result.</li>
                <li><strong>“Running hours at completion are required for this plan.”</strong> — hour-based plans need the actual meter reading when the work finished.</li>
                <li><strong>“Running hours cannot decrease…”</strong> — see section F; only a Chief Engineer with a note may correct a meter downwards.</li>
                <li><strong>Assignment errors</strong> — the order must be open or in progress and the target must be an active Technician (section D).</li>
                <li><strong>Plan reports “Incomplete” / “Calendar baseline is missing.” / “Running-hour baseline is missing.”</strong> — the plan has no last-completed date or hours yet. The Chief Engineer edits the plan and supplies the baseline; the dashboard counts these under “Incomplete checks”.</li>
            </ul>

            <p class="rounded-lg bg-slate-50 px-3 py-2 text-slate-600">
                Still stuck? This guide matches the application's enforced rules. The repository also contains
                <code class="rounded bg-slate-100 px-1">docs/user-guide.md</code> (full written guide),
                <code class="rounded bg-slate-100 px-1">docs/testing.md</code> (tested scenarios) and
                <code class="rounded bg-slate-100 px-1">docs/design.md</code> (the official permission matrix).
            </p>
        </x-help-section>
    </div>

    <script>
        (function () {
            var input = document.getElementById('help-search');
            var sections = Array.prototype.slice.call(document.querySelectorAll('[data-help-section]'));
            var tocItems = Array.prototype.slice.call(document.querySelectorAll('[data-toc-for]'));
            var empty = document.getElementById('help-no-results');

            if (!input) {
                return;
            }

            input.addEventListener('input', function () {
                var query = input.value.trim().toLowerCase();
                var visible = 0;

                sections.forEach(function (section) {
                    var haystack = (section.textContent + ' ' + (section.dataset.helpKeywords || '')).toLowerCase();
                    var matches = query === '' || haystack.indexOf(query) !== -1;
                    section.classList.toggle('hidden', !matches);
                    if (matches) {
                        visible += 1;
                    }
                });

                tocItems.forEach(function (item) {
                    var target = document.getElementById(item.dataset.tocFor);
                    item.classList.toggle('hidden', !!target && target.classList.contains('hidden'));
                });

                empty.classList.toggle('hidden', visible !== 0);
            });

            input.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    input.value = '';
                    input.dispatchEvent(new Event('input'));
                }
            });
        })();
    </script>
@endsection
