<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Settings extends Model {

    use SoftDeletes;

    protected $table = 'settings';
    protected $fillable = ['title_ar', 'title_en', 'description_ar', 'description_en', 'tags_ar', 'tags_en', 'contact_email', 'address', 'phone1', 'phone2', 'award', 'experinace', 'idea', 'projects', 'default_views', 'watermark_enabled', 'watermark_logo', 'watermark_position', 'watermark_opacity', 'watermark_size',
        'media_encryption_enabled', 'hero_video_mode',
        'podcast_section_enabled', 'podcast_section_title_ar', 'podcast_section_title_en',
        'podcast_section_description_ar', 'podcast_section_description_en',
        'podcast_section_category_id', 'podcast_section_limit',
        'hero_logo_enabled', 'hero_logo_position', 'hero_logo_size', 'hero_typewriter_sound'];

    public const HERO_VIDEO_MODES = ['click', 'autoplay_muted'];

    /** Platform-logo positions over the hero video player (physical sides, as the admin sees them). */
    public const HERO_LOGO_POSITIONS = [
        'top-right' => 'أعلى اليمين',
        'top' => 'أعلى الوسط',
        'top-left' => 'أعلى اليسار',
    ];

    public function heroLogoEnabled(): bool
    {
        $value = $this->getAttribute('hero_logo_enabled');
        return $value === null ? true : (bool) $value;
    }

    public function heroLogoPosition(): string
    {
        $position = (string) $this->getAttribute('hero_logo_position');
        return array_key_exists($position, self::HERO_LOGO_POSITIONS) ? $position : 'top-left';
    }

    /** Logo width as a percentage of the player width. */
    public function heroLogoSize(): int
    {
        $size = (int) $this->getAttribute('hero_logo_size');
        return $size > 0 ? max(6, min(30, $size)) : 14;
    }

    /** The watermark logo when one is uploaded, otherwise the site logo. */
    public function heroLogoUrl(): string
    {
        $logo = (string) $this->getAttribute('watermark_logo');
        return $logo !== '' ? url(ltrim($logo, '/')) : asset('assets/front/images/mediagrope.png');
    }

    public function heroTypewriterSound(): bool
    {
        $value = $this->getAttribute('hero_typewriter_sound');
        return $value === null ? true : (bool) $value;
    }

    public const DEFAULT_PODCAST_TITLE = ['ar' => 'أصوات من غزة', 'en' => 'Voices from Gaza'];

    /** Encryption is on unless the admin switched it off (missing column = old behaviour = on). */
    public function mediaEncryptionEnabled(): bool
    {
        $value = $this->getAttribute('media_encryption_enabled');
        return $value === null ? true : (bool) $value;
    }

    public function heroVideoMode(): string
    {
        $mode = (string) $this->getAttribute('hero_video_mode');
        return in_array($mode, self::HERO_VIDEO_MODES, true) ? $mode : 'click';
    }

    public function podcastSectionEnabled(): bool
    {
        $value = $this->getAttribute('podcast_section_enabled');
        return $value === null ? true : (bool) $value;
    }

    public function podcastSectionTitle(string $locale): string
    {
        // a blank translation falls back to that language's default, never to the other language
        $locale = $locale === 'en' ? 'en' : 'ar';
        $title = trim((string) $this->getAttribute('podcast_section_title_' . $locale));
        return $title !== '' ? $title : self::DEFAULT_PODCAST_TITLE[$locale];
    }

    /** Empty when not set: the view then shows the translated default intro. */
    public function podcastSectionDescription(string $locale): string
    {
        $locale = $locale === 'en' ? 'en' : 'ar';
        return trim((string) $this->getAttribute('podcast_section_description_' . $locale));
    }

    public function podcastSectionLimit(): int
    {
        $limit = (int) $this->getAttribute('podcast_section_limit');
        return $limit > 0 ? min($limit, 12) : 6;
    }

}
