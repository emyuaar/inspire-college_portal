<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Demo partner portal switch (17 Dec 2026). See config/demo.php. */
class DemoMode
{
    public const CONNECTIONS = ['mysql_crm', 'mysql_portal', 'mysql_website'];

    public static function on(): bool
    {
        return (bool) config('demo.enabled');
    }

    /**
     * Stops a demo command unless demo mode is on and every database it would write to is a demo database
     * (name contains "demo") that is not one of the live source databases.
     */
    public static function assertSafe(): void
    {
        if (! self::on()) {
            throw new RuntimeException('Demo mode is off (DEMO_MODE is not true in this .env). Nothing was changed.');
        }
        $names = [];
        foreach (array_unique(array_merge(self::CONNECTIONS, [config('database.default')])) as $connection) {
            $name = (string) DB::connection($connection)->getDatabaseName();
            if (! str_contains(strtolower($name), 'demo')) {
                throw new RuntimeException("The {$connection} database \"{$name}\" is not a demo database (its name must contain \"demo\"). Nothing was changed.");
            }
            if (in_array($name, array_filter(config('demo.source', [])), true)) {
                throw new RuntimeException("The {$connection} database \"{$name}\" is also a source database. Nothing was changed.");
            }
            $names[$connection] = $name;
        }
    }
}
