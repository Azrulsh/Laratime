<?php

namespace Tests;

use App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use RuntimeException;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    protected $response;

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        return $this->response = parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    protected $baseUrl = 'http://localhost';

    public function createApplication()
    {
        $app = parent::createApplication();
        $app['config']->set('database.default', 'sqlite');
        $app['config']->set('database.connections.sqlite', [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]);
        $app['config']->set('session.driver', 'array');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('mail.default', 'log');
        $app['config']->set('app.debug', false);
        $app['config']->set('app.timezone', 'UTC');
        date_default_timezone_set('UTC');

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true]);
    }

    protected function user($administrator = false)
    {
        foreach ([1 => 'Administrator', 2 => 'User'] as $id => $title) {
            if (!App\Role::find($id)) {
                App\Role::unguarded(function () use ($id, $title) {
                    App\Role::create(compact('id', 'title'));
                });
            }
        }

        return App\User::create([
            'name' => 'Test User',
            'email' => 'user'.(App\User::withTrashed()->count() + 1).'@example.test',
            'password' => 'test-password',
            'role_id' => $administrator ? 1 : 2,
        ]);
    }

    protected function project($owner, $name = 'Test Project')
    {
        $project = new App\Project(['name' => $name]);
        $project->user_id = $owner ? $owner->id : null;
        $project->save();

        return $project;
    }

    protected function entry($owner, $project, $start = '2026-01-01 08:00:00', $end = '2026-01-01 09:00:00')
    {
        $type = App\WorkType::firstOrCreate(['name' => 'Development']);
        $entry = new App\TimeEntry([
            'project_id' => $project ? $project->id : null,
            'work_type_id' => $type->id,
            'start_time' => $start,
            'end_time' => $end,
        ]);
        $entry->user_id = $owner->id;
        $entry->save();

        return $entry;
    }

    protected function entryPayload($owner)
    {
        $project = $this->project($owner);
        $type = App\WorkType::firstOrCreate(['name' => 'Development']);

        return [
            'project_id' => $project->id, 'work_type_id' => $type->id,
            'start_time' => '2026-01-01 08:00:00', 'end_time' => '2026-01-01 09:00:00',
        ];
    }
}
