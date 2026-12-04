<?php

require dirname(__DIR__) . '/vendor/autoload.php';

class CapturingNotifier extends \Airbrake\Notifier
{
    public $notices = [];

    protected function sendRequest($request)
    {
        $this->notices[] = json_decode($request->getBody()->getContents(), true);
        return new \GuzzleHttp\Psr7\Response(201, [], '{"id":"test"}');
    }
}

$notifier = new CapturingNotifier([
    'projectId' => 123,
    'projectKey' => 'test-key',
    'remoteConfig' => false,
]);
$handler = new \Airbrake\ErrorHandler($notifier);
$handler->register();

ob_start();
$items = [];
$suppressed = @$items['suppressed'];
$reported = $items['reported'];

register_shutdown_function(function () use ($notifier) {
    ob_end_clean();

    if (count($notifier->notices) !== 1) {
        fwrite(STDERR, 'FAIL: expected exactly one Airbrake notice; got ' .
            count($notifier->notices) . PHP_EOL);
        exit(1);
    }

    $notice = $notifier->notices[0];
    $message = $notice['errors'][0]['message'] ?? '';
    if ($message !== 'Undefined array key "reported"') {
        fwrite(STDERR, 'FAIL: unexpected notice message: ' . $message . PHP_EOL);
        exit(1);
    }

    echo "PASS: the @-suppressed error was ignored and the unsuppressed error was reported once.\n";
});
