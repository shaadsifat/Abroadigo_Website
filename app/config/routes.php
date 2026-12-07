<?php

declare(strict_types=1);

use App\Controllers\Admin\AccountController;
use App\Controllers\Admin\SeoToolsController;
use App\Controllers\Admin\LeadsController;
use App\Controllers\Admin\ActivityController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\PlaceholderController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\PagesController;
use App\Controllers\Admin\SliderController;
use App\Controllers\Admin\PopupsController;
use App\Controllers\Admin\UniversitiesController;
use App\Controllers\Admin\LevelsController;
use App\Controllers\Admin\ProcessController;
use App\Controllers\Admin\FieldsController;
use App\Controllers\Admin\PostsController;
use App\Controllers\Admin\NoticesController;
use App\Controllers\Admin\CategoriesController;
use App\Controllers\Admin\AuthorsController;
use App\Controllers\Admin\TagsController;
use App\Controllers\Admin\FilesController;
use App\Controllers\Site\SeoController;
use App\Controllers\Site\BlogController;
use App\Controllers\Site\NoticeController;
use App\Controllers\Site\CollectionController;
use App\Controllers\Site\PageController;
use App\Controllers\Site\LeadController;
use App\Controllers\Site\PopupController;
use App\Controllers\Admin\SystemController;
use App\Controllers\Site\HomeController;
use App\Controllers\Site\StyleGuideController;
use App\Core\Router;

return static function (Router $r): void {
    // ---------------------------------------------------------------- Admin
    $r->group(config('app.admin_path', 'admin'), ['csrf'], static function (Router $r): void {
        // Sign-in screens
        $r->get('login', [AuthController::class, 'showLogin'], ['guest']);
        $r->post('login', [AuthController::class, 'login'], ['guest']);
        $r->get('forgot-password', [AuthController::class, 'showForgot'], ['guest']);
        $r->post('forgot-password', [AuthController::class, 'sendReset'], ['guest']);
        $r->get('reset-password/{token}', [AuthController::class, 'showReset'], ['guest']);
        $r->post('reset-password/{token}', [AuthController::class, 'reset'], ['guest']);
        $r->post('logout', [AuthController::class, 'logout'], ['auth']);

        // Every screen below needs a signed-in admin.
        $r->group('', ['auth'], static function (Router $r): void {
            $r->get('', [DashboardController::class, 'index']);
            $r->get('account', [AccountController::class, 'edit']);
            $r->post('account', [AccountController::class, 'update']);
            // Leads: every role (counsellors work them).
            $r->get('leads', [LeadsController::class, 'index']);
            $r->get('leads/export.csv', [LeadsController::class, 'export']);
            $r->get('leads/{id}', [LeadsController::class, 'show']);
            $r->post('leads/{id}/status', [LeadsController::class, 'status']);
            $r->post('leads/{id}/note', [LeadsController::class, 'note']);

            $r->group('', ['role:super_admin'], static function (Router $r): void {
                $r->get('settings', [SettingsController::class, 'index']);
                $r->get('settings/{group}', [SettingsController::class, 'edit']);
                $r->post('settings/{group}', [SettingsController::class, 'update']);
                $r->get('system', [SystemController::class, 'health']);
                $r->post('system/clear-cache', [SystemController::class, 'clearCache']);
                $r->get('activity', [ActivityController::class, 'index']);
            });

            // Media library (PLAN 13) — super admins and editors.
            $r->group('', ['role:super_admin,editor'], static function (Router $r): void {
                $r->get('media', [MediaController::class, 'index']);
                $r->get('seo', [SeoToolsController::class, 'index']);
                $r->post('seo/redirects', [SeoToolsController::class, 'create']);
                $r->post('seo/redirects/{id}/toggle', [SeoToolsController::class, 'toggle']);
                $r->post('seo/redirects/{id}/delete', [SeoToolsController::class, 'delete']);
                $r->post('seo/missing/forget', [SeoToolsController::class, 'forget']);
                $r->get('media/list', [MediaController::class, 'list']);
                $r->post('media/upload', [MediaController::class, 'upload']);
                $r->post('media/regenerate', [MediaController::class, 'regenerate']);
                $r->get('media/{id}', [MediaController::class, 'show']);
                $r->get('media/{id}/original', [MediaController::class, 'download']);
                $r->post('media/{id}', [MediaController::class, 'update']);
                $r->post('media/{id}/crop', [MediaController::class, 'crop']);
                $r->post('media/{id}/replace', [MediaController::class, 'replace']);
                $r->post('media/{id}/delete', [MediaController::class, 'delete']);

                // Pages + section builder (PLAN 10.4)
                $r->get('pages', [PagesController::class, 'index']);
                $r->post('pages', [PagesController::class, 'create']);
                $r->get('pages/{id}', [PagesController::class, 'edit']);
                $r->post('pages/{id}/save', [PagesController::class, 'save']);
                $r->post('pages/{id}/preview', [PagesController::class, 'preview']);
                $r->post('pages/{id}/cards', [PagesController::class, 'cards']);
                $r->get('pages/{id}/revisions', [PagesController::class, 'revisions']);
                $r->post('pages/{id}/revisions/{rev}/restore', [PagesController::class, 'restore']);
                $r->post('pages/{id}/duplicate', [PagesController::class, 'duplicate']);
                $r->post('pages/{id}/delete', [PagesController::class, 'delete']);

                // Home slider (PLAN 19.1) + popups (PLAN 19.2)
                $r->get('slider', [SliderController::class, 'index']);
                $r->post('slider/save', [SliderController::class, 'save']);
                $r->post('slider/reorder', [SliderController::class, 'reorder']);
                $r->post('slider/settings', [SliderController::class, 'settings']);
                $r->post('slider/{id}/delete', [SliderController::class, 'delete']);
                $r->get('popups', [PopupsController::class, 'index']);
                $r->get('popups/new', [PopupsController::class, 'edit']);
                $r->get('popups/{id}', [PopupsController::class, 'edit']);
                $r->post('popups/save', [PopupsController::class, 'save']);
                $r->post('popups/{id}/toggle', [PopupsController::class, 'toggle']);
                $r->post('popups/{id}/delete', [PopupsController::class, 'delete']);

                // Universities, study levels, fields of study (PLAN 10.5)
                $r->get('universities', [UniversitiesController::class, 'index']);
                $r->get('universities/featured', [UniversitiesController::class, 'featured']);
                $r->get('universities/media', [UniversitiesController::class, 'media']);
                $r->post('universities/{id}/media', [UniversitiesController::class, 'mediaSave']);
                $r->post('universities/featured', [UniversitiesController::class, 'featuredSave']);
                $r->post('universities/{id}/feature', [UniversitiesController::class, 'feature']);
                foreach (['universities' => UniversitiesController::class, 'study-levels' => LevelsController::class, 'fields-of-study' => FieldsController::class,
                          'blog/posts' => PostsController::class, 'notices' => NoticesController::class, 'blog/categories' => CategoriesController::class,
                          'blog/authors' => AuthorsController::class, 'blog/tags' => TagsController::class] as $base => $ctl) {
                    if ($base !== 'universities') {
                        $r->get($base, [$ctl, 'index']);
                    }
                    $r->post("$base/new", [$ctl, 'create']);
                    $r->post("$base/reorder", [$ctl, 'reorder']);
                    $r->get("$base/{id}", [$ctl, 'edit']);
                    $r->post("$base/{id}/save", [$ctl, 'save']);
                    $r->post("$base/{id}/preview", [$ctl, 'preview']);
                    $r->post("$base/{id}/panels", [$ctl, 'panels']);
                    $r->get("$base/{id}/revisions", [$ctl, 'revisions']);
                    $r->post("$base/{id}/revisions/{rev}/restore", [$ctl, 'restore']);
                    $r->post("$base/{id}/toggle", [$ctl, 'toggle']);
                    $r->post("$base/{id}/delete", [$ctl, 'delete']);
                }

                // Blog + notices (PLAN 10.7, 10.8)
                $r->get('blog', [PostsController::class, 'index']);
                $r->post('notices/{id}/bar', [NoticesController::class, 'bar']);
                $r->post('files/upload', [FilesController::class, 'upload']);

                // Process steps (PLAN 10.6)
                $r->get('process', [ProcessController::class, 'index']);
                $r->post('process/save', [ProcessController::class, 'save']);
                $r->post('process/panels', [ProcessController::class, 'panels']);
                $r->get('process/revisions', [ProcessController::class, 'revisions']);
                $r->post('process/revisions/{rev}/restore', [ProcessController::class, 'restore']);
            });

            // Screens that arrive in later build phases (PLAN 23).
            $r->get('soon/{screen}', [PlaceholderController::class, 'show']);
        });
    });

    // ---------------------------------------------------------------- Public site
    $r->get('/', [HomeController::class, 'index']);
    $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    $r->get('/robots.txt', [SeoController::class, 'robots']);
    $r->get('/style-guide', [StyleGuideController::class, 'index']);
    // Forms + small public APIs (no session, no cookies).
    $r->post('/inquiry', [LeadController::class, 'submit']);
    $r->get('/api/form-token', [LeadController::class, 'token']);
    $r->post('/api/slide-click', [LeadController::class, 'slideClick']);
    $r->post('/api/popup-event', [PopupController::class, 'event']);
    // Universities, study levels, fields of study (PLAN 6.5–6.8). Index pages are section-builder pages.
    $r->get('/universities/{slug}', [CollectionController::class, 'university']);
    $r->get('/study-levels/{slug}', [CollectionController::class, 'level']);
    $r->get('/fields-of-study/{slug}', [CollectionController::class, 'field']);
    // Blog, notices, events, feeds (PLAN 6.12, 6.13, 19.8). /blog, /notices, /events are section-builder pages.
    $r->get('/blog/feed.xml', [BlogController::class, 'feed']);
    $r->get('/feed.xml', [BlogController::class, 'feed']);
    $r->get('/api/blog-cards', [BlogController::class, 'cards']);
    $r->get('/blog/category/{slug}', [BlogController::class, 'category']);
    $r->get('/blog/tag/{slug}', [BlogController::class, 'tag']);
    $r->get('/blog/author/{slug}', [BlogController::class, 'author']);
    $r->get('/blog/{slug}', [BlogController::class, 'post']);
    $r->get('/notices/feed.xml', [NoticeController::class, 'feed']);
    $r->get('/notices/{slug}', [NoticeController::class, 'show']);
    // Pages built with the section builder (must stay last: catches /{slug}).
    $r->get('/{slug}', [PageController::class, 'show']);
};
