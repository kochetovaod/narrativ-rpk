<?php

namespace App\Http\Controllers;

use App\Services\SignQuote;
use App\Services\SettingsService;
use Illuminate\Http\Request;

class SignController extends Controller
{
    public function calculate(SettingsService $settings)
    {
        abort_unless($settings->get('calc_enabled'), 404);

        return view('pages.sign', ['preview' => false]);
    }

    public function preview(SettingsService $settings)
    {
        abort_unless($settings->get('primerka_enabled'), 404);

        return view('pages.sign', ['preview' => true]);
    }

    public function estimate(Request $request, SignQuote $quote)
    {
        return response()->json($quote->make($request));
    }
}
