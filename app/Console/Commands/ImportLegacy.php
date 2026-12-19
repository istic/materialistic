<?php

namespace App\Console\Commands;

use App\Actions\Legacy\NormaliseLegacyDateAction;
use App\Enums\Role;
use App\Models\Campaign;
use App\Models\CampaignLog;
use App\Models\ExchangeRate;
use App\Models\Pledge;
use App\Models\PledgeLog;
use App\Models\User;
use App\Services\LegacyPassword;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportLegacy extends Command
{
    protected $signature = 'materialistic:import-legacy {connection=legacy : Database connection holding the old tables}';

    protected $description = 'Import users, campaigns, pledges, logs and exchange rates from the CodeIgniter database';

    private NormaliseLegacyDateAction $dates;

    public function __construct()
    {
        parent::__construct();
        $this->dates = new NormaliseLegacyDateAction;
    }

    public function handle(): int
    {
        $old = DB::connection((string) $this->argument('connection'));

        // Never overwrite a different account that already holds a legacy user's ID: pledges would
        // attach to the wrong person and their email/roles would be replaced.
        // An existing row only counts as "already imported" if its email, created_at and
        // email_verified_at all equal the legacy row's: someone who self-registered with a legacy
        // user's email beforehand cannot fake the creation time.
        $legacyUsers = $old->table('user')->get()->keyBy('id');
        $collisions = User::whereIn('id', $legacyUsers->keys()->all())->get()
            ->reject(fn (User $u) => $this->isSameAccount($u, $legacyUsers[$u->id]));

        if ($collisions->isNotEmpty()) {
            $this->error('Refusing to import: these user IDs already belong to different accounts: '.$collisions->keys()->implode(', ').'.');

            return self::FAILURE;
        }

        // Trusted one-off import: legacy IDs and timestamps are written directly, bypassing $fillable.
        Model::unguarded(fn () => DB::transaction(function () use ($old) {
            $this->users($old);
            $this->campaigns($old);
            $this->pledges($old);
            $this->logs($old);
            $this->rates($old);
        }));

        $this->info(sprintf(
            'Imported %d users, %d campaigns, %d pledges, %d rates.',
            User::count(), Campaign::count(), Pledge::count(), ExchangeRate::count(),
        ));

        return self::SUCCESS;
    }

    private function isSameAccount(User $user, object $legacy): bool
    {
        $same = fn ($a, $b) => ($a === null && $b === null)
            || ($a !== null && $b !== null && Carbon::parse($a)->equalTo(Carbon::parse($b)));

        return $user->email === $legacy->email
            && $same($user->created_at, $this->dates->execute($legacy->created_stamp))
            && $same($user->email_verified_at, $this->dates->execute($legacy->validated_stamp));
    }

    private function users(ConnectionInterface $old): void
    {
        foreach ($old->table('user')->orderBy('id')->get() as $r) {
            // Already imported (the collision check above guarantees it is the same person): leave
            // the account, its roles and any password they have since chosen untouched.
            if (User::whereKey($r->id)->exists()) {
                continue;
            }

            $user = new User;
            $user->forceFill([
                'id' => $r->id,
                'name' => $r->name ?? '',
                'email' => $r->email,
                'pronoun' => $r->pronoun ?: null,
                'home_currency' => $r->home_currency,
                'email_verified_at' => $this->dates->execute($r->validated_stamp),
                'created_at' => $this->dates->execute($r->created_stamp),
                'updated_at' => $this->dates->execute($r->updated_stamp),
            ]);
            // A random modern password: the user signs in via legacy_password or resets.
            $user->password = Hash::make(Str::random(40));
            $user->legacy_password = str_starts_with((string) $r->password, LegacyPassword::PREFIX) ? $r->password : null;
            $user->save();
            $user->syncRoles($r->is_admin ? Role::Admin->value : Role::User->value);
        }
    }

    private function campaigns(ConnectionInterface $old): void
    {
        foreach ($old->table('campaign')->orderBy('id')->get() as $r) {
            Campaign::updateOrCreate(['id' => $r->id], [
                'name' => $r->name,
                'url' => $r->URL,
                'site' => $r->site,
                'target' => $r->target,
                'pledged' => $r->pledged,
                'currency' => $r->currency,
                'status' => $r->status ?: null,
                'creator' => $r->creator,
                'category' => $r->category,
                'photo' => $r->photo,
                'country' => $r->country,
                'backer_count' => $r->backer_count,
                'date_start' => $this->dates->execute($r->date_start),
                'date_end' => $this->dates->execute($r->date_end),
                'date_checked' => $this->dates->execute($r->date_checked),
                'created_at' => $this->dates->execute($r->date_created),
                'updated_at' => $this->dates->execute($r->date_modified),
            ]);
        }
    }

    private function pledges(ConnectionInterface $old): void
    {
        $userIds = User::pluck('id')->flip();
        $campaignIds = Campaign::pluck('id')->flip();

        foreach ($old->table('pledge')->orderBy('id')->get() as $r) {
            if (! $userIds->has($r->user_id) || ! $campaignIds->has($r->campaign_id)) {
                $this->warn("Skipping pledge {$r->id}: missing user or campaign.");

                continue;
            }
            Pledge::updateOrCreate(['id' => $r->id], [
                'user_id' => $r->user_id,
                'campaign_id' => $r->campaign_id,
                'backing_tier' => $r->backing_tier,
                'description' => $r->description,
                'value' => $r->value,
                'delivered' => $r->is_delivered ?: 'No',
                'date_promised' => $this->dates->execute($r->date_promised),
                'date_reasonable' => $this->dates->execute($r->date_reasonable),
                'date_delivered' => $this->dates->execute($r->date_delivered),
                'created_at' => $this->dates->execute($r->date_created),
                'updated_at' => $this->dates->execute($r->date_modified),
            ]);
        }
    }

    private function logs(ConnectionInterface $old): void
    {
        $campaignIds = Campaign::pluck('id')->flip();
        $pledgeIds = Pledge::pluck('id')->flip();

        foreach ($old->table('campaign_log')->orderBy('id')->get() as $r) {
            if (! $campaignIds->has($r->crowdfund_id)) {
                continue;
            }
            CampaignLog::updateOrCreate(['id' => $r->id], [
                'campaign_id' => $r->crowdfund_id,
                'entry' => $r->entry ?? '',
                'created_at' => $this->dates->execute($r->date_created),
                'updated_at' => $this->dates->execute($r->date_created),
            ]);
        }
        foreach ($old->table('pledge_log')->orderBy('id')->get() as $r) {
            if (! $pledgeIds->has($r->pledge_id)) {
                continue;
            }
            PledgeLog::updateOrCreate(['id' => $r->id], [
                'pledge_id' => $r->pledge_id,
                'entry' => $r->entry ?? '',
                'created_at' => $this->dates->execute($r->date_created),
                'updated_at' => $this->dates->execute($r->date_created),
            ]);
        }
    }

    private function rates(ConnectionInterface $old): void
    {
        foreach ($old->table('currency_conversion')->orderBy('id')->get() as $r) {
            $data = json_decode((string) $r->conversions, true);
            $date = $this->dates->execute($r->date);
            if (! is_array($data) || ! isset($data['rates']) || ! $date) {
                $this->warn("Skipping exchange rate row {$r->id}: unreadable.");

                continue;
            }
            ExchangeRate::updateOrCreate(['date' => $date], [
                'base' => $data['base'] ?? 'USD',
                'rates' => $data['rates'],
            ]);
        }
    }
}
