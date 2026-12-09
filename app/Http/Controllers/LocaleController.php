<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    /**
     * Store the selected locale and redirect back to the previous page.
     */
    public function update(Request $request, string $locale): RedirectResponse
    {
        $locale = in_array($locale, ['id', 'en'], true) ? $locale : config('app.locale');

        $request->session()->put('locale', $locale);

        return redirect()->back()
            ->withCookie(cookie('himasi_locale', $locale, 60 * 24 * 365));
    }
}
