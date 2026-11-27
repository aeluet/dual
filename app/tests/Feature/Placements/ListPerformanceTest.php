<?php

use App\Livewire\Placements\Index;
use App\Models\User;
use Database\Seeders\PerformanceSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
| E5 acceptance (plan §7, §11): with 1 000 placements and 50 tutors the "Mis alumnos" list
| answers in P95 < 500 ms. Opt-in (slow): DUAL_PERF=1 composer test:mysql -- --filter=ListPerformance
*/

it('renders the list for 1 000 placements under 500 ms at P95', function () {
    $this->seed(PerformanceSeeder::class);
    $admin = User::factory()->admin()->create();
    $tutor = User::query()->role('tutor')->firstOrFail();

    $measure = function (User $user, array $set = []): array {
        $this->actingAs($user);
        $times = [];
        $queries = 0;
        for ($i = 0; $i < 25; $i++) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $start = hrtime(true);
            $test = Livewire::test(Index::class);
            foreach ($set as $prop => $value) {
                $test->set($prop, $value);
            }
            $test->call('sort', 'company');
            $times[] = (hrtime(true) - $start) / 1e6;
            $queries = count(DB::getQueryLog());
            DB::disableQueryLog();
        }
        sort($times);

        return ['p50' => $times[12], 'p95' => $times[(int) ceil(0.95 * count($times)) - 1], 'queries' => $queries];
    };

    $results = [
        'admin' => $measure($admin),
        'admin+filters' => $measure($admin, ['modality' => 'orokorra', 'company' => 's.l', 'search' => 'a']),
        'tutor' => $measure($tutor),
    ];

    fwrite(STDERR, PHP_EOL.'[perf] '.DB::connection()->getDriverName().' '.json_encode(array_map(
        fn (array $r): array => ['p50_ms' => round($r['p50'], 1), 'p95_ms' => round($r['p95'], 1), 'queries' => $r['queries']], $results
    )).PHP_EOL);

    foreach ($results as $r) {
        expect($r['p95'])->toBeLessThan(500.0);
    }
})->skip(fn () => getenv('DUAL_PERF') === false, 'Set DUAL_PERF=1 to run the performance seed.');
