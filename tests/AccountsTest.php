<?php

class AccountsTest extends TestCase
{
    public function testAdminCanUpdateAccountWithUnchangedEmailAndPassword()
    {
        $admin = $this->user(true);
        $hash = $admin->password;
        $this->actingAs($admin)->json('PUT', '/users/'.$admin->id, [
            'name' => 'Renamed', 'email' => $admin->email, 'role_id' => 1, 'password' => '',
        ])->assertResponseStatus(302);
        $saved = App\User::find($admin->id);
        $this->assertSame('Renamed', $saved->name);
        $this->assertSame($hash, $saved->password);
    }

    public function testCreateRequiresPasswordAndRejectsShortPasswords()
    {
        $this->actingAs($this->user(true));
        $data = ['name' => 'New', 'email' => 'new@example.test', 'role_id' => 2];
        $this->json('POST', '/users', $data)->assertResponseStatus(422);
        $data['password'] = 'short';
        $this->json('POST', '/users', $data)->assertResponseStatus(422);
        $data['password'] = 'long-enough-password';
        $this->json('POST', '/users', $data)->assertResponseStatus(302);
        $this->assertTrue(Hash::check($data['password'], App\User::where('email', $data['email'])->firstOrFail()->password));
    }

    public function testUpdateRejectsDuplicateEmailAndInvalidRole()
    {
        $admin = $this->user(true);
        $other = $this->user();
        $this->actingAs($admin)->json('PUT', '/users/'.$admin->id, ['name' => 'Admin', 'email' => $other->email, 'role_id' => 1])->assertResponseStatus(422);
        $this->json('PUT', '/users/'.$other->id, ['name' => 'Other', 'email' => $other->email, 'role_id' => 9999])->assertResponseStatus(422);
    }

    public function testRegularUsersCannotReadAdministrationOrAuditLogs()
    {
        $user = $this->user();
        $this->actingAs($user);
        foreach (['/users', '/roles', '/user_actions'] as $uri) {
            $this->json('GET', $uri)->assertResponseStatus(403);
        }
    }

    public function testAdminCanReadAuditLog()
    {
        $this->actingAs($this->user(true))->get('/user_actions')->assertResponseStatus(200);
    }

    public function testSelfDeletionAndBulkSelfDeletionAreRejectedAtomically()
    {
        $admin = $this->user(true);
        $other = $this->user();
        $this->actingAs($admin)->json('DELETE', '/users/'.$admin->id)->assertResponseStatus(422);
        $this->json('POST', '/users_mass_destroy', ['ids' => [$admin->id, $other->id]])->assertResponseStatus(422);
        $this->assertEquals(2, App\User::count());
    }

    public function testLastAdministratorCannotBeDemoted()
    {
        $admin = $this->user(true);
        $this->actingAs($admin)->json('PUT', '/users/'.$admin->id, ['name' => 'Admin', 'email' => $admin->email, 'role_id' => 2])->assertResponseStatus(422);
        $this->assertEquals(1, App\User::find($admin->id)->role_id);
    }

    public function testDemotionIsAllowedWhenAnotherAdministratorRemains()
    {
        $admin = $this->user(true);
        $otherAdmin = $this->user(true);
        $this->actingAs($admin)->json('PUT', '/users/'.$otherAdmin->id, ['name' => 'Other', 'email' => $otherAdmin->email, 'role_id' => 2])->assertResponseStatus(302);
        $this->assertEquals(2, App\User::find($otherAdmin->id)->role_id);
    }

    public function testAccountSecretsAreNotSerializedOrDisplayed()
    {
        $admin = $this->user(true);
        $admin->remember_token = 'private-browser-token';
        $admin->save();
        $this->assertArrayNotHasKey('password', $admin->toArray());
        $this->assertArrayNotHasKey('remember_token', $admin->toArray());
        $this->actingAs($admin)->get('/users/'.$admin->id)->assertResponseStatus(200);
        $this->assertNotContains('private-browser-token', $this->response->getContent());
        $admin->fill(['remember_token' => 'attacker-value']);
        $this->assertSame('private-browser-token', $admin->remember_token);
    }

    public function testAssignedAndAdministratorRolesCannotBeDeleted()
    {
        $admin = $this->user(true);
        $this->user();
        $this->actingAs($admin)->json('DELETE', '/roles/1')->assertResponseStatus(422);
        $this->json('DELETE', '/roles/2')->assertResponseStatus(422);
        $this->assertEquals(2, App\Role::count());
    }

    public function testUnusedRoleCanBeDeleted()
    {
        $this->actingAs($this->user(true));
        $role = App\Role::create(['title' => 'Unused']);
        $this->json('DELETE', '/roles/'.$role->id)->assertResponseStatus(302);
        $this->assertNull(App\Role::find($role->id));
    }

    public function testDeletedRoleDoesNotGrantAdministratorPrivileges()
    {
        $admin = $this->user(true);
        App\Role::find(1)->delete();
        $this->assertFalse($admin->isAdministrator());
        $this->actingAs($admin)->json('GET', '/users')->assertResponseStatus(403);
    }

    public function testDatabaseRejectsDuplicateEmails()
    {
        $user = $this->user();
        $this->setExpectedException(Illuminate\Database\QueryException::class);
        DB::table('users')->insert(['name' => 'Duplicate', 'email' => $user->email, 'password' => 'irrelevant']);
    }
}
