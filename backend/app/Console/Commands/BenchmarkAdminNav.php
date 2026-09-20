<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class BenchmarkAdminNav extends Command
{
    protected $signature = 'app:benchmark-admin-nav';
    protected $description = 'Benchmark Filament admin navigation for superadmin';

    public function handle(): int
    {
        $user = User::where('email', 'superadmin@gmail.com')->first();
        if (!$user) {
            $this->error('Superadmin user not found!');
            return 1;
        }

        auth()->login($user);

        $urls = [
            '/admin',
            '/admin/complaints',
            '/admin/tips',
            '/admin/users',
            '/admin/roles',
            '/admin/shift-assignments',
            '/admin/violation-records',
            '/admin/site-settings',
            '/admin/officers',
            '/admin/incident-reports',
            '/admin/penalty-types',
        ];

        $kernel = app()->make(\Illuminate\Contracts\Http\Kernel::class);

        $this->info("=== BENCHMARKING FILAMENT ADMIN PAGES FOR SUPERADMIN ===");

        foreach ($urls as $url) {
            DB::flushQueryLog();
            DB::enableQueryLog();

            $start = microtime(true);
            $request = Request::create($url, 'GET');
            $request->setUserResolver(fn() => $user);

            // Execute request through kernel
            $response = $kernel->handle($request);
            $duration = (microtime(true) - $start) * 1000;

            $queries = DB::getQueryLog();
            $queryCount = count($queries);
            $queryTime = array_sum(array_column($queries, 'time'));

            $this->line(sprintf(
                "%-30s | Status: %d | Time: %6.1fms | Queries: %3d (%6.1fms DB)",
                $url,
                $response->getStatusCode(),
                $duration,
                $queryCount,
                $queryTime
            ));

            $kernel->terminate($request, $response);
        }

        return 0;
    }
}
