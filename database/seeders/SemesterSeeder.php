<?php

namespace Database\Seeders;

use App\Models\Semester;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SemesterSeeder extends Seeder
{
    use TolakDiProduction;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->tolakDiProduction();

        //
        Semester::create([
            'nama_semester' => "I"
        ]);
        Semester::create([
            'nama_semester' => "II"
        ]);
    }
}
