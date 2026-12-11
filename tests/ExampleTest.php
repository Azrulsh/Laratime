<?php

namespace Tests;

use App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class ExampleTest extends TestCase
{
    public function testGuestCanOpenLoginAndIsRedirectedFromProtectedPages()
    {
        $this->get('/login')->assertStatus(200);
        $this->get('/projects')->assertRedirect('/login');
    }

    public function testLoginAuthenticatesAndRedirectsHome()
    {
        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'test-password']);
        $this->response->assertRedirect('/home');
        $this->assertEquals($user->id, Auth::id());
    }

    public function testRegistrationRoutesAreUnavailable()
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', ['name' => 'Unexpected', 'email' => 'unexpected@example.test', 'password' => 'test-password', 'password_confirmation' => 'test-password'])->assertStatus(404);
        $this->assertEquals(0, App\User::count());
    }

    public function testEveryRegisteredControllerActionExists()
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if ($action === 'Closure') {
                continue;
            }
            [$controller, $method] = str_contains($action, '@') ? explode('@', $action, 2) : [$action, '__invoke'];
            $this->assertTrue(class_exists($controller), $controller.' must exist');
            $this->assertTrue(method_exists($controller, $method), $action.' must exist');
        }
    }

    public function testAdminPagesRenderAndContainOneLogoutForm()
    {
        $this->actingAs($this->user(true));
        foreach (['/home', '/users', '/users/create', '/roles', '/roles/create', '/projects', '/projects/create', '/time_entries', '/time_entries/create', '/work_types', '/work_types/create', '/user_actions', '/reports'] as $uri) {
            $this->get($uri)->assertStatus(200);
            $this->assertSame(1, substr_count($this->response->getContent(), 'id="logout"'), $uri);
        }
    }

    public function testRegularNavigationHidesAdminLinks()
    {
        $this->actingAs($this->user())->get('/home')->assertStatus(200);
        $this->assertStringNotContainsString('Manage Users', $this->response->getContent());
        $this->assertStringNotContainsString('http://fonts.googleapis.com', $this->response->getContent());
    }
}
