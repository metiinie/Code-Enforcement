<?php
// routes/web.php
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Admin\CallTipWorkflowController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ComplaintController;
use App\Http\Controllers\Public\TipController;
use App\Http\Controllers\Public\AnnouncementController;
use App\Http\Controllers\Public\FaqController;

/*
|--------------------------------------------------------------------------
| Locale / Language Switch
|--------------------------------------------------------------------------
*/

// Primary locale switch route
Route::get('/locale/{locale}', function (Request $request, string $locale) {
    $supported = config('app.supported_locales', ['en', 'am', 'om', 'ti']);
    abort_unless(in_array($locale, $supported, true), 404);

    $request->session()->put('locale', $locale);
    $request->session()->save();

    cookie()->queue(cookie()->forever('locale', $locale));

    $returnUrl = $request->query('return_url');
    if (! $returnUrl) {
        $returnUrl = $request->headers->get('referer') ?? '/admin';
    }

    // Ensure returnUrl is root-relative so the host (localhost vs 127.0.0.1) never flips
    if (str_starts_with($returnUrl, 'http://') || str_starts_with($returnUrl, 'https://')) {
        $parsed = parse_url($returnUrl);
        $path = $parsed['path'] ?? '/admin';
        $query = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        $returnUrl = $path . $query;
    } elseif (! str_starts_with($returnUrl, '/')) {
        $returnUrl = '/admin';
    }

    // Prevent redirect loops if returnUrl itself points to /locale/
    if (str_starts_with($returnUrl, '/locale/')) {
        $returnUrl = '/admin';
    }

    // Attach ?locale={$locale} to returnUrl so the target page immediately reflects the chosen locale
    $parsed = parse_url($returnUrl);
    $path = $parsed['path'] ?? '/admin';
    $queryParams = [];
    if (isset($parsed['query'])) {
        parse_str($parsed['query'], $queryParams);
    }
    $queryParams['locale'] = $locale;
    $returnUrl = $path . '?' . http_build_query($queryParams);

    return redirect($returnUrl)->withCookie(cookie()->forever('locale', $locale));
})->name('locale.switch');

/*
|--------------------------------------------------------------------------
| Public Portal Routes (Dual-Mode / Headless Cutover Middleware)
|--------------------------------------------------------------------------
*/
Route::middleware([\App\Http\Middleware\HeadlessPortalCutoverMiddleware::class])->group(function () {
    // Home
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Transparency
    Route::get('/transparency', fn() => redirect(rtrim(config('app.citizen_portal_url', 'http://localhost:3000'), '/') . '/transparency'))->name('transparency');

    // Announcements
    Route::prefix('announcements')->name('announcements.')->group(function () {
        Route::get('/', [AnnouncementController::class, 'index'])->name('index');
        Route::get('/{id}', [AnnouncementController::class, 'show'])->name('show');
    });

    // FAQ
    Route::get('/faq', [FaqController::class, 'index'])->name('faq');

    // Complaints - FULL ROUTES
    Route::prefix('complaint')->name('complaint.')->group(function () {
        Route::get('/submit', [ComplaintController::class, 'create'])->name('create');
        Route::post('/submit', [ComplaintController::class, 'store'])->name('store');
        Route::get('/track', [ComplaintController::class, 'track'])->name('track');
        Route::post('/track', [ComplaintController::class, 'checkStatus'])->name('check');
        Route::get('/status/{ticket}', [ComplaintController::class, 'showStatus'])->name('status');
    });

    // Tips (Anonymous Reporting) - FULL ROUTES
    Route::prefix('tip')->name('tip.')->group(function () {
        Route::get('/submit', [TipController::class, 'create'])->name('create');
        Route::post('/submit', [TipController::class, 'store'])->name('store');
        Route::get('/track/{token}', [TipController::class, 'trackAnonymous'])->name('track.anonymous');
    });

    // Contact
    Route::get('/contact', [HomeController::class, 'contact'])->name('contact');
    Route::post('/contact', [HomeController::class, 'sendContact'])->name('contact.send');
});

/*
|--------------------------------------------------------------------------
| Filament Admin Routes
|--------------------------------------------------------------------------
*/
// Filament handles these automatically at /admin

// Call-Tip Workflow (admin-only, from HR module)
Route::middleware('auth')->prefix('admin/call-tips')->name('admin.call-tips.')->group(function () {
    Route::post('/', [CallTipWorkflowController::class, 'store'])->name('store');
    Route::patch('/{tip}/supervisor-review', [CallTipWorkflowController::class, 'supervisorReview'])->name('supervisor-review');
    Route::patch('/{tip}/director-review', [CallTipWorkflowController::class, 'directorReview'])->name('director-review');
    Route::patch('/{tip}/investigation', [CallTipWorkflowController::class, 'updateInvestigation'])->name('investigation');
});

/*
|--------------------------------------------------------------------------
| Health Check & Debug Routes
|--------------------------------------------------------------------------
*/
Route::get('/health', function () {
    return response()->json([
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
        'environment' => app()->environment(),
        'version' => '1.0.0'
    ]);
});

// Only in local environment
if (app()->environment('local')) {
    Route::get('/test-email', function () {
        try {
            Mail::raw('This is a test email from the Integrated Code Authority Management System(ICAMS)', function ($message) {
                $message->to('test@example.com')
                    ->subject('Test Email');
            });
            return 'Email sent successfully';
        } catch (\Exception $e) {
            return 'Email failed: ' . $e->getMessage();
        }
    });
}
