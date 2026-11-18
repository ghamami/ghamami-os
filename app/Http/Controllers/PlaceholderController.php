<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * صفحه‌ی موقت برای بخش‌هایی که در فازهای بعد ساخته می‌شوند.
 * مسیرها و محافظت نقشی‌شان از همین حالا واقعی است.
 */
class PlaceholderController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('placeholder', [
            'titleKey' => $request->route('title_key'),
            'phase' => (int) $request->route('phase'),
        ]);
    }
}
