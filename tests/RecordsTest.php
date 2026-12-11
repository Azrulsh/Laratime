<?php

namespace Tests;

use App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use RuntimeException;

class RecordsTest extends TestCase
{
    public function testProjectOwnershipIsServerAssignedAndCannotBeSpoofed()
    {
        $user = $this->user();
        $other = $this->user();
        $this->actingAs($user)->json('POST', '/projects', ['name' => 'Owned', 'user_id' => $other->id])->assertStatus(302);
        $project = App\Project::where('name', 'Owned')->firstOrFail();
        $this->assertEquals($user->id, $project->user_id);
        $this->json('PUT', '/projects/'.$project->id, ['name' => 'Renamed', 'user_id' => $other->id])->assertStatus(302);
        $this->assertEquals($user->id, App\Project::find($project->id)->user_id);
    }

    public function testOtherUsersCannotReadUpdateOrDeleteProjects()
    {
        $user = $this->user();
        $project = $this->project($this->user(), 'Private project');
        $this->actingAs($user)->get('/projects')->assertStatus(200);
        $this->assertStringNotContainsString('Private project', $this->response->getContent());
        $this->json('GET', '/projects/'.$project->id)->assertStatus(404);
        $this->json('PUT', '/projects/'.$project->id, ['name' => 'Attack'])->assertStatus(404);
        $this->json('DELETE', '/projects/'.$project->id)->assertStatus(404);
        $this->assertNotNull(App\Project::find($project->id));
    }

    public function testLegacyUnassignedProjectsAreVisibleOnlyToAdministrators()
    {
        $regular = $this->user();
        $legacy = $this->project(null, 'Legacy');
        $this->actingAs($regular)->json('GET', '/projects/'.$legacy->id)->assertStatus(404);
        $this->actingAs($this->user(true))->get('/projects/'.$legacy->id)->assertStatus(200);
    }

    public function testTimeEntriesCanOnlyUseAnOwnedProjectAndAreServerAssigned()
    {
        $user = $this->user();
        $other = $this->user();
        $data = $this->entryPayload($other);
        $this->actingAs($user)->json('POST', '/time_entries', $data)->assertStatus(422);
        $data = $this->entryPayload($user);
        $data['user_id'] = $other->id;
        $this->json('POST', '/time_entries', $data)->assertStatus(302);
        $this->assertEquals($user->id, App\TimeEntry::firstOrFail()->user_id);
    }

    public function testOtherUsersCannotAccessTimeEntries()
    {
        $owner = $this->user();
        $entry = $this->entry($owner, $this->project($owner));
        $this->actingAs($this->user())->json('GET', '/time_entries/'.$entry->id)->assertStatus(404);
        $this->json('DELETE', '/time_entries/'.$entry->id)->assertStatus(404);
    }

    public function testInvalidReversedEqualAndImpossibleTimestampsAreRejected()
    {
        $user = $this->user();
        $data = $this->entryPayload($user);
        $this->actingAs($user);
        foreach ([['broken', '2026-01-01 09:00:00'], ['2026-02-30 08:00:00', '2026-03-01 09:00:00'], ['2026-01-01 10:00:00', '2026-01-01 09:00:00'], ['2026-01-01 08:00:00', '2026-01-01 08:00:00']] as $times) {
            $data['start_time'] = $times[0];
            $data['end_time'] = $times[1];
            $this->json('POST', '/time_entries', $data)->assertStatus(422);
        }
        $this->assertEquals(0, App\TimeEntry::count());
    }

    public function testDeletedAndMissingRelationsAreRejectedByValidation()
    {
        $user = $this->user();
        $data = $this->entryPayload($user);
        $this->actingAs($user);
        $type = App\WorkType::find($data['work_type_id']);
        $type->delete();
        $this->json('POST', '/time_entries', $data)->assertStatus(422);
        $type->restore();
        App\Project::find($data['project_id'])->delete();
        $this->json('POST', '/time_entries', $data)->assertStatus(422);
        $data['project_id'] = 99999;
        $this->json('POST', '/time_entries', $data)->assertStatus(422);
    }

    public function testScalarTypesAndLengthsAreValidated()
    {
        $this->actingAs($this->user());
        foreach ([['name' => str_repeat('a', 256)], ['name' => ['array']]] as $data) {
            $this->json('POST', '/projects', $data)->assertStatus(422);
            $this->json('POST', '/work_types', $data)->assertStatus(422);
        }
    }

    public function testBulkDeleteValidatesIdsAndRejectsMixedOwnershipAtomically()
    {
        $user = $this->user();
        $mine = $this->project($user);
        $other = $this->project($this->user());
        $this->actingAs($user);
        foreach (['not-an-array', [], [$mine->id, $mine->id], ['bad-id']] as $ids) {
            $this->json('POST', '/projects_mass_destroy', ['ids' => $ids])->assertStatus(422);
        }
        $this->json('POST', '/projects_mass_destroy', ['ids' => [$mine->id, $other->id]])->assertStatus(404);
        $this->assertNotNull(App\Project::find($mine->id));
        $this->json('POST', '/projects_mass_destroy', ['ids' => [$mine->id, 99999]])->assertStatus(404);
        $this->assertNotNull(App\Project::find($mine->id));
        $this->json('POST', '/projects_mass_destroy', ['ids' => [$mine->id]])->assertStatus(204);
        $this->assertNull(App\Project::find($mine->id));
    }

    public function testBulkDeleteRollsBackIfADeletionFails()
    {
        $user = $this->user();
        $first = $this->project($user);
        $second = $this->project($user);
        App\Project::deleting(function ($project) use ($second) {
            if ($project->id === $second->id) {
                throw new RuntimeException('Simulated failure');
            }
        });
        try {
            app(App\Services\BulkDelete::class)->delete(App\Project::class, [$first->id, $second->id], $user);
            $this->fail('Deletion must fail');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated failure', $exception->getMessage());
        }
        $this->assertNotNull(App\Project::find($first->id));
        $this->assertNotNull(App\Project::find($second->id));
    }

    public function testPaginationLimitsLoadedRecordsAndEagerLoadsRelations()
    {
        $user = $this->user();
        for ($i = 0; $i < 51; $i++) {
            $this->project($user, 'Project '.$i);
        }
        $this->actingAs($user)->get('/projects')->assertStatus(200);
        $projects = $this->response->getOriginalContent()->getData()['projects'];
        $this->assertCount(50, $projects);
        $this->assertEquals(51, $projects->total());
        $this->get('/projects?page=2')->assertStatus(200);
        $this->assertCount(1, $this->response->getOriginalContent()->getData()['projects']);
        $this->entry($user, $projects->first());
        $this->get('/time_entries')->assertStatus(200);
        $entry = $this->response->getOriginalContent()->getData()['time_entries']->first();
        $this->assertTrue($entry->relationLoaded('project'));
        $this->assertTrue($entry->relationLoaded('work_type'));
    }
}
