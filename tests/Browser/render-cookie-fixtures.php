<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

// Read-only view rendering for authenticated UI checks; never signs in a real account.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$request = Request::create('https://webarchitect/dashboard');
$app->instance('request', $request);
$request->setLaravelSession($app['session']->driver());
$app['url']->forceRootUrl('https://webarchitect');
$app['url']->forceScheme('https');
view()->share('errors', new ViewErrorBag);
$user = new User;
$user->forceFill([
    'id' => -1,
    'name' => 'Cookie UI test',
    'email' => 'cookie-test@example.invalid',
    'email_verified_at' => now(),
]);
Auth::setUser($user);
$directory = getenv('COOKIE_ARTIFACT_DIR') ?: sys_get_temp_dir().'/webarchitect-cookie-checks';
if (! is_dir($directory)) {
    mkdir($directory, 0700, true);
}
if (! is_dir($directory.'/compiled-views')) {
    mkdir($directory.'/compiled-views', 0700, true);
}
config(['view.compiled' => $directory.'/compiled-views']);
file_put_contents($directory.'/workspace.html', view('dashboard')->render());
file_put_contents($directory.'/profile.html', view('profile.edit')->render());
echo "Rendered workspace and profile with an in-memory user; no database or form changes.\n";
