<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveDiscountCodeRequest;
use App\Models\DiscountCode;
use Illuminate\Http\RedirectResponse;

class DiscountCodeController extends Controller
{
    public function store(SaveDiscountCodeRequest $request): RedirectResponse
    {
        $code = DiscountCode::create($request->validated());

        return back()->with('status', "Code {$code->code} is ready to share.");
    }

    public function update(SaveDiscountCodeRequest $request, DiscountCode $code): RedirectResponse
    {
        $code->update($request->validated());

        return back()->with('status', "Code {$code->code} is saved.");
    }

    public function destroy(DiscountCode $code): RedirectResponse
    {
        $code->delete();

        return back()->with('status', "Code {$code->code} is deleted. Memberships that used it stay as they are.");
    }
}
