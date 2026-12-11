<?php

namespace Tests;

use App\Project;
use App\Role;
use App\TimeEntry;
use App\User;
use App\WorkType;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

class Laravel13Test extends TestCase
{
    public function testAllResourceFormsBindModelsAndSupportCrud(): void
    {
        $admin = $this->user(true);
        $this->actingAs($admin);
        $entry = $this->entryPayload($admin);
        $resources = [
            'projects' => [Project::class, ['name' => 'Created project'], ['name' => 'Updated project']],
            'roles' => [Role::class, ['title' => 'Created role'], ['title' => 'Updated role']],
            'work_types' => [WorkType::class, ['name' => 'Created type'], ['name' => 'Updated type']],
            'users' => [User::class, ['name' => 'Created user', 'email' => 'created@example.test', 'password' => 'long-test-password', 'role_id' => 2], ['name' => 'Updated user', 'email' => 'created@example.test', 'password' => '', 'role_id' => 2]],
            'time_entries' => [TimeEntry::class, $entry, array_merge($entry, ['end_time' => '2026-01-01 10:00:00'])],
        ];
        foreach ($resources as $resource => [$model, $create, $update]) {
            $this->post('/'.$resource, $create)->assertRedirect();
            $record = $model::orderByDesc('id')->firstOrFail();
            $this->get('/'.$resource.'/'.$record->id.'/edit')->assertOk()
                ->assertSee('action="'.route($resource.'.update', $record->id).'"', false)
                ->assertSee('name="_method" value="PUT"', false);
            foreach (['name', 'title', 'email', 'start_time'] as $field) {
                if (isset($create[$field])) {
                    $this->response->assertSee('value="'.e($create[$field]).'"', false);
                }
            }
            $this->put('/'.$resource.'/'.$record->id, $update)->assertRedirect();
            $this->get('/'.$resource.'/'.$record->id)->assertOk();
            $this->delete('/'.$resource.'/'.$record->id)->assertRedirect();
            $this->assertNull($model::find($record->id));
        }
    }

    public function testLoginFailuresAreRateLimited(): void
    {
        $user = $this->user();
        $payload = ['email' => $user->email, 'password' => 'wrong-password'];
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/login', $payload)->assertUnprocessable();
        }
        $this->postJson('/login', $payload)->assertUnprocessable()->assertSee('Too many login attempts');
        $this->assertGuest();
    }

    public function testLogoutInvalidatesAuthenticationAndPrivateSessionData(): void
    {
        $this->actingAs($this->user())->withSession(['private-note' => 'secret']);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertFalse(session()->has('private-note'));
        $this->get('/projects')->assertRedirect('/login');
    }

    public function testPasswordResetNotificationUsesTheModernResetRoute(): void
    {
        Notification::fake();
        $user = $this->user();
        $this->from('/password/reset')->post('/password/email', ['email' => $user->email])->assertRedirect('/password/reset')->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $this->assertStringContainsString('/password/reset/'.$notification->token, $notification->toMail($user)->actionUrl);
            return true;
        });
        $this->from('/password/reset')->post('/password/email', ['email' => 'missing@example.test'])->assertRedirect('/password/reset')->assertSessionHas('status');
    }

    public function testValidPasswordResetChangesPasswordAndConsumesToken(): void
    {
        $user = $this->user();
        $token = Password::createToken($user);
        $this->get('/password/reset/'.$token.'?email='.urlencode($user->email))->assertOk()->assertSee('value="'.$user->email.'"', false);
        $this->post('/password/reset', ['token' => $token, 'email' => $user->email, 'password' => 'replacement-password', 'password_confirmation' => 'replacement-password'])->assertRedirect('/login');
        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
        $this->assertFalse(DB::table('password_resets')->where('email', $user->email)->exists());
    }

    public function testInvalidResetTokenDoesNotChangePassword(): void
    {
        $user = $this->user();
        $hash = $user->password;
        $this->postJson('/password/reset', ['token' => 'invalid', 'email' => $user->email, 'password' => 'replacement-password', 'password_confirmation' => 'replacement-password'])->assertUnprocessable();
        $this->assertSame($hash, $user->fresh()->password);
    }

    public function testReportReadsRawTimestampsWithACustomDisplayFormat(): void
    {
        config(['app.date_format' => 'd/m/Y', 'app.date_format_js' => 'dd/mm/yy']);
        $user = $this->user();
        $data = $this->entryPayload($user);
        $data['start_time'] = '01/01/2026 08:00:00';
        $data['end_time'] = '01/01/2026 09:00:00';
        $this->actingAs($user)->post('/time_entries', $data)->assertRedirect();
        $this->get('/reports?from=01%2F01%2F2026&to=01%2F01%2F2026')->assertOk()->assertSee('01:00:00');
    }

    public function testOwnerMigrationPreservesLegacyRowsWithoutGuessingOwners(): void
    {
        $owner = $this->user(true);
        $migration = new \AddRecordOwners;
        $migration->down();
        $id = DB::table('projects')->insertGetId(['name' => 'Legacy project']);
        $migration->up();
        $project = Project::findOrFail($id);
        $this->assertSame('Legacy project', $project->name);
        $this->assertNull($project->user_id);
        $this->assertSame(1, Project::visibleTo($owner)->count());
        $this->assertSame(0, Project::visibleTo($this->user())->count());
    }
}
