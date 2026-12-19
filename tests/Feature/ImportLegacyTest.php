<?php

use App\Enums\Delivered;
use App\Enums\Pronoun;
use App\Models\Campaign;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use function Pest\Laravel\artisan;
use function Pest\Laravel\seed;

test('it imports users with roles and legacy hashes', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    artisan('materialistic:import-legacy')->assertSuccessful();

    $ada = User::find(1);
    expect($ada->email)->toBe('ada@example.test')
        ->and($ada->pronoun)->toBe(Pronoun::Female)
        ->and($ada->home_currency)->toBe('GBP')
        ->and($ada->legacy_password)->toBe('hash:sha1:abc')
        ->and($ada->email_verified_at)->not->toBeNull()
        ->and($ada->hasRole('admin'))->toBeTrue()
        ->and(User::find(2)->hasRole('user'))->toBeTrue()
        ->and(User::find(2)->email_verified_at)->toBeNull();
});

test('it imports campaigns, pledges, logs and rates', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    $l->table('pledge')->where('id', 20)->update(['date_promised' => '0000-00-00', 'date_delivered' => '0000-00-00']);

    artisan('materialistic:import-legacy')->assertSuccessful();

    expect(Campaign::find(10)->url)->toBe('https://example.test/c')
        ->and(Campaign::find(10)->logs)->toHaveCount(1)
        ->and(Pledge::find(20)->date_promised)->toBeNull()
        ->and(Pledge::find(20)->date_delivered)->toBeNull()
        ->and(Pledge::find(20)->delivered)->toBe(Delivered::Failed)
        ->and(Pledge::find(20)->logs)->toHaveCount(1)
        ->and(ExchangeRate::count())->toBe(1)
        ->and(ExchangeRate::first()->rates)->toBe(['GBP' => 0.6]);
});

test('it preserves legacy timestamps', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    artisan('materialistic:import-legacy')->assertSuccessful();

    expect(Campaign::find(10)->created_at->toDateTimeString())->toBe('2014-01-01 00:00:00')
        ->and(Campaign::find(10)->updated_at->toDateTimeString())->toBe('2014-01-05 00:00:00')
        ->and(Pledge::find(20)->updated_at->toDateTimeString())->toBe('2014-01-04 00:00:00')
        ->and(User::find(1)->updated_at->toDateTimeString())->toBe('2014-01-03 00:00:00');
});

test('it refuses to run when a different account already holds a legacy user id', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    User::factory()->create(['id' => 1, 'email' => 'someone-else@example.test']);

    artisan('materialistic:import-legacy')->assertFailed();

    expect(User::count())->toBe(1)
        ->and(User::find(1)->email)->toBe('someone-else@example.test')
        ->and(Campaign::count())->toBe(0);
});

test('it refuses when someone self-registered with a legacy email before the import', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    User::factory()->create(['id' => 1, 'email' => 'ada@example.test', 'email_verified_at' => null]);

    artisan('materialistic:import-legacy')->assertFailed();

    expect(Pledge::count())->toBe(0)->and(User::count())->toBe(1);
});

test('it leaves already imported users untouched on a re-run', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    artisan('materialistic:import-legacy')->assertSuccessful();
    User::find(2)->forceFill(['name' => 'Renamed by user'])->save();

    artisan('materialistic:import-legacy')->assertSuccessful();

    expect(User::find(2)->name)->toBe('Renamed by user');
});

test('it is idempotent', function () {
    seed(RoleSeeder::class);
    config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']]);
    DB::purge('legacy');
    $s = Schema::connection('legacy');

    $s->create('user', function ($t) {
        $t->integer('id')->primary();
        $t->string('name')->nullable();
        $t->string('email')->nullable();
        $t->string('password')->nullable();
        $t->string('pronoun')->nullable();
        $t->dateTime('validated_stamp')->nullable();
        $t->dateTime('created_stamp')->nullable();
        $t->dateTime('updated_stamp')->nullable();
        $t->integer('is_admin')->default(0);
        $t->string('home_currency')->nullable();
    });
    $s->create('campaign', function ($t) {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('URL');
        $t->double('target')->nullable();
        $t->double('pledged')->nullable();
        $t->dateTime('date_start')->nullable();
        $t->dateTime('date_end')->nullable();
        $t->integer('backer_count')->nullable();
        $t->string('site')->nullable();
        $t->dateTime('date_checked')->nullable();
        $t->string('status')->nullable();
        $t->string('creator')->nullable();
        $t->string('currency')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->string('category')->nullable();
        $t->string('photo')->nullable();
        $t->string('country')->nullable();
    });
    $s->create('campaign_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('crowdfund_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('pledge', function ($t) {
        $t->integer('id')->primary();
        $t->integer('campaign_id')->nullable();
        $t->integer('user_id')->nullable();
        $t->string('backing_tier')->nullable();
        $t->string('description')->nullable();
        $t->float('value')->nullable();
        $t->string('is_delivered')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->dateTime('date_modified')->nullable();
        $t->date('date_promised')->nullable();
        $t->date('date_reasonable')->nullable();
        $t->date('date_delivered')->nullable();
    });
    $s->create('pledge_log', function ($t) {
        $t->integer('id')->primary();
        $t->integer('pledge_id')->nullable();
        $t->dateTime('date_created')->nullable();
        $t->string('entry')->nullable();
    });
    $s->create('currency_conversion', function ($t) {
        $t->integer('id')->primary();
        $t->date('date')->nullable();
        $t->text('conversions')->nullable();
    });

    $l = DB::connection('legacy');
    $l->table('user')->insert([
        ['id' => 1, 'name' => 'Ada', 'email' => 'ada@example.test', 'password' => 'hash:sha1:abc', 'pronoun' => 'FEMALE',
            'validated_stamp' => '2014-01-02 03:04:05', 'created_stamp' => '2014-01-01 00:00:00',
            'updated_stamp' => '2014-01-03 00:00:00', 'is_admin' => 1, 'home_currency' => 'GBP'],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.test', 'password' => 'hash:sha1:def', 'pronoun' => 'NONE',
            'validated_stamp' => null, 'created_stamp' => '2014-02-01 00:00:00',
            'updated_stamp' => '2014-02-01 00:00:00', 'is_admin' => 0, 'home_currency' => null],
    ]);
    $l->table('campaign')->insert([
        'id' => 10, 'name' => 'Cool Game', 'URL' => 'https://example.test/c', 'target' => 1000, 'pledged' => 1500,
        'status' => 'successful', 'currency' => 'USD', 'date_created' => '2014-01-01 00:00:00',
        'date_modified' => '2014-01-05 00:00:00', 'date_start' => null,
    ]);
    $l->table('campaign_log')->insert(['id' => 1, 'crowdfund_id' => 10, 'date_created' => '2014-01-02 00:00:00', 'entry' => 'Funded']);
    $l->table('pledge')->insert([
        'id' => 20, 'campaign_id' => 10, 'user_id' => 1, 'backing_tier' => 'Gold', 'value' => 50,
        'is_delivered' => 'Failed', 'date_created' => '2014-01-03 00:00:00', 'date_modified' => '2014-01-04 00:00:00',
    ]);
    $l->table('pledge_log')->insert(['id' => 1, 'pledge_id' => 20, 'date_created' => '2014-01-04 00:00:00', 'entry' => 'Late']);
    $l->table('currency_conversion')->insert([
        ['id' => 1, 'date' => '2013-11-17', 'conversions' => json_encode(['base' => 'USD', 'rates' => ['GBP' => 0.6]])],
        ['id' => 2, 'date' => '2013-11-18', 'conversions' => 'not json'],
    ]);

    artisan('materialistic:import-legacy')->assertSuccessful();
    artisan('materialistic:import-legacy')->assertSuccessful();

    expect(User::count())->toBe(2)->and(Pledge::count())->toBe(1)->and(Campaign::count())->toBe(1);
});
