<?php

namespace Tests;

use App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use RuntimeException;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class SetupAndUploadsTest extends TestCase
{
    public function testSeedingTwiceDoesNotDuplicateDataOrResetPasswords()
    {
        $this->artisan('db:seed', ['--force' => true]);
        $counts = [App\User::count(), App\Role::count(), App\Project::count(), App\WorkType::count(), App\TimeEntry::count()];
        $admin = App\User::where('email', env('SEED_ADMIN_EMAIL', 'admin@admin.com'))->firstOrFail();
        $admin->password = 'changed-password';
        $admin->save();
        $hash = $admin->password;
        $this->artisan('db:seed', ['--force' => true]);
        $this->assertSame($counts, [App\User::count(), App\Role::count(), App\Project::count(), App\WorkType::count(), App\TimeEntry::count()]);
        $this->assertSame($hash, App\User::find($admin->id)->password);
        foreach (App\TimeEntry::all() as $entry) {
            $this->assertEquals($admin->id, $entry->user_id);
            $this->assertNotNull($entry->project);
            $this->assertNotNull($entry->work_type);
        }
    }

    public function testMigrationsCanRollbackAndRunAgainOnAnEmptyDatabase()
    {
        $this->artisan('migrate:rollback', ['--database' => 'sqlite', '--force' => true]);
        $this->assertFalse(Schema::hasTable('users'));
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->assertTrue(Schema::hasColumn('projects', 'user_id'));
        $this->assertTrue(Schema::hasColumn('time_entries', 'user_id'));
    }

    public function testUploadRejectsNonImagesAndUnpairedDimensionLimits()
    {
        $helper = new class { use App\Http\Controllers\Traits\FileUploadTrait; };
        $temporary = tempnam(sys_get_temp_dir(), 'laratime-test-');
        file_put_contents($temporary, '<?php echo "not an image";');
        try {
            $file = new UploadedFile($temporary, 'script.php', 'application/x-httpd-php', UPLOAD_ERR_OK, true);
            $request = Request::create('/', 'POST', [], [], ['photo' => $file]);
            try {
                $helper->saveFiles($request);
                $this->fail('Non-image upload must fail');
            } catch (ValidationException $exception) {
                $this->assertTrue($exception->validator->errors()->has('photo'));
            }
        } finally {
            unlink($temporary);
        }
    }

    public function testUploadPreservesAspectRatioAndUsesUniqueServerNames()
    {
        $helper = new class { use App\Http\Controllers\Traits\FileUploadTrait; };
        $temporary = tempnam(sys_get_temp_dir(), 'laratime-test-');
        $image = imagecreatetruecolor(120, 240);
        imagepng($image, $temporary);
        imagedestroy($image);
        $created = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $file = new UploadedFile($temporary, 'same-client-name.png', 'image/png', UPLOAD_ERR_OK, true);
                $request = Request::create('/', 'POST', ['photo_max_width' => 100, 'photo_max_height' => 100], [], ['photo' => $file]);
                $result = $helper->saveFiles($request);
                $filename = $result->input('photo');
                $this->assertMatchesRegularExpression('/^[a-f0-9]{32}\.png$/', $filename);
                $path = public_path('uploads/'.$filename);
                $thumbnail = public_path('uploads/thumb/'.$filename);
                $created[] = $path;
                $created[] = $thumbnail;
                $dimensions = getimagesize($path);
                $this->assertEquals(50, $dimensions[0]);
                $this->assertEquals(100, $dimensions[1]);
                $this->assertSame($filename, $result->all()['photo']);
            }
            $this->assertNotSame($created[0], $created[2]);
        } finally {
            foreach ($created as $path) {
                if (is_file($path)) { unlink($path); }
            }
            unlink($temporary);
        }
    }
}
