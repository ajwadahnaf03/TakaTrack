<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/** The default category set every user sees (user_id NULL). */
class DefaultCategorySeeder extends Seeder
{
    public const DEFAULTS = [
        'expense' => [
            'Food' => ['Meals', 'Snacks', 'Groceries'],
            'Transport' => ['Bus', 'Rickshaw / CNG', 'Ride sharing'],
            'Housing' => ['Rent', 'Mess / hostel fee', 'Utilities'],
            'Education' => ['Tuition', 'Books', 'Stationery'],
            'Mobile & Internet' => [],
            'Health' => [],
            'Shopping' => [],
            'Entertainment' => [],
            'Other expense' => [],
        ],
        'income' => [
            'Allowance' => [],
            'Salary' => [],
            'Freelance' => [],
            'Tuition income' => [],
            'Scholarship' => [],
            'Gift' => [],
            'Other income' => [],
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $type => $parents) {
            foreach ($parents as $name => $children) {
                $parent = Category::firstOrCreate(
                    ['user_id' => null, 'parent_id' => null, 'name' => $name, 'type' => $type]
                );

                foreach ($children as $child) {
                    Category::firstOrCreate(
                        ['user_id' => null, 'parent_id' => $parent->id, 'name' => $child, 'type' => $type]
                    );
                }
            }
        }
    }
}
