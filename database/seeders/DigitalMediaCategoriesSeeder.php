<?php

namespace Database\Seeders;

use App\Models\MediaCategory;
use Illuminate\Database\Seeder;

class DigitalMediaCategoriesSeeder extends Seeder
{
    public function run()
    {
        $categories = [
            [
                'slug' => 'podcast',
                'type' => 'podcast',
                'name_ar' => 'بودكاست',
                'name_en' => 'Podcast',
                'description_ar' => 'حلقات البودكاست الصوتية ضمن الإعلام الرقمي',
                'description_en' => 'Audio podcast episodes under Digital Media',
                'sort_order' => 1,
            ],
            [
                'slug' => 'live',
                'type' => 'live',
                'name_ar' => 'بث مباشر',
                'name_en' => 'Live',
                'description_ar' => 'البث المباشر والروابط الحية',
                'description_en' => 'Live streams and live URLs',
                'sort_order' => 2,
            ],
            [
                'slug' => 'short-videos',
                'type' => 'short_video',
                'name_ar' => 'فيديوهات قصيرة',
                'name_en' => 'Short Videos',
                'description_ar' => 'مقاطع فيديو قصيرة',
                'description_en' => 'Short-form video clips',
                'sort_order' => 3,
            ],
            [
                'slug' => 'long-videos',
                'type' => 'long_video',
                'name_ar' => 'فيديوهات طويلة',
                'name_en' => 'Long Videos',
                'description_ar' => 'مقاطع فيديو طويلة وتقارير موسعة',
                'description_en' => 'Long-form videos and reports',
                'sort_order' => 4,
            ],
        ];

        foreach ($categories as $row) {
            MediaCategory::withTrashed()->updateOrCreate(
                ['type' => $row['type']],
                array_merge($row, ['is_active' => true, 'deleted_at' => null])
            );
        }
    }
}
