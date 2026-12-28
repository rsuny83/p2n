<?php

namespace App\Http\Controllers;

use App\Enums\ProfileStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SearchPreviewController extends Controller
{
    /**
     * Show guests what they searched for. Approved members go to the real search.
     */
    public function __invoke(Request $request): View|RedirectResponse
    {
        $ages = 'between:'.config('profile.minimum_age').','.config('profile.maximum_age');

        $filters = Validator::make($request->query(), [
            'looking_for' => ['nullable', 'string', 'in:bride,groom'],
            'age_from' => ['nullable', 'integer', $ages],
            'age_to' => ['nullable', 'integer', $ages],
            'location' => ['nullable', 'string', 'max:60'],
        ])->valid();

        if (isset($filters['age_from'], $filters['age_to']) && $filters['age_from'] > $filters['age_to']) {
            [$filters['age_from'], $filters['age_to']] = [$filters['age_to'], $filters['age_from']];
        }

        if ($request->user()?->profile?->status === ProfileStatus::Approved) {
            return to_route('members.index', Arr::except($filters, 'looking_for'));
        }

        return view('pages.search', [
            'filters' => array_filter([
                'Looking for' => $filters['looking_for'] ?? null,
                'Age from' => $filters['age_from'] ?? null,
                'Age to' => $filters['age_to'] ?? null,
                'Location' => $filters['location'] ?? null,
            ]),
        ]);
    }
}
