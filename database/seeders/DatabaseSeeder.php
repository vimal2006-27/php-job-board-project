<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use App\Models\Employer;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $piotr = User::factory()->create([
            'name' => 'Piotr Jura',
            'email' => 'piotr@jura.com',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);
        $demo = User::factory()->create([
            'name' => 'Demo User',
            'email' => 'demo@gmail.com',
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);
        $vimal = User::factory()->create([
            'name' => 'Vimal',
            'email' => 'vimal123@gmail.com',
            'password' => bcrypt('vim123'),
            'email_verified_at' => now(),
            'remember_token' => Str::random(10),
        ]);

        $piotrEmployer = Employer::factory()->create([
            'company_name' => 'Fado Code Camp',
            'user_id' => $piotr->id,
        ]);

        $piotrJob = Job::factory()->create([
            'title' => 'Teaching Assistant',
            'salary' => 20000,
            'location' => 'Poland',
            'category' => 'IT',
            'experience' => 'entry',
            'employer_id' => $piotrEmployer->id,
        ]);

        JobApplication::factory()->create([
            'job_id' => $piotrJob->id,
            'user_id' => $demo->id,
            'expected_salary' => 45000,
            'cv_path' => 'cvs/sample_cv.pdf',
        ]);

        $vimalEmployer = Employer::factory()->create([
            'company_name' => 'It company',
            'user_id' => $vimal->id,
        ]);

        User::factory(300)->create();

        $users = User::all()->shuffle();

        for ($i = 0; $i < 20; $i++) {
            Employer::factory()->create([
                'user_id' => $users->pop()->id,
            ]);
        }

        $employers = Employer::all();

        for ($i = 0; $i < 100; $i++) {
            Job::factory()->create([
                'employer_id' => $employers->random()->id,
            ]);
        }

        foreach ($users as $user) {
            $jobs = Job::inRandomOrder()->take(rand(0, 4))->get();

            foreach ($jobs as $job) {
                JobApplication::factory()->create([
                    'job_id' => $job->id,
                    'user_id' => $user->id,
                ]);
            }
        }
    }
}
