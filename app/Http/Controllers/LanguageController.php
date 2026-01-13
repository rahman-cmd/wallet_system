<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    public function switch(Request $request)
    {
        $request->validate([
            'language' => 'required|in:en,bn',
        ]);

        $language = $request->language;
        App::setLocale($language);

        if ($request->user()) {
            $request->user()->update(['language' => $language]);
        }

        return response()->json([
            'message' => __('Language switched successfully'),
            'language' => $language,
        ]);
    }
}
