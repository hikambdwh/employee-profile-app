<?php

// Render real Blade components using a disconnected fixture environment.
// This script does not serve requests or query, migrate, seed, or copy a database.
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ViewErrorBag;

require __DIR__.'/../../vendor/autoload.php';

$root = dirname(__DIR__, 2);
putenv('APP_CONFIG_CACHE='.$root.'/storage/framework/admin-foundation-no-config.php');
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath(__DIR__.'/fixtures');
$app->loadEnvironmentFrom('foundation.env');
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): void {
    fwrite(STDERR, $error->getMessage()."\n");
    exit(1);
});
$app['config']->set('database.default', 'disabled');
$app['config']->set('database.connections', []);
$app['config']->set('session.driver', 'array');
$app['config']->set('cache.default', 'array');
$request = Request::create('http://127.0.0.1:8766/dashboard');
$request->setRouteResolver(fn () => $app['router']->getRoutes()->getByName('dashboard'));
$session = $app['session']->driver('array');
$session->start();
$request->setLaravelSession($session);
$app->instance('request', $request);
$app->make(Vite::class)->useHotFile(__DIR__.'/fixtures/disabled.hot');
$app['view']->share('errors', new ViewErrorBag());

$output = $root.'/storage/app/admin-redesign';
if (!is_dir($output)) {
    mkdir($output, 0777, true);
}

$html = Blade::render(file_get_contents(__DIR__.'/fixtures/foundation.blade.php'));
file_put_contents($output.'/foundation.html', $html);

// Protected routes must not load the new assets, even if the stack is pushed.
foreach (['/form', '/login', '/attendance-preview', '/all-attendance-preview'] as $uri) {
    $route = $app['router']->getRoutes()->match(Request::create('http://127.0.0.1:8766'.$uri));
    $request->setRouteResolver(fn () => $route);
    $protected = Blade::render(<<<'BLADE'
<x-layout title="Protected layout fixture">
    @push('admin-styles')
        ADMIN_ASSET_SENTINEL
    @endpush
    <span>Protected content</span>
</x-layout>
BLADE);
    if (str_contains($protected, 'ADMIN_ASSET_SENTINEL')) {
        throw new RuntimeException('Admin asset stack leaked onto '.$uri);
    }
}
$request->setRouteResolver(fn () => $app['router']->getRoutes()->getByName('dashboard'));
$legacy = Blade::render('<x-layout title="Legacy layout fixture"><span>Legacy content</span></x-layout>');
$manifest = json_decode(file_get_contents($root.'/public/build/manifest.json'), true, flags: JSON_THROW_ON_ERROR);
foreach (['resources/css/admin.css', 'resources/js/admin.js'] as $entry) {
    if (str_contains($legacy, $manifest[$entry]['file'])) {
        throw new RuntimeException('Admin assets loaded without opt-in');
    }
}
$request->setRouteResolver(fn () => $app['router']->getRoutes()->getByName('employee.form'));
$employee = new Illuminate\Support\Fluent([
    'employee_id' => 'DEMO-001',
    'display_name' => 'Demo Employee',
]);
file_put_contents($output.'/employee-form.html', view('pages.form', [
    'title' => 'Employee form fixture',
    'user' => $employee,
    'existingDocuments' => [],
])->render());
echo "Rendered disconnected Blade fixture; 4 protected route asset guards and legacy admin opt-in guard passed.\n";
