<?php

namespace App\Http\Middleware;

use App\Settings\BrandSettings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ApplyBrandSettings
{
    public function __construct(private BrandSettings $brand) {}

    /**
     * Make the brand available to every view, and use its name in emails.
     */
    public function handle(Request $request, Closure $next): Response
    {
        config(['app.name' => $this->brand->site_name]);

        View::share('brand', $this->brand);

        return $next($request);
    }
}
