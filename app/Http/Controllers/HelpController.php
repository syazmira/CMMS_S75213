<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HelpController extends Controller
{
    /**
     * Render the read-only in-app Help & User Guide. The page performs no
     * queries and changes no data; role-aware highlighting only reflects the
     * signed-in user's role and never hides content.
     */
    public function __invoke(): View
    {
        return view('help.index', [
            'viewer' => request()->user(),
        ]);
    }
}
