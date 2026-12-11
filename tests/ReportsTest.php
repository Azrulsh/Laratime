<?php

namespace Tests;

use App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Route;
use RuntimeException;

use Carbon\Carbon;

class ReportsTest extends TestCase
{
    public function testDurationDoesNotWrapAfterTwentyFourHours()
    {
        $this->assertSame('25:00:00', App\Support\Duration::format(90000));
        $this->assertSame('100:01:01', App\Support\Duration::format(360061));
        $this->assertSame('00:00:00', App\Support\Duration::format(-1));
    }

    public function testDefaultReportIncludesTheBeginningOfToday()
    {
        $user = $this->user();
        $today = date('Y-m-d');
        $this->entry($user, $this->project($user), $today.' 00:00:00', $today.' 01:00:00');
        $this->actingAs($user)->get('/reports')->assertStatus(200);
        $this->assertStringContainsString('01:00:00', $this->response->getContent());
    }

    public function testReportRejectsInvalidDatesAndReversedRanges()
    {
        $this->actingAs($this->user());
        foreach ([['from' => 'broken', 'to' => '2026-01-02'], ['from' => '2026-02-30', 'to' => '2026-03-01'], ['from' => '2026-01-03', 'to' => '2026-01-02']] as $range) {
            $this->json('GET', '/reports', $range)->assertStatus(422);
        }
        $this->get('/reports?from=2026-01-01&to=2026-01-01')->assertStatus(200);
    }

    public function testReportsShowLongDurationsAndRespectOwnership()
    {
        $owner = $this->user();
        $other = $this->user();
        $this->entry($owner, $this->project($owner, 'My work'), '2026-01-01 00:00:00', '2026-01-02 01:00:00');
        $this->entry($other, $this->project($other, 'Private work'));
        $this->actingAs($owner)->get('/reports?from=2026-01-01&to=2026-01-02')->assertStatus(200);
        $this->assertStringContainsString('25:00:00', $this->response->getContent());
        $this->assertStringNotContainsString('Private work', $this->response->getContent());
    }

    public function testOverlappingEntriesAreClippedAtMidnight()
    {
        $owner = $this->user();
        $this->entry($owner, $this->project($owner), '2025-12-31 23:00:00', '2026-01-01 01:00:00');
        $this->actingAs($owner)->get('/reports?from=2026-01-01&to=2026-01-01')->assertStatus(200);
        $this->assertStringContainsString('01:00:00', $this->response->getContent());
        $this->assertStringNotContainsString('02:00:00', $this->response->getContent());
    }

    public function testMissingRelationsAndIncompleteLegacyEntriesDoNotCrashReports()
    {
        $owner = $this->user();
        $this->entry($owner, null);
        DB::table('time_entries')->insert(['user_id' => $owner->id, 'start_time' => '2026-01-01 08:00:00', 'end_time' => null]);
        $this->actingAs($owner)->get('/reports?from=2026-01-01&to=2026-01-01')->assertStatus(200);
        $this->assertStringContainsString('Unassigned project', $this->response->getContent());
    }

    public function testIntervalUsesActualTimezoneOffsetsWithoutDoubleCountingBoundaries()
    {
        $timezone = 'Europe/Vilnius';
        $from = Carbon::parse('2026-03-29 00:00:00', $timezone);
        $until = Carbon::parse('2026-03-30 00:00:00', $timezone);
        $this->assertSame(23 * 3600, App\Support\ReportInterval::seconds($from, $until, $from, $until));
        $this->assertSame(0, App\Support\ReportInterval::seconds($until, $until->copy()->addHour(), $from, $until));
    }
}
