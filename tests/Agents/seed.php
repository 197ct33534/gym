<?php

use App\Actions\WorkoutSchedule;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! $app->environment('agentqa') || config('database.default') !== 'sqlite'
    || config('database.connections.sqlite.url') || realpath(config('database.connections.sqlite.database')) !== realpath(getenv('FIT_DB'))
    || realpath(storage_path()) !== realpath(getenv('LARAVEL_STORAGE_PATH'))) {
    throw new RuntimeException('Expected isolated agent database and storage.');
}

if ($app->make(Kernel::class)->call('migrate', ['--seed' => true, '--force' => true]) !== 0) {
    throw new RuntimeException('Could not prepare the QA database.');
}

foreach (['desktop', 'android', 'iphone'] as $name) {
    $user = User::factory()->create(['name' => 'QA '.$name, 'email' => $name.'@example.test', 'password' => bcrypt(getenv('FIT_PASS'))]);
    $user->profile()->create(config('onboarding.profile') + ['age' => 27, 'age_as_of' => today(), 'activity_level' => 'light']);
    $user->goals()->create(config('onboarding.goals') + ['effective_on' => today()->subMonth()->toDateString(), 'revision' => 1, 'timezone' => $user->profile->timezone]);
    app(WorkoutSchedule::class)->template($user);
}
