<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $servicesData = [
            // Studio & Shoot Time
            [
                'name' => 'Extra Studio Hour',
                'category' => 'Shoot Time',
                'description' => 'Additional 60 minutes of studio shoot time with photographer and lighting assistant.',
                'price' => 1500.00,
                'duration_minutes' => 60,
                'max_quantity' => 4,
                'is_active' => true,
            ],
            [
                'name' => 'Outdoor / Location Extension',
                'category' => 'Shoot Time',
                'description' => '90-minute location extension within 15 km of the studio.',
                'price' => 2500.00,
                'duration_minutes' => 90,
                'max_quantity' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'Additional Subject / Headcount',
                'category' => 'Shoot Time',
                'description' => 'Add an extra person beyond the package allocation for group portraits.',
                'price' => 500.00,
                'duration_minutes' => 0,
                'max_quantity' => 10,
                'is_active' => true,
            ],

            // Digital & Retouching
            [
                'name' => 'Master Retouched Digital Photo',
                'category' => 'Digital & Retouching',
                'description' => 'High-resolution magazine-grade retouching for one chosen photo.',
                'price' => 250.00,
                'duration_minutes' => 0,
                'max_quantity' => 50,
                'is_active' => true,
            ],
            [
                'name' => 'Rush Editing (24-Hour Turnaround)',
                'category' => 'Digital & Retouching',
                'description' => 'Priority post-processing and delivery within 24 hours of session.',
                'price' => 2000.00,
                'duration_minutes' => 0,
                'max_quantity' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'All RAW soft copies via USB Drive',
                'category' => 'Digital & Retouching',
                'description' => 'All uncompressed RAW and JPEG captures delivered on an engraved 64GB USB drive.',
                'price' => 1200.00,
                'duration_minutes' => 0,
                'max_quantity' => 1,
                'is_active' => true,
            ],

            // Prints & Keepsakes
            [
                'name' => 'Framed 8x10 Fine Art Print',
                'category' => 'Prints & Keepsakes',
                'description' => 'Archival matte print mounted in a minimalist wooden frame (black, white, or natural oak).',
                'price' => 850.00,
                'duration_minutes' => 0,
                'max_quantity' => 5,
                'is_active' => true,
            ],
            [
                'name' => 'Framed 16x20 Gallery Canvas',
                'category' => 'Prints & Keepsakes',
                'description' => 'Stretched fine-art canvas with protective UV matte coating, ready to hang.',
                'price' => 2200.00,
                'duration_minutes' => 0,
                'max_quantity' => 3,
                'is_active' => true,
            ],
            [
                'name' => '20-Page Hardbound Premium Photo Album',
                'category' => 'Prints & Keepsakes',
                'description' => '8x10 flush-mount lay-flat photo book printed on luster photographic paper with linen cover.',
                'price' => 3500.00,
                'duration_minutes' => 0,
                'max_quantity' => 3,
                'is_active' => true,
            ],

            // Styling & Glam
            [
                'name' => 'Professional Hair and Makeup Artistry (HMUA)',
                'category' => 'Styling & Glam',
                'description' => 'Complete hair styling and high-definition photo makeup by in-house artist.',
                'price' => 2500.00,
                'duration_minutes' => 45,
                'max_quantity' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'Wardrobe & Conceptual Backdrop Styling',
                'category' => 'Styling & Glam',
                'description' => 'Curated wardrobe consultation, prop styling, and custom seamless color backdrop setup.',
                'price' => 3000.00,
                'duration_minutes' => 30,
                'max_quantity' => 1,
                'is_active' => true,
            ],
        ];

        $services = [];
        foreach ($servicesData as $item) {
            $item['slug'] = Str::slug($item['name']);
            $service = Service::query()->updateOrCreate(['slug' => $item['slug']], $item);
            $services[$item['name']] = $service;
        }

        // Packages with inclusions
        $packagesData = [
            [
                'name' => 'Essential Portrait Session',
                'slug' => 'essential-portrait-session',
                'description' => 'Perfect for professional headshots, graduation milestones, modeling portfolios, and creative solo concepts in our daylight studio.',
                'price' => 3500.00,
                'duration_minutes' => 60,
                'is_active' => true,
                'is_archived' => false,
                'inclusions' => [
                    'Master Retouched Digital Photo' => 10,
                ],
            ],
            [
                'name' => 'Couples & Pre-Nup Session',
                'slug' => 'couples-pre-nup-session',
                'description' => 'A relaxed 2-hour experience capturing your authentic chemistry, engagements, anniversaries, or save-the-date memories.',
                'price' => 7500.00,
                'duration_minutes' => 120,
                'is_active' => true,
                'is_archived' => false,
                'inclusions' => [
                    'Master Retouched Digital Photo' => 25,
                    'Framed 8x10 Fine Art Print' => 1,
                ],
            ],
            [
                'name' => 'Family & Milestone Studio',
                'slug' => 'family-milestone-studio',
                'description' => 'Spacious daylight set with gentle posing direction for families up to 8 members, baby milestones, and multigenerational portraits.',
                'price' => 9500.00,
                'duration_minutes' => 150,
                'is_active' => true,
                'is_archived' => false,
                'inclusions' => [
                    'Master Retouched Digital Photo' => 35,
                    'Framed 8x10 Fine Art Print' => 2,
                    'Additional Subject / Headcount' => 3,
                ],
            ],
            [
                'name' => 'Intimate Wedding & Civil Rite Coverage',
                'slug' => 'intimate-wedding-coverage',
                'description' => 'Four hours of dedicated ceremony and studio portraits with lead photographer and assistant, complete with a luxury lay-flat album.',
                'price' => 15000.00,
                'duration_minutes' => 240,
                'is_active' => true,
                'is_archived' => false,
                'inclusions' => [
                    'Master Retouched Digital Photo' => 50,
                    '20-Page Hardbound Premium Photo Album' => 1,
                    'All RAW soft copies via USB Drive' => 1,
                ],
            ],
            [
                'name' => 'Vintage Studio Legacy',
                'slug' => 'vintage-studio-legacy',
                'description' => 'Old seasonal catalog package kept in archive for historical booking reference.',
                'price' => 5000.00,
                'duration_minutes' => 90,
                'is_active' => false,
                'is_archived' => true,
                'inclusions' => [],
            ],
        ];

        foreach ($packagesData as $pData) {
            $inclusions = $pData['inclusions'];
            unset($pData['inclusions']);

            $package = Package::query()->updateOrCreate(['slug' => $pData['slug']], $pData);

            $syncData = [];
            foreach ($inclusions as $serviceName => $qty) {
                if (isset($services[$serviceName])) {
                    $syncData[$services[$serviceName]->id] = ['included_quantity' => $qty];
                }
            }
            $package->services()->sync($syncData);
        }
    }
}
