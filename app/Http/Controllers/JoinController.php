<?php

namespace App\Http\Controllers;

use App\Models\MosquePartner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JoinController extends Controller
{
    /**
     * The link and QR code of a mosque. An old poster still leads to the sign-up page.
     */
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $mosque = MosquePartner::where('is_active', true)->firstWhere('code', $code);

        if ($mosque !== null) {
            $request->session()->put(MosquePartner::SessionKey, $mosque->id);
        }

        return to_route('register');
    }
}
