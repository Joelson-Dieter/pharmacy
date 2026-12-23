<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Medicine;
use Illuminate\Database\Seeder;

class CatalogueSeeder extends Seeder
{
    public function run(): void
    {
        $file = fopen(database_path('data/keml.csv'), 'r');
        fgetcsv($file, null, ',', '"', '');

        while (($row = fgetcsv($file, null, ',', '"', '')) !== false) {
            if (count($row) < 5) continue;
            [$category, $name, $form, $strength, $rx] = array_map('trim', $row);

            Medicine::firstOrCreate(
                ['generic_name' => $name, 'dosage_form' => $form, 'strength' => $strength],
                [
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'prescription_only' => strtolower($rx) === 'yes',
                ],
            );
        }

        fclose($file);
    }
}
