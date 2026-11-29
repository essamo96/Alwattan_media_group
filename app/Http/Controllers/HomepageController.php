<?php

namespace App\Http\Controllers;

use App\Models\Sliders;
use App\Models\Services;
use App\Models\Partners;
use App\Models\Testimonials;
use App\Models\News;
use App\Models\Pages;
use App\Models\Advertisements;
use App\Models\Achievement;
use App\Http\Controllers\Frontend\DigitalMediaController;
//use App\Models\Categories;
// use App\Models\Videos;
// use App\Models\Photos;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

class HomepageController extends Controller {

    public function __construct() {
        parent::__construct();
        self::$data['active_menu'] = 'home';
    }

///////////////////////////
    public function getIndex() {
        $locale = LaravelLocalization::getCurrentLocale();
        parent::$data['locale'] = $locale;
        parent::$data['slides'] = Cache::rememberForever('slides_' . $locale, function () use ($locale) {
                    $slides = new Sliders();
                    return $slides->getAllActiveSliders($locale);
                });
        parent::$data['services'] = Cache::rememberForever('services', function () {
                    return Services::all();
                });
        parent::$data['news'] = Cache::rememberForever('lastnews_' . $locale, function () use ($locale) {
                    $news = new News();
                    return $news->getLastNews(4, $locale);
                });
        News::applyFreshViews(parent::$data['news']);
        parent::$data['testimonials'] = Cache::rememberForever('testimonials', function () {
                    $items = new Testimonials();
                    return $items->getAllTestimonials();
                });
        // Not cached: partners is a small, cheap query and must always reflect
        // admin CRUD immediately (a stale "forever" cache previously made newly
        // added partners invisible on the public site until manually cleared).
        parent::$data['partners'] = (new Partners())->getAllPartners();
        // نفس منطق partners: بدون كاش دائم حتى تظهر تعديلات لوحة التحكم فوراً على الواجهة.
        parent::$data['achievements'] = (new Achievement())->getAllActiveAchievements();
        $page = new Pages();
        parent::$data['about'] = $page->getPage(1);

        $ads = new Advertisements();
        parent::$data['ads_banner'] = $ads->getActiveAdvertisementsByType(1);

        parent::$data['digital_media_featured'] = [];
        try {
            if (Schema::hasTable('media_items')) {
                parent::$data['digital_media_featured'] = DigitalMediaController::featuredByType(3);
            }
        } catch (\Throwable $e) {
            parent::$data['digital_media_featured'] = [];
        }

        // سلايدر فيديوهات المحتوى الرقمي (قبل السلايدر الحالي) + قسم البودكاست.
        // بدون كاش دائم: تعديلات لوحة التحكم تظهر فوراً، والاستعلامات صغيرة ومفهرسة.
        $settings = parent::$data['mysettings'];
        parent::$data['hero_videos'] = collect();
        parent::$data['hero_video_mode'] = $settings->heroVideoMode();
        parent::$data['hero_display'] = [
            'logo' => $settings->heroLogoEnabled() ? $settings->heroLogoUrl() : null,
            'logo_position' => $settings->heroLogoPosition(),
            'logo_size' => $settings->heroLogoSize(),
            'typewriter_sound' => $settings->heroTypewriterSound(),
        ];
        parent::$data['podcast_section'] = null;
        try {
            if (Schema::hasTable('media_items')) {
                parent::$data['hero_videos'] = DigitalMediaController::heroSlides();

                if ($settings->podcastSectionEnabled()) {
                    $episodes = DigitalMediaController::podcastEpisodes(
                        $settings->podcast_section_category_id ? (int) $settings->podcast_section_category_id : null,
                        $settings->podcastSectionLimit()
                    );
                    if ($episodes->isNotEmpty()) {
                        parent::$data['podcast_section'] = [
                            'title' => $settings->podcastSectionTitle($locale),
                            'description' => $settings->podcastSectionDescription($locale),
                            'episodes' => $episodes,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return view('frontend.home.view', parent::$data);
    }

}
