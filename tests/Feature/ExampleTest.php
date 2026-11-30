<?php

namespace Tests\Feature;

use App\Models\Employer;
use App\Models\Job;
use App\Models\JobApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertRedirectToRoute('jobs.index');

        $jobsResponse = $this->get(route('jobs.index'));

        $jobsResponse->assertStatus(200);
    }

    public function test_can_view_job_details(): void
    {
        $job = Job::factory()->create();

        $response = $this->get(route('jobs.show', $job));

        $response->assertStatus(200);
        $response->assertSee($job->title);
        $response->assertSee(nl2br(e($job->description)), false);
    }

    public function test_user_can_login_and_is_redirected_to_jobs_page(): void
    {
        $user = User::factory()->create([
            'email' => 'piotr@jura.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('auth.store'), [
            'email' => 'piotr@jura.com',
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('jobs.index');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->delete(route('auth.destroy'));

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_can_view_job_application_form(): void
    {
        $user = User::factory()->create();
        $job = Job::factory()->create();

        $response = $this->actingAs($user)->get(route('job.application.create', $job));

        $response->assertStatus(200);
        $response->assertSee('Your Job Application');
        $response->assertSee('Expected Salary');
    }

    public function test_can_submit_job_application(): void
    {
        Storage::fake('private');

        $user = User::factory()->create();
        $job = Job::factory()->create();
        $file = UploadedFile::fake()->create('cv.pdf', 500, 'application/pdf');

        $response = $this->actingAs($user)->post(route('job.application.store', $job), [
            'expected_salary' => 75000,
            'cv' => $file,
        ]);

        $response->assertRedirectToRoute('jobs.show', $job);
        $this->assertDatabaseHas('job_applications', [
            'user_id' => $user->id,
            'job_id' => $job->id,
            'expected_salary' => 75000,
        ]);
    }

    public function test_wrong_credentials_throws_invalid_credentials_error(): void
    {
        $user = User::factory()->create([
            'email' => 'vimal123@gmail.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->from(route('auth.create'))->post(route('auth.store'), [
            'email' => 'vimal123@gmail.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect(route('auth.create'));
        $response->assertSessionHas('error', 'Invalid credentials');
        $this->assertGuest();
    }

    public function test_user_cannot_apply_twice_to_same_job(): void
    {
        Storage::fake('private');

        $user = User::factory()->create();
        $job = Job::factory()->create();
        $file = UploadedFile::fake()->create('cv.pdf', 500, 'application/pdf');

        $this->actingAs($user)->post(route('job.application.store', $job), [
            'expected_salary' => 75000,
            'cv' => $file,
        ]);

        $response = $this->actingAs($user)->get(route('job.application.create', $job));
        $response->assertStatus(403);
    }

    public function test_user_without_employer_redirected_when_accessing_my_jobs(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('my-jobs.index'));

        $response->assertRedirectToRoute('employer.create');
        $response->assertSessionHas('error', 'You need to register as an employer first!');
    }

    public function test_user_with_employer_can_access_my_jobs(): void
    {
        $user = User::factory()->create();
        Employer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('my-jobs.index'));

        $response->assertStatus(200);
    }

    public function test_user_without_employer_can_view_employer_create(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('employer.create'));

        $response->assertStatus(200);
        $response->assertSee('Company Name');
    }

    public function test_user_with_employer_cannot_view_employer_create(): void
    {
        $user = User::factory()->create();
        Employer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('employer.create'));

        $response->assertStatus(403);
    }

    public function test_user_can_create_employer(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('employer.store'), [
            'company_name' => 'Acme Corporation',
        ]);

        $response->assertRedirectToRoute('jobs.index');
        $this->assertDatabaseHas('employers', [
            'user_id' => $user->id,
            'company_name' => 'Acme Corporation',
        ]);
    }

    public function test_employer_can_view_create_job_page(): void
    {
        $user = User::factory()->create();
        Employer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get(route('my-jobs.create'));

        $response->assertStatus(200);
        $response->assertSee('Job Title');
        $response->assertSee('Location');
        $response->assertSee('Salary');
        $response->assertSee('Description');
        $response->assertSee('Experience');
        $response->assertSee('Category');
        $response->assertSee('Create Job');
    }

    public function test_employer_can_create_a_job(): void
    {
        $user = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->post(route('my-jobs.store'), [
            'title' => 'Senior Laravel Developer',
            'location' => 'Remote',
            'salary' => 95000,
            'description' => 'Great role building modern web applications.',
            'experience' => 'senior',
            'category' => 'IT',
        ]);

        $response->assertRedirectToRoute('my-jobs.index');
        $this->assertDatabaseHas('jobs', [
            'employer_id' => $employer->id,
            'title' => 'Senior Laravel Developer',
            'location' => 'Remote',
            'salary' => 95000,
            'experience' => 'senior',
            'category' => 'IT',
        ]);
    }

    public function test_employer_can_view_applicant_details_and_download_link_on_my_jobs(): void
    {
        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $applicant = User::factory()->create(['name' => 'Jane Candidate']);
        $application = JobApplication::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
            'expected_salary' => 50000,
            'cv_path' => 'cvs/sample.pdf',
        ]);

        $response = $this->actingAs($employerUser)->get(route('my-jobs.index'));

        $response->assertStatus(200);
        $response->assertSee('Jane Candidate');
        $response->assertSee('$50,000');
        $response->assertSee(route('my-jobs.download-cv', $application));
    }

    public function test_employer_can_download_applicant_cv(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('cvs/candidate_cv.pdf', 'dummy pdf content');

        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $applicant = User::factory()->create(['name' => 'Jane Candidate']);
        $application = JobApplication::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
            'cv_path' => 'cvs/candidate_cv.pdf',
        ]);

        $response = $this->actingAs($employerUser)->get(route('my-jobs.download-cv', $application));

        $response->assertStatus(200);
        $response->assertDownload('candidate_cv.pdf');
    }

    public function test_unauthorized_user_cannot_download_applicant_cv(): void
    {
        Storage::fake('private');
        Storage::disk('private')->put('cvs/candidate_cv.pdf', 'dummy pdf content');

        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $otherUser = User::factory()->create();
        Employer::factory()->create(['user_id' => $otherUser->id]);

        $applicant = User::factory()->create();
        $application = JobApplication::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
            'cv_path' => 'cvs/candidate_cv.pdf',
        ]);

        $response = $this->actingAs($otherUser)->get(route('my-jobs.download-cv', $application));

        $response->assertStatus(403);
    }

    public function test_employer_can_delete_their_job(): void
    {
        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $applicant = User::factory()->create();
        JobApplication::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
        ]);

        $response = $this->actingAs($employerUser)->delete(route('my-jobs.destroy', $job));

        $response->assertRedirectToRoute('my-jobs.index');
        $this->assertSoftDeleted('jobs', ['id' => $job->id]);
    }

    public function test_employer_can_view_edit_job_page(): void
    {
        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id, 'title' => 'Initial Title']);

        $response = $this->actingAs($employerUser)->get(route('my-jobs.edit', $job));

        $response->assertStatus(200);
        $response->assertSee('Initial Title');
        $response->assertSee('Edit Job');
    }

    public function test_employer_can_update_their_job(): void
    {
        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id, 'title' => 'Old Title']);

        $response = $this->actingAs($employerUser)->put(route('my-jobs.update', $job), [
            'title' => 'Updated Title',
            'location' => 'Bangalore',
            'salary' => 80000,
            'description' => 'Updated job description.',
            'experience' => 'senior',
            'category' => 'IT',
        ]);

        $response->assertRedirectToRoute('my-jobs.index');
        $this->assertDatabaseHas('jobs', [
            'id' => $job->id,
            'title' => 'Updated Title',
            'location' => 'Bangalore',
            'salary' => 80000,
        ]);
    }

    public function test_employer_cannot_edit_job_with_applications(): void
    {
        $employerUser = User::factory()->create();
        $employer = Employer::factory()->create(['user_id' => $employerUser->id]);
        $job = Job::factory()->create(['employer_id' => $employer->id]);

        $applicant = User::factory()->create();
        JobApplication::factory()->create([
            'job_id' => $job->id,
            'user_id' => $applicant->id,
        ]);

        $response = $this->actingAs($employerUser)->get(route('my-jobs.edit', $job));

        $response->assertStatus(403);
    }
}
