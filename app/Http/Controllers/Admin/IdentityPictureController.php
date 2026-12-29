<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Profile;
use finfo;
use Illuminate\Http\Response;

/**
 * Shows the picture of an identity check to the team. It has no other address.
 */
class IdentityPictureController extends Controller
{
    public function __invoke(Profile $profile): Response
    {
        $picture = $profile->identityCheck?->picture() ?? abort(404);

        return response($picture, headers: [
            'Content-Type' => (new finfo(FILEINFO_MIME_TYPE))->buffer($picture),
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
