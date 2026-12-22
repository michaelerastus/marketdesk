<?php
use Illuminate\Support\Facades\Artisan;

Artisan::command('marketdesk:setup', function () {
    $database = config('database.connections.sqlite.database');
    if ($database !== ':memory:' && ! file_exists($database) && ! touch($database)) {
        $this->error('Unable to initialize SQLite ledger.');
        return 1;
    }
    if ($this->call('migrate', ['--force'=>true]) !== 0) {
        return 1;
    }
    $this->info('MarketDesk database ready.');
})->purpose('Create the local SQLite ledger and apply outstanding migrations');
