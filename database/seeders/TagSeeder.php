<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Tag;

class TagSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Tag::create(['name' => 'Technology']);
        Tag::create(['name' => 'Health']);
        Tag::create(['name' => 'Business']);
        Tag::create(['name' => 'Education']);
        Tag::create(['name' => 'Science']);
    }
}
