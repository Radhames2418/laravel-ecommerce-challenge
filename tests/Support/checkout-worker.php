<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (config('app.env') !== 'testing' || config('database.connections.mysql.database') !== 'testing') {
    exit(2);
}
echo "READY\n";
fflush(STDOUT);
fgets(STDIN);
echo "START\n";
fflush(STDOUT);
try {
    $app->make(App\Actions\Checkout::class)->execute((int) $argv[1]);
    echo "SUCCESS\n";
} catch (App\Checkout\CheckoutException $exception) {
    echo 'REJECTED:'.$exception->field."\n";
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage());
    exit(1);
}
