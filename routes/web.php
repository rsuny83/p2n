<?php

use App\Http\Controllers\Admin\BrandSettingsController;
use App\Http\Controllers\Admin\DiscountCodeController;
use App\Http\Controllers\Admin\IdentityPictureController;
use App\Http\Controllers\Admin\LeafletController;
use App\Http\Controllers\Admin\MailSettingsController;
use App\Http\Controllers\Admin\MatchSuggestionController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\MembershipController as AdminMembershipController;
use App\Http\Controllers\Admin\MembershipSettingsController;
use App\Http\Controllers\Admin\MosquePartnerController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PaperRegistrationController;
use App\Http\Controllers\Admin\ProfileReviewController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\SiteSettingsController;
use App\Http\Controllers\Admin\SuccessStoryController;
use App\Http\Controllers\Admin\TestPaymentController;
use App\Http\Controllers\BillingPortalController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\IdentityCheckController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\MatchPreferencesController;
use App\Http\Controllers\MemberChoicesController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ProfileBuilderController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchPreviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SuggestionController;
use App\Models\Page;
use App\Models\Profile;
use Illuminate\Support\Facades\Route;

Route::view('/', 'pages.home')->name('home');
Route::view('/about', 'pages.about')->name('about');
Route::view('/how-it-works', 'pages.how-it-works')->name('how-it-works');
Route::view('/membership', 'pages.pricing')->name('pricing');
Route::get('/search-profiles', SearchPreviewController::class)->name('search');
Route::view('/success-stories', 'pages.success-stories')->name('success-stories');
Route::view('/faqs', 'pages.faqs')->name('faqs');
Route::view('/contact', 'pages.contact')->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/join/{code}', JoinController::class)->name('join');
Route::view('/terms', 'pages.legal')->name('terms');
Route::view('/privacy', 'pages.legal')->name('privacy');

Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');

Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook'])->name('stripe.webhook');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::patch('/notices', [NoticeController::class, 'update'])->name('notices.update');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/my-profile', [MyProfileController::class, 'show'])->name('my-profile.show');
    Route::get('/my-profile/edit', [MyProfileController::class, 'edit'])->name('my-profile.edit');
    Route::put('/my-profile', [MyProfileController::class, 'update'])->name('my-profile.update');
    Route::patch('/member-choices', [MemberChoicesController::class, 'update'])->name('member-choices.update');

    Route::post('/photos', [ProfilePhotoController::class, 'store'])->middleware('throttle:30,1')->name('photos.store');
    Route::patch('/photos/{photo}/main', [ProfilePhotoController::class, 'update'])->whereUuid('photo')->name('photos.main');
    Route::delete('/photos/{photo}', [ProfilePhotoController::class, 'destroy'])->whereUuid('photo')->name('photos.destroy');
    Route::get('/photos/{photo}/{size}', [ProfilePhotoController::class, 'show'])
        ->whereUuid('photo')->whereIn('size', ['large', 'card', 'blurred'])->name('photos.show');

    Route::get('/identity-check', [IdentityCheckController::class, 'show'])->name('identity-check.show');
    Route::post('/identity-check', [IdentityCheckController::class, 'store'])->middleware('throttle:10,1')->name('identity-check.store');

    Route::get('/marriage-profile/{step?}', [ProfileBuilderController::class, 'edit'])
        ->whereIn('step', array_keys(Profile::Steps))->name('profile-builder.edit');
    Route::put('/marriage-profile/{step}', [ProfileBuilderController::class, 'update'])
        ->whereIn('step', array_keys(Profile::Steps))->name('profile-builder.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/my-membership', [MembershipController::class, 'show'])->name('membership.show');
    Route::post('/my-membership', [MembershipController::class, 'store'])->middleware('throttle:10,1')->name('membership.store');
    Route::patch('/my-membership', [MembershipController::class, 'update'])->name('membership.update');
    Route::delete('/my-membership', [MembershipController::class, 'destroy'])->name('membership.destroy');
    Route::get('/my-membership/billing', BillingPortalController::class)->name('membership.billing');

    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::get('/members/{profile}', [MemberController::class, 'show'])->whereNumber('profile')->name('members.show');
    Route::put('/match-preferences', [MatchPreferencesController::class, 'update'])->name('match-preferences.update');
});

Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('/interests', [InterestController::class, 'index'])->name('interests.index');
    Route::post('/members/{profile}/interest', [InterestController::class, 'store'])->whereNumber('profile')->middleware('throttle:30,1')->name('interests.store');
    Route::patch('/members/{profile}/interest', [InterestController::class, 'update'])->whereNumber('profile')->name('interests.update');
    Route::post('/members/{profile}/favorite', [FavoriteController::class, 'store'])->whereNumber('profile')->name('favorites.store');
    Route::delete('/members/{profile}/favorite', [FavoriteController::class, 'destroy'])->whereNumber('profile')->name('favorites.destroy');
    Route::delete('/members/{profile}/suggestion', [SuggestionController::class, 'destroy'])->whereNumber('profile')->name('suggestions.destroy');
});

Route::middleware(['auth', 'verified', 'approved:once'])->group(function () {
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/{profile}', [MessageController::class, 'show'])->whereNumber('profile')->name('messages.show');
    Route::post('/messages/{profile}', [MessageController::class, 'store'])->whereNumber('profile')->middleware('throttle:30,1')->name('messages.store');

    Route::delete('/members/{profile}/interest', [InterestController::class, 'destroy'])->whereNumber('profile')->name('interests.destroy');
    Route::post('/members/{profile}/block', [BlockController::class, 'store'])->whereNumber('profile')->name('blocks.store');
    Route::delete('/members/{profile}/block', [BlockController::class, 'destroy'])->whereNumber('profile')->name('blocks.destroy');
    Route::post('/members/{profile}/report', [ReportController::class, 'store'])->whereNumber('profile')->middleware('throttle:10,1')->name('reports.store');
});

Route::middleware(['auth', 'verified', 'permission:manage members'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/members', [AdminMemberController::class, 'index'])->name('members.index');
    Route::patch('/members/{profile}', [AdminMemberController::class, 'update'])->name('members.update');
    Route::delete('/members/{profile}', [AdminMemberController::class, 'destroy'])->name('members.destroy');
});

Route::middleware(['auth', 'verified', 'permission:manage reports'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::put('/reports/{report}', [AdminReportController::class, 'update'])->name('reports.update');
});

Route::middleware(['auth', 'verified', 'permission:review profiles'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/reviews', [ProfileReviewController::class, 'index'])->name('reviews.index');
    Route::get('/reviews/{profile}', [ProfileReviewController::class, 'show'])->name('reviews.show');
    Route::get('/reviews/{profile}/identity', IdentityPictureController::class)->middleware('permission:verify members')->name('reviews.identity');
    Route::put('/reviews/{profile}', [ProfileReviewController::class, 'update'])->name('reviews.update');
});

Route::middleware(['auth', 'verified', 'permission:suggest matches'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/suggestions', [MatchSuggestionController::class, 'index'])->name('suggestions.index');
    Route::post('/suggestions', [MatchSuggestionController::class, 'store'])->name('suggestions.store');
});

Route::middleware(['auth', 'verified', 'permission:manage mosque partners'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/mosques', [MosquePartnerController::class, 'index'])->name('mosques.index');
    Route::post('/mosques', [MosquePartnerController::class, 'store'])->name('mosques.store');
    Route::put('/mosques/{mosque}', [MosquePartnerController::class, 'update'])->name('mosques.update');
    Route::delete('/mosques/{mosque}', [MosquePartnerController::class, 'destroy'])->name('mosques.destroy');
    Route::get('/mosques/{mosque}/qr-code.{format}', [LeafletController::class, 'qrCode'])->whereIn('format', ['svg', 'png'])->name('mosques.qr-code');

    Route::get('/paper-registrations/create', [PaperRegistrationController::class, 'create'])->name('paper-registrations.create');
    Route::post('/paper-registrations', [PaperRegistrationController::class, 'store'])->name('paper-registrations.store');
    Route::get('/registration-form/{mosque?}', [PaperRegistrationController::class, 'show'])->name('registration-form');

    Route::get('/leaflets', [LeafletController::class, 'index'])->name('leaflets.index');
    Route::get('/leaflets/{format}/{mosque?}', [LeafletController::class, 'show'])->name('leaflets.show');
});

Route::middleware(['auth', 'verified', 'permission:manage membership plan'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/memberships', AdminMembershipController::class)->name('memberships.index');
    Route::post('/discount-codes', [DiscountCodeController::class, 'store'])->name('discount-codes.store');
    Route::put('/discount-codes/{code}', [DiscountCodeController::class, 'update'])->name('discount-codes.update');
    Route::delete('/discount-codes/{code}', [DiscountCodeController::class, 'destroy'])->name('discount-codes.destroy');
});

Route::middleware(['auth', 'verified', 'permission:manage content'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/content', [PageController::class, 'index'])->name('content.index');
    Route::get('/content/{page}', [PageController::class, 'edit'])->whereIn('page', array_keys(Page::Titles))->name('content.edit');
    Route::put('/content/{page}', [PageController::class, 'update'])->whereIn('page', array_keys(Page::Titles))->name('content.update');

    // With POST, because PHP reads uploads only there.
    Route::post('/stories', [SuccessStoryController::class, 'store'])->name('stories.store');
    Route::post('/stories/{story}', [SuccessStoryController::class, 'update'])->name('stories.update');
    Route::delete('/stories/{story}', [SuccessStoryController::class, 'destroy'])->name('stories.destroy');
});

Route::middleware(['auth', 'verified', 'permission:manage settings'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/brand-settings', [BrandSettingsController::class, 'edit'])->name('brand-settings.edit');
    Route::post('/brand-settings', [BrandSettingsController::class, 'update'])->name('brand-settings.update');

    Route::put('/leaflets', [LeafletController::class, 'update'])->name('leaflets.update');

    Route::get('/site-settings', [SiteSettingsController::class, 'edit'])->name('site-settings.edit');
    Route::put('/site-settings', [SiteSettingsController::class, 'update'])->name('site-settings.update');

    Route::get('/membership-settings', [MembershipSettingsController::class, 'edit'])->name('membership-settings.edit');
    Route::put('/membership-settings', [MembershipSettingsController::class, 'update'])->name('membership-settings.update');
    Route::post('/membership-settings/test-payment', [TestPaymentController::class, 'store'])->name('test-payment.store');
    Route::get('/membership-settings/test-payment/{session}', [TestPaymentController::class, 'show'])->name('test-payment.show');

    Route::get('/mail-settings', [MailSettingsController::class, 'edit'])->name('mail-settings.edit');
    Route::put('/mail-settings', [MailSettingsController::class, 'update'])->name('mail-settings.update');
    Route::post('/mail-settings/test', [MailSettingsController::class, 'test'])->middleware('throttle:5,1')->name('mail-settings.test');
});

require __DIR__.'/auth.php';
