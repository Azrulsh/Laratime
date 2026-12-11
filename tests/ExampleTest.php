<?php

class ExampleTest extends TestCase
{
    public function testGuestCanOpenLoginAndIsRedirectedFromProtectedPages()
    {
        $this->get('/login')->assertResponseStatus(200);
        $this->get('/projects')->assertRedirectedTo('/login');
    }

    public function testLoginAuthenticatesAndRedirectsHome()
    {
        $user = $this->user();
        $this->post('/login', ['email' => $user->email, 'password' => 'test-password']);
        $this->assertRedirectedTo('/home');
        $this->assertEquals($user->id, Auth::id());
    }

    public function testRegistrationRoutesAreUnavailable()
    {
        $this->get('/register')->assertResponseStatus(404);
        $this->post('/register', ['name' => 'Unexpected', 'email' => 'unexpected@example.test', 'password' => 'test-password', 'password_confirmation' => 'test-password'])->assertResponseStatus(404);
        $this->assertEquals(0, App\User::count());
    }

    public function testEveryRegisteredControllerActionExists()
    {
        foreach (Route::getRoutes() as $route) {
            $action = $route->getActionName();
            if ($action === 'Closure') {
                continue;
            }
            list($controller, $method) = explode('@', $action);
            $this->assertTrue(class_exists($controller), $controller.' must exist');
            $this->assertTrue(method_exists($controller, $method), $action.' must exist');
        }
    }

    public function testAdminPagesRenderAndContainOneLogoutForm()
    {
        $this->actingAs($this->user(true));
        foreach (['/home', '/users', '/users/create', '/roles', '/roles/create', '/projects', '/projects/create', '/time_entries', '/time_entries/create', '/work_types', '/work_types/create', '/user_actions', '/reports'] as $uri) {
            $this->get($uri)->assertResponseStatus(200);
            $this->assertSame(1, substr_count($this->response->getContent(), 'id="logout"'), $uri);
        }
    }

    public function testRegularNavigationHidesAdminLinks()
    {
        $this->actingAs($this->user())->get('/home')->assertResponseStatus(200);
        $this->assertNotContains('Manage Users', $this->response->getContent());
        $this->assertNotContains('http://fonts.googleapis.com', $this->response->getContent());
    }
}
