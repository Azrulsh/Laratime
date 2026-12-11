<?php

namespace App\Support;

use Carbon\Carbon;

class ReportInterval
{
    // The end boundary is exclusive so consecutive daily reports never double count.
    public static function seconds(Carbon $start, Carbon $end, Carbon $from, Carbon $until)
    {
        $begin = max($start->getTimestamp(), $from->getTimestamp());
        $finish = min($end->getTimestamp(), $until->getTimestamp());

        return max(0, $finish - $begin);
    }
}
