<?php

// use App\Http\Controllers\CategoriesController;
/*
  |--------------------------------------------------------------------------
  | Web Routes
  |--------------------------------------------------------------------------
  |
  | Here is where you can register web routes for your application. These
  | routes are loaded by the RouteServiceProvider within a group which
  | contains the "web" middleware group. Now create something great!
  |
 */

Route::group(
    [
        'prefix' => LaravelLocalization::setLocale(),
        'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath', 'web']
    ],
    function () {
        Route::get('/', ['as' => 'homepage.view', 'uses' => 'HomepageController@getIndex']);
        Route::get('category/{slug}', ['as' => 'category.view', 'uses' => 'CategoriesController@getIndex']);
        Route::get('post/{slug}', ['as' => 'category.view', 'uses' => 'NewsController@getNews']);
        Route::post('contact', ['as' => 'contact.view', 'uses' => 'ContactController@postContact']);
        Route::post('news/info', ['as' => 'news.info', 'uses' => 'NewsController@postNews']);
        Route::get('course-registration', ['as' => 'course_registration.view', 'uses' => 'CourseRegistrationController@getIndex']);
        Route::post('course-registration', ['as' => 'course_registration.register', 'uses' => 'CourseRegistrationController@postRegister']);

        // Digital Media — public website
        Route::get('digital-media', ['as' => 'digital_media.public', 'uses' => 'Frontend\DigitalMediaController@index']);
        Route::get('digital-media/{id}', ['as' => 'digital_media.show', 'uses' => 'Frontend\DigitalMediaController@show'])->where('id', '[0-9]+');
        Route::get('digital-media/{id}/source', ['as' => 'digital_media.source', 'uses' => 'Frontend\DigitalMediaController@source'])->where('id', '[0-9]+');
        Route::post('digital-media/{id}/comment', ['as' => 'digital_media.comment', 'uses' => 'Frontend\DigitalMediaController@comments'])->where('id', '[0-9]+');
        Route::post('digital-media/comments/{id}/like', ['as' => 'digital_media.comment.like', 'uses' => 'Frontend\DigitalMediaController@likeComment'])->where('id', '[0-9]+');
        Route::post('digital-media/{id}/favorite', ['as' => 'digital_media.favorite', 'uses' => 'Frontend\DigitalMediaController@toggleFavorite'])->where('id', '[0-9]+');
        Route::post('digital-media/{id}/save', ['as' => 'digital_media.save', 'uses' => 'Frontend\DigitalMediaController@toggleSave'])->where('id', '[0-9]+');
        Route::post('digital-media/{id}/purchase', ['as' => 'digital_media.purchase', 'uses' => 'Frontend\DigitalMediaController@purchase'])->where('id', '[0-9]+');
        Route::post('digital-media/favorites/sync', ['as' => 'digital_media.favorites.sync', 'uses' => 'Frontend\DigitalMediaController@syncFavorites']);
    }
);
Route::get('switchTo={lang}', [
    'as' => 'ChangeLang',
    'uses' => 'PageController@switchLang',
]);

////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Member portal (guest registration + approved member area)
Route::group(['namespace' => 'Portal', 'prefix' => 'portal', 'middleware' => ['web']], function () {
    Route::group(['middleware' => ['portal.locale']], function () {
        Route::get('register', ['as' => 'portal.register', 'uses' => 'AuthController@showRegister']);
        Route::post('register', ['as' => 'portal.register', 'uses' => 'AuthController@register']);
        Route::get('login', ['as' => 'portal.login', 'uses' => 'AuthController@showLogin']);
        Route::post('login', ['as' => 'portal.login', 'uses' => 'AuthController@login']);
    });
    Route::get('logout', ['as' => 'portal.logout', 'uses' => 'AuthController@logout']);

    Route::group(['middleware' => ['auth:member', 'member.approved']], function () {
        Route::get('/', ['as' => 'portal.dashboard', 'uses' => 'DashboardController@index']);
        Route::get('notifications', ['as' => 'portal.notifications', 'uses' => 'DashboardController@notifications']);
        Route::get('notifications/{id}/open', ['as' => 'portal.notifications.open', 'uses' => 'DashboardController@openNotification']);
        Route::post('notifications/read-all', ['as' => 'portal.notifications.read_all', 'uses' => 'DashboardController@readAllNotifications']);
        Route::get('favorites', ['as' => 'portal.favorites', 'uses' => 'DashboardController@favorites']);
        Route::get('saved', ['as' => 'portal.saves', 'uses' => 'DashboardController@saves']);
        Route::get('comments', ['as' => 'portal.comments', 'uses' => 'DashboardController@comments']);
        Route::get('purchases', ['as' => 'portal.purchases', 'uses' => 'DashboardController@purchases']);
        Route::get('password', ['as' => 'portal.password.change', 'uses' => 'AuthController@showChangePassword']);
        Route::post('password', ['as' => 'portal.password.change', 'uses' => 'AuthController@changePassword']);

        Route::post('media/{id}/favorite', ['as' => 'portal.media.favorite', 'uses' => 'InteractionsController@toggleFavorite']);
        Route::post('media/{id}/save', ['as' => 'portal.media.save', 'uses' => 'InteractionsController@toggleSave']);
        Route::post('media/{id}/comment', ['as' => 'portal.media.comment', 'uses' => 'InteractionsController@storeComment']);
        Route::post('media/{id}/purchase', ['as' => 'portal.media.purchase', 'uses' => 'InteractionsController@storePurchaseRequest']);
        Route::post('comments/{id}/like', ['as' => 'portal.comments.like', 'uses' => 'InteractionsController@toggleLike']);
    });
});

////////////////////////////////////////////////////////////////////////////////////////////////////////////
// Protected HLS streaming (AES-128) — never expose storage/app/private publicly
Route::group(['middleware' => ['web']], function () {
    Route::get('stream/media/{id}/issue', ['as' => 'stream.media.issue', 'uses' => 'StreamMediaController@issue']);
    Route::get('stream/media/{id}/playlist.m3u8', ['as' => 'stream.media.playlist', 'middleware' => ['protect.media.stream'], 'uses' => 'StreamMediaController@playlist']);
    Route::get('stream/media/{id}/key', ['as' => 'stream.media.key', 'middleware' => ['protect.media.stream'], 'uses' => 'StreamMediaController@key']);
    Route::get('stream/media/{id}/segment/{segment}', ['as' => 'stream.media.segment', 'middleware' => ['protect.media.stream'], 'uses' => 'StreamMediaController@segment'])
        ->where('segment', 'seg_\d+\.ts');
    // a quality playlist or a chunk inside the item's HLS folder (adaptive, fast-start chunks)
    Route::get('stream/media/{id}/a/{path}', ['as' => 'stream.media.asset', 'middleware' => ['protect.media.stream'], 'uses' => 'StreamMediaController@asset'])
        ->where(['id' => '[0-9]+', 'path' => '(v[0-9]{1,2}/)?(index\.m3u8|seg_[0-9]{5}\.ts)']);
    // direct (unencrypted) playback when media encryption is switched off in the site settings
    Route::get('stream/media/{id}/file', ['as' => 'stream.media.file', 'middleware' => ['protect.media.stream'], 'uses' => 'StreamMediaController@file'])
        ->where('id', '[0-9]+');
});

////////////////////////////////////////////////////////////////////////////////////////////////////////////
// route to open admin page
Route::get('/admin', function () {
    return redirect('admin/dashboard');
});

// deploy-triggered cache clear: storage/ is excluded from FTP deploy (see .github/workflows/main.yml),
// so stale compiled Blade views survive every deploy unless cleared explicitly via this endpoint.
Route::get('deploy/clear-cache/{token}', function ($token) {
    if (!hash_equals((string) config('app.deploy_cache_token'), (string) $token)) {
        abort(404);
    }

    \App\Support\CacheCleaner::clear();

    return 'ok';
});

// Login Route
Route::group(['namespace' => 'Admin', 'prefix' => 'admin', 'middleware' => ['web', 'guest:admin']], function () {
    Route::get('login', ['as' => 'app.login', 'uses' => 'LoginController@getIndex']);
    Route::post('login', ['as' => 'app.login', 'uses' => 'LoginController@postIndex']);
});

Route::group(['prefix' => 'admin/file_manager', 'middleware' => ['web', 'auth:admin']], function () {
    \UniSharp\LaravelFilemanager\Lfm::routes();
});

Route::group(['namespace' => 'Admin', 'prefix' => 'admin', 'middleware' => ['web', 'auth:admin']], function () {
    // Route
    Route::get('dashboard', ['as' => 'dashboard.view', 'uses' => 'DashboardController@getIndex']);
    Route::get('profile', ['as' => 'dashboard.profile', 'uses' => 'DashboardController@getProfile']);
    Route::get('password', ['as' => 'dashboard.password', 'uses' => 'DashboardController@getPassword']);
    Route::post('password', ['as' => 'dashboard.password', 'uses' => 'DashboardController@postPassword']);

    //notifacation Route
    Route::get('today/notifiacation', ['as' => 'Today.notifcation', 'middleware' => ['permission:admin.contact.dalay'], 'uses' => 'ContactController@getTodayNotifications']);
    //Users Route
    Route::get('users', ['as' => 'users.view', 'middleware' => ['permission:admin.users.view|admin.users.add|admin.users.edit|admin.users.delete|admin.users.status|admin.users.password'], 'uses' => 'UsersController@getIndex']);
    Route::get('users/list', ['as' => 'users.list', 'middleware' => ['permission:admin.users.view|admin.users.add|admin.users.edit|admin.users.delete|admin.users.status|admin.users.password'], 'uses' => 'UsersController@getList']);
    Route::get('users/add', ['as' => 'users.add', 'middleware' => ['permission:admin.users.add'], 'uses' => 'UsersController@getAdd']);
    Route::post('users/add', ['as' => 'users.add', 'middleware' => ['permission:admin.users.add'], 'uses' => 'UsersController@postAdd']);
    Route::get('users/edit/{id}', ['as' => 'users.edit', 'middleware' => ['permission:admin.users.edit'], 'uses' => 'UsersController@getEdit']);
    Route::post('users/edit/{id}', ['as' => 'users.edit', 'middleware' => ['permission:admin.users.edit'], 'uses' => 'UsersController@postEdit']);
    Route::get('users/password/{id}', ['as' => 'users.password', 'middleware' => ['permission:admin.users.password'], 'uses' => 'UsersController@getPassword']);
    Route::post('users/password/{id}', ['as' => 'users.password', 'middleware' => ['permission:admin.users.password'], 'uses' => 'UsersController@postPassword']);
    Route::post('users/delete', ['as' => 'users.delete', 'middleware' => ['permission:admin.users.delete'], 'uses' => 'UsersController@postDelete']);
    Route::post('users/status', ['as' => 'users.status', 'middleware' => ['permission:admin.users.status'], 'uses' => 'UsersController@postStatus']);

    //Roles Route
    Route::get('roles', ['as' => 'roles.view', 'middleware' => ['permission:admin.roles.view|admin.roles.add|admin.roles.edit|admin.roles.delete|admin.roles.status|admin.roles.permissions'], 'uses' => 'RolesController@getIndex']);
    Route::get('roles/list', ['as' => 'roles.list', 'middleware' => ['permission:admin.roles.view|admin.roles.add|admin.roles.edit|admin.roles.delete|admin.roles.status|admin.roles.permissions'], 'uses' => 'RolesController@getList']);
    Route::get('roles/add', ['as' => 'roles.add', 'middleware' => ['permission:admin.roles.add'], 'uses' => 'RolesController@getAdd']);
    Route::post('roles/add', ['as' => 'roles.add', 'middleware' => ['permission:admin.roles.add'], 'uses' => 'RolesController@postAdd']);
    Route::get('roles/edit/{id}', ['as' => 'roles.edit', 'middleware' => ['permission:admin.roles.edit'], 'uses' => 'RolesController@getEdit']);
    Route::post('roles/edit/{id}', ['as' => 'roles.edit', 'middleware' => ['permission:admin.roles.edit'], 'uses' => 'RolesController@postEdit']);
    Route::post('roles/delete', ['as' => 'roles.delete', 'middleware' => ['permission:admin.roles.delete'], 'uses' => 'RolesController@postDelete']);
    Route::post('roles/status', ['as' => 'roles.status', 'middleware' => ['permission:admin.roles.status'], 'uses' => 'RolesController@postStatus']);
    Route::get('roles/permissions/{id}', ['as' => 'roles.permissions', 'middleware' => ['permission:admin.roles.permissions'], 'uses' => 'RolesController@getPermissions']);
    Route::post('roles/permissions/{id}', ['as' => 'roles.permissions', 'middleware' => ['permission:admin.roles.permissions'], 'uses' => 'RolesController@postPermissions']);

    //Static Page Route
    Route::get('pages', ['as' => 'pages.view', 'uses' => 'PagesController@getIndex']);
    Route::get('pages/list', ['as' => 'pages.list', 'uses' => 'PagesController@getList']);
    Route::get('pages/add', ['as' => 'pages.add', 'uses' => 'PagesController@getAdd']);
    Route::post('pages/add', ['as' => 'pages.add', 'uses' => 'PagesController@postAdd']);
    Route::get('pages/edit/{id}', ['as' => 'pages.edit', 'uses' => 'PagesController@getEdit']);
    Route::post('pages/edit/{id}', ['as' => 'pages.edit', 'uses' => 'PagesController@postEdit']);
    Route::post('pages/delete', ['as' => 'pages.delete', 'uses' => 'PagesController@postDelete']);
    Route::post('pages/status', ['as' => 'pages.status', 'uses' => 'PagesController@postStatus']);
    //Menus Route (قوائم الناف بار في الموقع الخارجي)
    Route::get('menus', ['as' => 'menus.view', 'middleware' => ['permission:admin.menus.view|admin.menus.add|admin.menus.edit|admin.menus.delete|admin.menus.status|admin.menus.sort'], 'uses' => 'MenusController@getIndex']);
    Route::get('menus/list', ['as' => 'menus.list', 'middleware' => ['permission:admin.menus.view|admin.menus.add|admin.menus.edit|admin.menus.delete|admin.menus.status|admin.menus.sort'], 'uses' => 'MenusController@getList']);
    Route::get('menus/add', ['as' => 'menus.add', 'middleware' => ['permission:admin.menus.add'], 'uses' => 'MenusController@getAdd']);
    Route::post('menus/add', ['as' => 'menus.add', 'middleware' => ['permission:admin.menus.add'], 'uses' => 'MenusController@postAdd']);
    Route::get('menus/edit/{id}', ['as' => 'menus.edit', 'middleware' => ['permission:admin.menus.edit'], 'uses' => 'MenusController@getEdit']);
    Route::post('menus/edit/{id}', ['as' => 'menus.edit', 'middleware' => ['permission:admin.menus.edit'], 'uses' => 'MenusController@postEdit']);
    Route::post('menus/delete', ['as' => 'menus.delete', 'middleware' => ['permission:admin.menus.delete'], 'uses' => 'MenusController@postDelete']);
    Route::post('menus/status', ['as' => 'menus.status', 'middleware' => ['permission:admin.menus.status'], 'uses' => 'MenusController@postStatus']);
    Route::post('menus/sort', ['as' => 'menus.sort', 'middleware' => ['permission:admin.menus.sort'], 'uses' => 'MenusController@postSort']);

    //services Route
    Route::get('services', ['as' => 'services.view', 'uses' => 'ServicesController@getIndex']);
    Route::get('services/list', ['as' => 'services.list', 'uses' => 'ServicesController@getList']);
    Route::get('services/add', ['as' => 'services.add', 'uses' => 'ServicesController@getAdd']);
    Route::post('services/add', ['as' => 'services.add', 'uses' => 'ServicesController@postAdd']);
    Route::get('services/edit/{id}', ['as' => 'services.edit', 'uses' => 'ServicesController@getEdit']);
    Route::post('services/edit/{id}', ['as' => 'services.edit', 'uses' => 'ServicesController@postEdit']);
    Route::post('services/delete', ['as' => 'services.delete', 'uses' => 'ServicesController@postDelete']);
    Route::post('services/status', ['as' => 'services.status', 'uses' => 'ServicesController@postStatus']);

    //Contacts Route
    //    Route::get('contacts', ['as' => 'contacts.view', 'middleware' => ['permission:admin.contact.view|admin.contact.delete|admin.contact.status|admin.contact.reply'], 'uses' => 'ContactsController@getIndex']);
    //    Route::get('contacts/list', ['as' => 'contacts.list', 'middleware' => ['permission:admin.contact.view|admin.contact.delete|admin.contact.status|admin.contact.reply'], 'uses' => 'ContactsController@getList']);
    //    Route::get('contacts/reply/{id}', ['as' => 'contacts.reply', 'middleware' => ['permission:admin.contact.reply'], 'uses' => 'ContactsController@getReply']);
    //    Route::post('contacts/delete', ['as' => 'contacts.delete', 'middleware' => ['permission:admin.contact.delete'], 'uses' => 'ContactsController@postDelete']);
    //    Route::post('contacts/status', ['as' => 'contacts.status', 'middleware' => ['permission:admin.contact.status'], 'uses' => 'ContactsController@postStatus']);
    //Contacts Route
    Route::get('contact', ['as' => 'contact.view', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@getIndex']);
    Route::get('contact/list', ['as' => 'contact.list', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@getList']);
    //   Route::get('contact/you/add', ['as' => 'your.contact.view', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@getYourContact']);
    //   Route::get('your/contact/list', ['as' => 'auth.contact.list', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@getAuthAddedList']);
    Route::get('contact/remember', ['as' => 'contact.remember', 'middleware' => ['permission:admin.contact.remember'], 'uses' => 'ContactController@getRememberContact']);
    Route::get('remember/contact/list', ['as' => 'contact.remember.list', 'middleware' => ['permission:admin.contact.remember'], 'uses' => 'ContactController@getRememberContactList']);
    Route::get('contact/add', ['as' => 'contact.add', 'middleware' => ['permission:admin.contact.add'], 'uses' => 'ContactController@getAdd']);
    Route::post('contact/add', ['as' => 'contact.add', 'middleware' => ['permission:admin.contact.add'], 'uses' => 'ContactController@postAdd']);
    Route::get('contact/edit/{id}', ['as' => 'contact.edit', 'middleware' => ['permission:admin.contact.edit'], 'uses' => 'ContactController@getEdit']);
    Route::get('contact/info/{id}', ['as' => 'contact.info', 'middleware' => ['permission:admin.contact.detailes'], 'uses' => 'ContactController@getContactInfo']);
    Route::post('contact/edit/{id}', ['as' => 'contact.edit', 'middleware' => ['permission:admin.contact.edit'], 'uses' => 'ContactController@postEdit']);
    Route::post('contact/delete', ['as' => 'contact.delete', 'middleware' => ['permission:admin.contacts.delete'], 'uses' => 'ContactController@postDelete']);
    Route::post('contact/status', ['as' => 'contact.status', 'middleware' => ['permission:admin.contacts.status'], 'uses' => 'ContactController@postStatus']);
    Route::get('contact/print/{id}', ['as' => 'print.get', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@printContact']);
    Route::get('contact/printall', ['as' => 'contact.printall', 'middleware' => ['permission:admin.contacts.view'], 'uses' => 'ContactController@printAllContact']);
    // Social Route
    Route::get('socials', ['as' => 'socials.view', 'middleware' => ['permission:admin.social.view'], 'uses' => 'SocialsController@getIndex']);
    Route::post('socials', ['as' => 'socials.list', 'middleware' => ['permission:admin.social.view'], 'uses' => 'SocialsController@postIndex']);

    //Settings Route
    Route::get('settings', ['as' => 'settings.view', 'middleware' => ['permission:admin.settings.view'], 'uses' => 'SettingsController@getIndex']);
    Route::post('settings', ['as' => 'settings.list', 'middleware' => ['permission:admin.settings.view'], 'uses' => 'SettingsController@postIndex']);

    //Categories Route
    Route::get('categories', ['as' => 'categories.view', 'middleware' => ['permission:admin.categories.view|admin.categories.add|admin.categories.edit|admin.categories.delete|admin.categories.status'], 'uses' => 'CategoriesController@getIndex']);
    Route::get('categories/list', ['as' => 'categories.list', 'middleware' => ['permission:admin.categories.view|admin.categories.add|admin.categories.edit|admin.categories.delete|admin.categories.status'], 'uses' => 'CategoriesController@getList']);
    Route::get('categories/add', ['as' => 'categories.add', 'middleware' => ['permission:admin.categories.add'], 'uses' => 'CategoriesController@getAdd']);
    Route::post('categories/add', ['as' => 'categories.add', 'middleware' => ['permission:admin.categories.add'], 'uses' => 'CategoriesController@postAdd']);
    Route::get('categories/edit/{id}', ['as' => 'categories.edit', 'middleware' => ['permission:admin.categories.edit'], 'uses' => 'CategoriesController@getEdit']);
    Route::post('categories/edit/{id}', ['as' => 'categories.edit', 'middleware' => ['permission:admin.categories.edit'], 'uses' => 'CategoriesController@postEdit']);
    Route::post('categories/delete', ['as' => 'categories.delete', 'middleware' => ['permission:admin.categories.delete'], 'uses' => 'CategoriesController@postDelete']);
    Route::post('categories/status', ['as' => 'categories.status', 'middleware' => ['permission:admin.categories.status'], 'uses' => 'CategoriesController@postStatus']);

    //News Route
    Route::get('news', ['as' => 'news.view', 'middleware' => ['permission:admin.news.view|admin.news.add|admin.news.edit|admin.news.delete|admin.news.status'], 'uses' => 'NewsController@getIndex']);
    Route::get('news/list', ['as' => 'news.list', 'middleware' => ['permission:admin.news.view|admin.news.add|admin.news.edit|admin.news.delete|admin.news.status'], 'uses' => 'NewsController@getList']);
    Route::get('news/add', ['as' => 'news.add', 'middleware' => ['permission:admin.news.add'], 'uses' => 'NewsController@getAdd']);
    Route::post('news/add', ['as' => 'news.add', 'middleware' => ['permission:admin.news.add'], 'uses' => 'NewsController@postAdd']);
    Route::get('news/edit/{id}', ['as' => 'news.edit', 'middleware' => ['permission:admin.news.edit'], 'uses' => 'NewsController@getEdit']);
    Route::post('news/edit/{id}', ['as' => 'news.edit', 'middleware' => ['permission:admin.news.edit'], 'uses' => 'NewsController@postEdit']);
    Route::post('news/delete', ['as' => 'news.delete', 'middleware' => ['permission:admin.news.delete'], 'uses' => 'NewsController@postDelete']);
    Route::post('news/publish', ['as' => 'news.publish', 'middleware' => ['permission:admin.news.publish'], 'uses' => 'NewsController@postPublish']);
    Route::post('news/watermark', ['as' => 'news.watermark', 'middleware' => ['permission:admin.news.edit'], 'uses' => 'NewsController@postToggleWatermark']);
    Route::get('news/cleaAllCache', ['as' => 'news.cleaAllCache', 'middleware' => ['permission:admin.news.publish'], 'uses' => 'NewsController@cleaAllCache']);
    Route::get('news/twitter', ['as' => 'news.twitter', 'middleware' => ['permission:admin.news.publish'], 'uses' => 'NewsController@getTwitter']);
    Route::post('upload_image', ['as' => 'news.upload', 'uses' => 'NewsController@getImage']);

    // SLIDERS ROUTE
    Route::get('sliders', ['as' => 'sliders.view', 'middleware' => ['permission:admin.sliders.view|admin.sliders.add|admin.sliders.edit|admin.sliders.delete|admin.sliders.status'], 'uses' => 'SlidersController@getIndex']);
    Route::get('sliders/list', ['as' => 'sliders.list', 'middleware' => ['permission:admin.sliders.view|admin.sliders.add|admin.sliders.edit|admin.sliders.delete|admin.sliders.status'], 'uses' => 'SlidersController@getList']);
    Route::get('sliders/add', ['as' => 'sliders.add', 'middleware' => ['permission:admin.sliders.add'], 'uses' => 'SlidersController@getAdd']);
    Route::post('sliders/add', ['as' => 'sliders.add', 'middleware' => ['permission:admin.sliders.add'], 'uses' => 'SlidersController@postAdd']);
    Route::get('sliders/edit/{id}', ['as' => 'sliders.edit', 'middleware' => ['permission:admin.sliders.edit'], 'uses' => 'SlidersController@getEdit']);
    Route::post('sliders/edit/{id}', ['as' => 'sliders.edit', 'middleware' => ['permission:admin.sliders.edit'], 'uses' => 'SlidersController@postEdit']);
    Route::post('sliders/delete', ['as' => 'sliders.delete', 'middleware' => ['permission:admin.sliders.delete'], 'uses' => 'SlidersController@postDelete']);
    Route::post('sliders/status', ['as' => 'sliders.status', 'middleware' => ['permission:admin.sliders.status'], 'uses' => 'SlidersController@postStatus']);

    // Series ROUTE
    Route::get('properties_categories', ['as' => 'properties_categories.view', 'middleware' => ['permission:admin.properties_categories.view'], 'uses' => 'PropertiesCategoriesController@getIndex']);
    Route::get('properties_categories/list', ['as' => 'properties_categories.list', 'middleware' => ['permission:admin.properties_categories.view'], 'uses' => 'PropertiesCategoriesController@getList']);
    Route::get('properties_categories/add', ['as' => 'properties_categories.add', 'middleware' => ['permission:admin.properties_categories.add'], 'uses' => 'PropertiesCategoriesController@getAdd']);
    Route::post('properties_categories/add', ['as' => 'properties_categories.add', 'middleware' => ['permission:admin.properties_categories.add'], 'uses' => 'PropertiesCategoriesController@postAdd']);
    Route::get('properties_categories/edit/{id}', ['as' => 'properties_categories.edit', 'middleware' => ['permission:admin.properties_categories.edit'], 'uses' => 'PropertiesCategoriesController@getEdit']);
    Route::post('properties_categories/edit/{id}', ['as' => 'properties_categories.edit', 'middleware' => ['permission:admin.properties_categories.edit'], 'uses' => 'PropertiesCategoriesController@postEdit']);
    Route::post('properties_categories/delete', ['as' => 'properties_categories.delete', 'middleware' => ['permission:admin.properties_categories.delete'], 'uses' => 'PropertiesCategoriesController@postDelete']);
    Route::post('properties_categories/status', ['as' => 'properties_categories.status', 'middleware' => ['permission:admin.properties_categories.status'], 'uses' => 'PropertiesCategoriesController@postStatus']);
    // Series ROUTE
    Route::get('properties_types', ['as' => 'properties_types.view', 'middleware' => ['permission:admin.properties_types.view'], 'uses' => 'PropertiesTypesController@getIndex']);
    Route::get('properties_types/list', ['as' => 'properties_types.list', 'middleware' => ['permission:admin.properties_types.view'], 'uses' => 'PropertiesTypesController@getList']);
    Route::get('properties_types/add', ['as' => 'properties_types.add', 'middleware' => ['permission:admin.properties_types.add'], 'uses' => 'PropertiesTypesController@getAdd']);
    Route::post('properties_types/add', ['as' => 'properties_types.add', 'middleware' => ['permission:admin.properties_types.add'], 'uses' => 'PropertiesTypesController@postAdd']);
    Route::get('properties_types/edit/{id}', ['as' => 'properties_types.edit', 'middleware' => ['permission:admin.properties_types.edit'], 'uses' => 'PropertiesTypesController@getEdit']);
    Route::post('properties_types/edit/{id}', ['as' => 'properties_types.edit', 'middleware' => ['permission:admin.properties_types.edit'], 'uses' => 'PropertiesTypesController@postEdit']);
    Route::post('properties_types/delete', ['as' => 'properties_types.delete', 'middleware' => ['permission:admin.properties_types.delete'], 'uses' => 'PropertiesTypesController@postDelete']);
    Route::post('properties_types/status', ['as' => 'properties_types.status', 'middleware' => ['permission:admin.properties_types.status'], 'uses' => 'PropertiesTypesController@postStatus']);
    // Series ROUTE
    Route::get('cities', ['as' => 'cities.view', 'middleware' => ['permission:admin.cities.view'], 'uses' => 'CitiesController@getIndex']);
    Route::get('cities/list', ['as' => 'cities.list', 'middleware' => ['permission:admin.cities.view'], 'uses' => 'CitiesController@getList']);
    Route::get('cities/add', ['as' => 'cities.add', 'middleware' => ['permission:admin.cities.add'], 'uses' => 'CitiesController@getAdd']);
    Route::post('cities/add', ['as' => 'cities.add', 'middleware' => ['permission:admin.cities.add'], 'uses' => 'CitiesController@postAdd']);
    Route::get('cities/edit/{id}', ['as' => 'cities.edit', 'middleware' => ['permission:admin.cities.edit'], 'uses' => 'CitiesController@getEdit']);
    Route::post('cities/edit/{id}', ['as' => 'cities.edit', 'middleware' => ['permission:admin.cities.edit'], 'uses' => 'CitiesController@postEdit']);
    Route::post('cities/delete', ['as' => 'cities.delete', 'middleware' => ['permission:admin.cities.delete'], 'uses' => 'CitiesController@postDelete']);
    Route::post('cities/status', ['as' => 'cities.status', 'middleware' => ['permission:admin.cities.status'], 'uses' => 'CitiesController@postStatus']);

    // products ROUTE
    Route::get('properties', ['as' => 'properties.view', 'middleware' => ['permission:admin.properties.view|admin.properties.add|admin.properties.edit|admin.properties.delete|admin.properties.status'], 'uses' => 'PropertiesController@getIndex']);
    Route::get('properties/list', ['as' => 'properties.list', 'middleware' => ['permission:admin.properties.view|admin.properties.add|admin.properties.edit|admin.properties.delete|admin.properties.status'], 'uses' => 'PropertiesController@getList']);
    Route::get('properties/add', ['as' => 'properties.add', 'middleware' => ['permission:admin.properties.add'], 'uses' => 'PropertiesController@getAdd']);
    Route::post('properties/add', ['as' => 'properties.add', 'middleware' => ['permission:admin.properties.add'], 'uses' => 'PropertiesController@postAdd']);
    Route::get('properties/edit/{id}', ['as' => 'properties.edit', 'middleware' => ['permission:admin.properties.edit'], 'uses' => 'PropertiesController@getEdit']);
    Route::post('properties/edit/{id}', ['as' => 'properties.edit', 'middleware' => ['permission:admin.properties.edit'], 'uses' => 'PropertiesController@postEdit']);
    Route::post('properties/delete', ['as' => 'properties.delete', 'middleware' => ['permission:admin.properties.delete'], 'uses' => 'PropertiesController@postDelete']);
    Route::post('properties/status', ['as' => 'properties.status', 'middleware' => ['permission:admin.properties.status'], 'uses' => 'PropertiesController@postStatus']);
    Route::get('properties/images/{id}', ['as' => 'properties.gallery', 'middleware' => ['permission:admin.properties.add'], 'uses' => 'PropertiesController@getGallery']);
    Route::post('upload_image/{id}', ['as' => 'admin.properties.storeMedia', 'uses' => 'PropertiesController@getImage']);
    Route::post('delete_image/{id}', ['as' => 'admin.properties.deleteMedia', 'uses' => 'PropertiesController@deleteImage']);
    Route::post('view_image/{id}', ['as' => 'admin.properties.viewMedia', 'uses' => 'PropertiesController@getImages']);
    //Testimonials Route
    Route::get('testimonials', ['as' => 'testimonials.view', 'middleware' => ['permission:admin.testimonials.view'], 'uses' => 'TestimonialsController@getIndex']);
    Route::get('testimonials/list', ['as' => 'testimonials.list', 'middleware' => ['permission:admin.testimonials.view|admin.testimonials.add|admin.testimonials.edit|admin.testimonials.delete|admin.testimonials.status'], 'uses' => 'TestimonialsController@getList']);
    Route::get('testimonials/add', ['as' => 'testimonials.add', 'middleware' => ['permission:admin.testimonials.add'], 'uses' => 'TestimonialsController@getAdd']);
    Route::post('testimonials/add', ['as' => 'testimonials.add', 'middleware' => ['permission:admin.testimonials.add'], 'uses' => 'TestimonialsController@postAdd']);
    Route::get('testimonials/edit/{id}', ['as' => 'testimonials.edit', 'middleware' => ['permission:admin.testimonials.edit'], 'uses' => 'TestimonialsController@getEdit']);
    Route::post('testimonials/edit/{id}', ['as' => 'testimonials.edit', 'middleware' => ['permission:admin.testimonials.edit'], 'uses' => 'TestimonialsController@postEdit']);
    Route::post('testimonials/delete', ['as' => 'testimonials.delete', 'middleware' => ['permission:admin.testimonials.delete'], 'uses' => 'TestimonialsController@postDelete']);
    Route::post('testimonials/status', ['as' => 'testimonials.status', 'middleware' => ['permission:admin.testimonials.status'], 'uses' => 'TestimonialsController@postStatus']);
    //Partners Route
    Route::get('partners', ['as' => 'partners.view', 'middleware' => ['permission:admin.partners.view|admin.partners.add|admin.partners.edit|admin.partners.delete|admin.partners.status'], 'uses' => 'PartnersController@getIndex']);
    Route::get('partners/list', ['as' => 'partners.list', 'middleware' => ['permission:admin.partners.view|admin.partners.add|admin.partners.edit|admin.partners.delete|admin.partners.status'], 'uses' => 'PartnersController@getList']);
    Route::get('partners/add', ['as' => 'partners.add', 'middleware' => ['permission:admin.partners.add'], 'uses' => 'PartnersController@getAdd']);
    Route::post('partners/add', ['as' => 'partners.add', 'middleware' => ['permission:admin.partners.add'], 'uses' => 'PartnersController@postAdd']);
    Route::get('partners/edit/{id}', ['as' => 'partners.edit', 'middleware' => ['permission:admin.partners.edit'], 'uses' => 'PartnersController@getEdit']);
    Route::post('partners/edit/{id}', ['as' => 'partners.edit', 'middleware' => ['permission:admin.partners.edit'], 'uses' => 'PartnersController@postEdit']);
    Route::post('partners/delete', ['as' => 'partners.delete', 'middleware' => ['permission:admin.partners.delete'], 'uses' => 'PartnersController@postDelete']);
    Route::post('partners/status', ['as' => 'partners.status', 'middleware' => ['permission:admin.partners.status'], 'uses' => 'PartnersController@postStatus']);
    //Advertisements Route
    Route::get('gallery', ['as' => 'gallery.view', 'middleware' => ['permission:admin.gallery.view|admin.gallery.add|admin.gallery.edit|admin.gallery.delete|admin.gallery.status'], 'uses' => 'GalleryController@getIndex']);
    Route::get('gallery/list', ['as' => 'gallery.list', 'middleware' => ['permission:admin.gallery.view|admin.gallery.add|admin.gallery.edit|admin.gallery.delete|admin.gallery.status'], 'uses' => 'GalleryController@getList']);
    Route::get('gallery/add', ['as' => 'gallery.add', 'middleware' => ['permission:admin.gallery.add'], 'uses' => 'GalleryController@getAdd']);
    Route::post('gallery/add', ['as' => 'gallery.add', 'middleware' => ['permission:admin.gallery.add'], 'uses' => 'GalleryController@postAdd']);
    Route::get('gallery/edit/{id}', ['as' => 'gallery.edit', 'middleware' => ['permission:admin.gallery.edit'], 'uses' => 'GalleryController@getEdit']);
    Route::post('gallery/edit/{id}', ['as' => 'gallery.edit', 'middleware' => ['permission:admin.gallery.edit'], 'uses' => 'GalleryController@postEdit']);
    Route::post('gallery/delete', ['as' => 'gallery.delete', 'middleware' => ['permission:admin.gallery.delete'], 'uses' => 'GalleryController@postDelete']);
    Route::post('gallery/status', ['as' => 'gallery.status', 'middleware' => ['permission:admin.gallery.status'], 'uses' => 'GalleryController@postStatus']);

    Route::get('achievements', ['as' => 'achievements.view', 'middleware' => ['permission:admin.achievements.view|admin.achievements.add|admin.achievements.edit|admin.achievements.delete|admin.achievements.status'], 'uses' => 'AchievementsController@getIndex']);
    Route::get('achievements/list', ['as' => 'achievements.list', 'middleware' => ['permission:admin.achievements.view|admin.achievements.add|admin.achievements.edit|admin.achievements.delete|admin.achievements.status'], 'uses' => 'AchievementsController@getList']);
    Route::get('achievements/add', ['as' => 'achievements.add', 'middleware' => ['permission:admin.achievements.add'], 'uses' => 'AchievementsController@getAdd']);
    Route::post('achievements/add', ['as' => 'achievements.add', 'middleware' => ['permission:admin.achievements.add'], 'uses' => 'AchievementsController@postAdd']);
    Route::get('achievements/edit/{id}', ['as' => 'achievements.edit', 'middleware' => ['permission:admin.achievements.edit'], 'uses' => 'AchievementsController@getEdit']);
    Route::post('achievements/edit/{id}', ['as' => 'achievements.edit', 'middleware' => ['permission:admin.achievements.edit'], 'uses' => 'AchievementsController@postEdit']);
    Route::post('achievements/delete', ['as' => 'achievements.delete', 'middleware' => ['permission:admin.achievements.delete'], 'uses' => 'AchievementsController@postDelete']);
    Route::post('achievements/status', ['as' => 'achievements.status', 'middleware' => ['permission:admin.achievements.status'], 'uses' => 'AchievementsController@postStatus']);

    Route::get('advertisements', ['as' => 'advertisements.view', 'middleware' => ['permission:admin.advertisements.view|admin.advertisements.add|admin.advertisements.edit|admin.advertisements.delete|admin.advertisements.status'], 'uses' => 'AdvertisementsController@getIndex']);
    Route::get('advertisements/list', ['as' => 'advertisements.list', 'middleware' => ['permission:admin.advertisements.view|admin.advertisements.add|admin.advertisements.edit|admin.advertisements.delete|admin.advertisements.status'], 'uses' => 'AdvertisementsController@getList']);
    Route::get('advertisements/add', ['as' => 'advertisements.add', 'middleware' => ['permission:admin.advertisements.add'], 'uses' => 'AdvertisementsController@getAdd']);
    Route::post('advertisements/add', ['as' => 'advertisements.add', 'middleware' => ['permission:admin.advertisements.add'], 'uses' => 'AdvertisementsController@postAdd']);
    Route::get('advertisements/edit/{id}', ['as' => 'advertisements.edit', 'middleware' => ['permission:admin.advertisements.edit'], 'uses' => 'AdvertisementsController@getEdit']);
    Route::post('advertisements/edit/{id}', ['as' => 'advertisements.edit', 'middleware' => ['permission:admin.advertisements.edit'], 'uses' => 'AdvertisementsController@postEdit']);
    Route::post('advertisements/delete', ['as' => 'advertisements.delete', 'middleware' => ['permission:admin.advertisements.delete'], 'uses' => 'AdvertisementsController@postDelete']);
    Route::post('advertisements/status', ['as' => 'advertisements.status', 'middleware' => ['permission:admin.advertisements.status'], 'uses' => 'AdvertisementsController@postStatus']);
    // Membership / Purchase / Mail settings (Phase 2)
    Route::get('membership-requests', ['as' => 'membership_requests.view', 'middleware' => ['permission:admin.membership_requests.view|admin.membership_requests.approve|admin.membership_requests.reject'], 'uses' => 'MembershipRequestsController@getIndex']);
    Route::get('membership-requests/list', ['as' => 'membership_requests.list', 'middleware' => ['permission:admin.membership_requests.view|admin.membership_requests.approve|admin.membership_requests.reject'], 'uses' => 'MembershipRequestsController@getList']);
    Route::post('membership-requests/approve', ['as' => 'membership_requests.approve', 'middleware' => ['permission:admin.membership_requests.approve'], 'uses' => 'MembershipRequestsController@postApprove']);
    Route::post('membership-requests/reject', ['as' => 'membership_requests.reject', 'middleware' => ['permission:admin.membership_requests.reject'], 'uses' => 'MembershipRequestsController@postReject']);
    Route::get('membership-requests/edit/{id}', ['as' => 'membership_requests.edit', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.edit'], 'uses' => 'MembershipRequestsController@getEdit']);
    Route::post('membership-requests/edit/{id}', ['as' => 'membership_requests.edit', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.edit'], 'uses' => 'MembershipRequestsController@postEdit']);
    Route::get('membership-requests/password/{id}', ['as' => 'membership_requests.password', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.password'], 'uses' => 'MembershipRequestsController@getPassword']);
    Route::post('membership-requests/password/{id}', ['as' => 'membership_requests.password', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.password'], 'uses' => 'MembershipRequestsController@postPassword']);
    Route::post('membership-requests/delete', ['as' => 'membership_requests.delete', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.delete'], 'uses' => 'MembershipRequestsController@postDelete']);
    Route::post('membership-requests/credentials', ['as' => 'membership_requests.credentials', 'middleware' => ['permission:admin.membership_requests.approve|admin.membership_requests.password'], 'uses' => 'MembershipRequestsController@postCredentials']);

    Route::get('media-purchase-requests', ['as' => 'media_purchase_requests.view', 'middleware' => ['permission:admin.media_purchase_requests.view|admin.media_purchase_requests.manage'], 'uses' => 'MediaPurchaseRequestsController@getIndex']);
    Route::get('media-purchase-requests/list', ['as' => 'media_purchase_requests.list', 'middleware' => ['permission:admin.media_purchase_requests.view|admin.media_purchase_requests.manage'], 'uses' => 'MediaPurchaseRequestsController@getList']);
    Route::post('media-purchase-requests/status', ['as' => 'media_purchase_requests.status', 'middleware' => ['permission:admin.media_purchase_requests.manage'], 'uses' => 'MediaPurchaseRequestsController@postStatus']);

    Route::get('media-activities', ['as' => 'media_activities.view', 'middleware' => ['permission:admin.media_activities.view'], 'uses' => 'MediaActivitiesController@getIndex']);
    Route::post('media-activities/read', ['as' => 'media_activities.read', 'middleware' => ['permission:admin.media_activities.view'], 'uses' => 'MediaActivitiesController@postRead']);

    Route::get('mail-settings', ['as' => 'mail_settings.view', 'middleware' => ['permission:admin.mail_settings.view'], 'uses' => 'MailSettingsController@getIndex']);
    Route::post('mail-settings', ['as' => 'mail_settings.view', 'middleware' => ['permission:admin.mail_settings.view'], 'uses' => 'MailSettingsController@postIndex']);
    Route::post('mail-settings/test', ['as' => 'mail_settings.test', 'middleware' => ['permission:admin.mail_settings.view'], 'uses' => 'MailSettingsController@postTest']);

    // Digital Media — الإعلام الرقمي
    Route::get('digital-media/categories', ['as' => 'digital_media.categories.view', 'middleware' => ['permission:admin.digital_media_categories.view|admin.digital_media_categories.add|admin.digital_media_categories.edit|admin.digital_media_categories.delete|admin.digital_media_categories.status|admin.digital_media_categories.sort'], 'uses' => 'MediaCategoriesController@getIndex']);
    Route::get('digital-media/categories/list', ['as' => 'digital_media.categories.list', 'middleware' => ['permission:admin.digital_media_categories.view|admin.digital_media_categories.add|admin.digital_media_categories.edit|admin.digital_media_categories.delete|admin.digital_media_categories.status|admin.digital_media_categories.sort'], 'uses' => 'MediaCategoriesController@getList']);
    Route::get('digital-media/categories/add', ['as' => 'digital_media.categories.add', 'middleware' => ['permission:admin.digital_media_categories.add'], 'uses' => 'MediaCategoriesController@getAdd']);
    Route::post('digital-media/categories/add', ['as' => 'digital_media.categories.add', 'middleware' => ['permission:admin.digital_media_categories.add'], 'uses' => 'MediaCategoriesController@postAdd']);
    Route::get('digital-media/categories/edit/{id}', ['as' => 'digital_media.categories.edit', 'middleware' => ['permission:admin.digital_media_categories.edit'], 'uses' => 'MediaCategoriesController@getEdit']);
    Route::post('digital-media/categories/edit/{id}', ['as' => 'digital_media.categories.edit', 'middleware' => ['permission:admin.digital_media_categories.edit'], 'uses' => 'MediaCategoriesController@postEdit']);
    Route::post('digital-media/categories/delete', ['as' => 'digital_media.categories.delete', 'middleware' => ['permission:admin.digital_media_categories.delete'], 'uses' => 'MediaCategoriesController@postDelete']);
    Route::post('digital-media/categories/status', ['as' => 'digital_media.categories.status', 'middleware' => ['permission:admin.digital_media_categories.status'], 'uses' => 'MediaCategoriesController@postStatus']);
    Route::post('digital-media/categories/sort', ['as' => 'digital_media.categories.sort', 'middleware' => ['permission:admin.digital_media_categories.sort'], 'uses' => 'MediaCategoriesController@postSort']);

    Route::get('digital-media/tags', ['as' => 'digital_media.tags.view', 'middleware' => ['permission:admin.digital_media_tags.view|admin.digital_media_tags.add|admin.digital_media_tags.edit|admin.digital_media_tags.delete'], 'uses' => 'MediaTagsController@getIndex']);
    Route::get('digital-media/tags/list', ['as' => 'digital_media.tags.list', 'middleware' => ['permission:admin.digital_media_tags.view|admin.digital_media_tags.add|admin.digital_media_tags.edit|admin.digital_media_tags.delete'], 'uses' => 'MediaTagsController@getList']);
    Route::get('digital-media/tags/add', ['as' => 'digital_media.tags.add', 'middleware' => ['permission:admin.digital_media_tags.add'], 'uses' => 'MediaTagsController@getAdd']);
    Route::post('digital-media/tags/add', ['as' => 'digital_media.tags.add', 'middleware' => ['permission:admin.digital_media_tags.add'], 'uses' => 'MediaTagsController@postAdd']);
    Route::get('digital-media/tags/edit/{id}', ['as' => 'digital_media.tags.edit', 'middleware' => ['permission:admin.digital_media_tags.edit'], 'uses' => 'MediaTagsController@getEdit']);
    Route::post('digital-media/tags/edit/{id}', ['as' => 'digital_media.tags.edit', 'middleware' => ['permission:admin.digital_media_tags.edit'], 'uses' => 'MediaTagsController@postEdit']);
    Route::post('digital-media/tags/delete', ['as' => 'digital_media.tags.delete', 'middleware' => ['permission:admin.digital_media_tags.delete'], 'uses' => 'MediaTagsController@postDelete']);

    Route::get('digital-media/items', ['as' => 'digital_media.items.view', 'middleware' => ['permission:admin.digital_media_items.view|admin.digital_media_items.add|admin.digital_media_items.edit|admin.digital_media_items.delete|admin.digital_media_items.sort'], 'uses' => 'MediaItemsController@getIndex']);
    Route::get('digital-media/items/list', ['as' => 'digital_media.items.list', 'middleware' => ['permission:admin.digital_media_items.view|admin.digital_media_items.add|admin.digital_media_items.edit|admin.digital_media_items.delete|admin.digital_media_items.sort'], 'uses' => 'MediaItemsController@getList']);
    Route::get('digital-media/items/preview/{id}', ['as' => 'digital_media.items.preview', 'middleware' => ['permission:admin.digital_media_items.view|admin.digital_media_items.add|admin.digital_media_items.edit|admin.digital_media_items.delete|admin.digital_media_items.sort'], 'uses' => 'MediaItemsController@preview']);
    Route::get('digital-media/items/add', ['as' => 'digital_media.items.add', 'middleware' => ['permission:admin.digital_media_items.add'], 'uses' => 'MediaItemsController@getAdd']);
    Route::post('digital-media/items/add', ['as' => 'digital_media.items.add', 'middleware' => ['permission:admin.digital_media_items.add'], 'uses' => 'MediaItemsController@postAdd']);
    Route::get('digital-media/items/edit/{id}', ['as' => 'digital_media.items.edit', 'middleware' => ['permission:admin.digital_media_items.edit'], 'uses' => 'MediaItemsController@getEdit']);
    Route::post('digital-media/items/edit/{id}', ['as' => 'digital_media.items.edit', 'middleware' => ['permission:admin.digital_media_items.edit'], 'uses' => 'MediaItemsController@postEdit']);
    Route::post('digital-media/items/optimize/{id}', ['as' => 'digital_media.items.optimize', 'middleware' => ['permission:admin.digital_media_items.edit'], 'uses' => 'MediaItemsController@postOptimize']);
    Route::post('digital-media/items/delete', ['as' => 'digital_media.items.delete', 'middleware' => ['permission:admin.digital_media_items.delete'], 'uses' => 'MediaItemsController@postDelete']);
    Route::post('digital-media/items/sort', ['as' => 'digital_media.items.sort', 'middleware' => ['permission:admin.digital_media_items.sort|admin.digital_media_items.edit'], 'uses' => 'MediaItemsController@postSort']);
    Route::post('digital-media/upload-direct', ['as' => 'digital_media.upload.direct', 'middleware' => ['permission:admin.digital_media_items.add|admin.digital_media_items.edit'], 'uses' => 'MediaChunkUploadController@direct']);
    Route::get('digital-media/upload', ['as' => 'digital_media.upload.probe', 'middleware' => ['permission:admin.digital_media_items.add|admin.digital_media_items.edit'], 'uses' => 'MediaChunkUploadController@status']);
    Route::post('digital-media/upload', ['as' => 'digital_media.upload', 'middleware' => ['permission:admin.digital_media_items.add|admin.digital_media_items.edit'], 'uses' => 'MediaChunkUploadController@upload']);
    Route::post('digital-media/items/attach', ['as' => 'digital_media.items.attach', 'middleware' => ['permission:admin.digital_media_items.add|admin.digital_media_items.edit'], 'uses' => 'MediaItemsController@postAttach']);
    // server check for uploads / file manager: disk space & quota, folder permissions, PHP limits, last errors
    Route::get('digital-media/health', ['as' => 'digital_media.health', 'middleware' => ['permission:admin.digital_media_items.add|admin.digital_media_items.edit'], 'uses' => 'MediaChunkUploadController@health']);

    // faq ROUTE
    Route::get('faq', ['as' => 'faq.view', 'middleware' => ['permission:admin.faq.view|admin.faq.add|admin.faq.edit|admin.faq.delete|admin.faq.status'], 'uses' => 'FaqController@getIndex']);
    Route::get('faq/list', ['as' => 'faq.list', 'middleware' => ['permission:admin.faq.view|admin.faq.add|admin.faq.edit|admin.faq.delete|admin.faq.status'], 'uses' => 'FaqController@getList']);
    Route::get('faq/add', ['as' => 'faq.add', 'middleware' => ['permission:admin.faq.add'], 'uses' => 'FaqController@getAdd']);
    Route::post('faq/add', ['as' => 'faq.add', 'middleware' => ['permission:admin.faq.add'], 'uses' => 'FaqController@postAdd']);
    Route::get('faq/edit/{id}', ['as' => 'faq.edit', 'middleware' => ['permission:admin.faq.edit'], 'uses' => 'FaqController@getEdit']);
    Route::post('faq/edit/{id}', ['as' => 'faq.edit', 'middleware' => ['permission:admin.faq.edit'], 'uses' => 'FaqController@postEdit']);
    Route::post('faq/delete', ['as' => 'faq.delete', 'middleware' => ['permission:admin.faq.delete'], 'uses' => 'FaqController@postDelete']);
    Route::post('faq/status', ['as' => 'faq.status', 'middleware' => ['permission:admin.faq.status'], 'uses' => 'FaqController@postStatus']);

    //Course Registrations Route
    Route::get('course_registrations', ['as' => 'course_registrations.view', 'middleware' => ['permission:admin.registrations.view'], 'uses' => 'CourseRegistrationsController@getIndex']);
    Route::get('course_registrations/list', ['as' => 'course_registrations.list', 'middleware' => ['permission:admin.registrations.view'], 'uses' => 'CourseRegistrationsController@getList']);
    Route::get('course_registrations/show/{id}', ['as' => 'course_registrations.show', 'middleware' => ['permission:admin.registrations.view'], 'uses' => 'CourseRegistrationsController@getShow']);
    Route::post('course_registrations/delete', ['as' => 'course_registrations.delete', 'middleware' => ['permission:admin.registrations.delete'], 'uses' => 'CourseRegistrationsController@postDelete']);
    Route::get('course_registrations/export', ['as' => 'course_registrations.export', 'middleware' => ['permission:admin.registrations.export'], 'uses' => 'CourseRegistrationsController@getExport']);
    //Courses Route
    Route::get('courses', ['as' => 'courses.view', 'middleware' => ['permission:admin.courses.view|admin.courses.add|admin.courses.edit|admin.courses.delete|admin.courses.status'], 'uses' => 'CoursesController@getIndex']);
    Route::get('courses/list', ['as' => 'courses.list', 'middleware' => ['permission:admin.courses.view|admin.courses.add|admin.courses.edit|admin.courses.delete|admin.courses.status'], 'uses' => 'CoursesController@getList']);
    Route::get('courses/add', ['as' => 'courses.add', 'middleware' => ['permission:admin.courses.add'], 'uses' => 'CoursesController@getAdd']);
    Route::post('courses/add', ['as' => 'courses.add', 'middleware' => ['permission:admin.courses.add'], 'uses' => 'CoursesController@postAdd']);
    Route::get('courses/edit/{id}', ['as' => 'courses.edit', 'middleware' => ['permission:admin.courses.edit'], 'uses' => 'CoursesController@getEdit']);
    Route::post('courses/edit/{id}', ['as' => 'courses.edit', 'middleware' => ['permission:admin.courses.edit'], 'uses' => 'CoursesController@postEdit']);
    Route::post('courses/delete', ['as' => 'courses.delete', 'middleware' => ['permission:admin.courses.delete'], 'uses' => 'CoursesController@postDelete']);
    Route::post('courses/status', ['as' => 'courses.status', 'middleware' => ['permission:admin.courses.status'], 'uses' => 'CoursesController@postStatus']);
    //Course Candidates Route
    Route::get('course_candidates', ['as' => 'course_candidates.view', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getIndex']);
    Route::get('course_candidates/list', ['as' => 'course_candidates.index_list', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getIndexList']);
    Route::get('course_candidates/export', ['as' => 'course_candidates.export', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getExport']);
    Route::post('course_candidates/remove', ['as' => 'course_candidates.remove_global', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@postRemoveGlobal']);
    Route::post('course_candidates/import', ['as' => 'course_candidates.import', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@postImport']);
    //SMS Route
    Route::post('sms/send', ['as' => 'sms.send', 'middleware' => ['permission:admin.sms.send'], 'uses' => 'SmsController@postSend']);
    Route::get('courses/{id}/candidates', ['as' => 'course_candidates.manage', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getManage']);
    Route::get('courses/{id}/candidates/list', ['as' => 'course_candidates.list', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getList']);
    Route::get('courses/{id}/candidates/current', ['as' => 'course_candidates.current', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@getCurrent']);
    Route::post('courses/{id}/candidates/add', ['as' => 'course_candidates.add', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@postAdd']);
    Route::post('courses/{id}/candidates/add-all', ['as' => 'course_candidates.add_all', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@postAddAll']);
    Route::post('courses/{id}/candidates/remove', ['as' => 'course_candidates.remove', 'middleware' => ['permission:admin.course_candidates.manage'], 'uses' => 'CourseCandidatesController@postRemove']);

    // System tools — one-click cache clear from the admin header
    Route::post('system/clear-cache', ['as' => 'system.clear_cache', 'middleware' => ['permission:admin.system.clear_cache'], 'uses' => 'SystemController@postClearCache']);

    // log out
    Route::get('logout', ['as' => 'app.logout', 'uses' => 'LoginController@getLogout']);
});
