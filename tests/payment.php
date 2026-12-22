<?php

// No network traffic, local configuration or persistent database is used.
use App\Models\Order;
use App\Services\Checkout;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

require dirname(__DIR__).'/vendor/autoload.php';

$fakeKey = 'fake_test_key_'.str_repeat('X', 32);
foreach ([
    'APP_ENV'=>'testing','APP_DEBUG'=>'false',
    'APP_KEY'=>'base64:'.base64_encode(random_bytes(32)),
    'APP_URL'=>'http://127.0.0.1:8082','DB_DATABASE'=>':memory:',
    'ATLAS_ORIGIN'=>'https://atlas.truapi.dev','ATLAS_API_KEY'=>$fakeKey,
] as $key=>$value) {
    putenv("$key=$value");
    $_ENV[$key] = $_SERVER[$key] = $value;
}
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (config('database.connections.sqlite.database') !== ':memory:') {
    throw new RuntimeException('Tests require an in-memory database.');
}
if (Artisan::call('migrate', ['--force'=>true]) !== 0) {
    throw new RuntimeException('Test migration failed.');
}
function check(bool $condition, string $message): void {
    if (! $condition) throw new RuntimeException($message);
}
function order(): Order {
    return Order::create([
        'id'=>'MD-'.Str::ulid(),'shopper'=>Str::random(50),'checkout_token'=>Str::random(40),
        'items'=>[['name'=>'Form desk lamp','price'=>8900,'quantity'=>1]],
        'amount'=>8900,'currency'=>'USD','status'=>'pending',
        'attempt_key'=>'md-charge-'.Str::uuid(),'refund_key'=>'md-refund-'.Str::uuid(),
    ]);
}
$mode = 'approve';
$charges = [];
$seen = [];
Http::preventStrayRequests();
Http::fake(function (Request $request) use (&$mode, &$charges, &$seen, $fakeKey) {
    check(str_starts_with($request->url(), 'https://atlas.truapi.dev/v1/'), 'Unexpected outbound destination');
    check($request->hasHeader('Authorization', 'Bearer '.$fakeKey), 'Missing merchant authorization');
    $method = $request->method();
    $path = parse_url($request->url(), PHP_URL_PATH);
    $body = $request->data();
    $key = $request->header('Idempotency-Key')[0] ?? null;
    $seen[] = ['method'=>$method,'path'=>$path,'key'=>$key];
    if ($method === 'POST' && $path === '/v1/charges') {
        check(is_string($key) && str_starts_with($key,'md-charge-'), 'Missing charge idempotency key');
        check($body['amount'] === 8900 && $body['currency'] === 'USD', 'Incorrect amount or currency');
        check(str_starts_with($body['order_id'],'MD-'), 'Missing order ID');
        // The regression suite accepts the later compatibility alias as well.
        if (array_key_exists('reference',$body)) {
            check($body['reference'] === $body['order_id'], 'Reference must identify the same order');
        }
        if ($mode === 'validation') return Http::response(['error'=>['code'=>'reference_required']],422);
        if ($mode === 'decline') return Http::response(['error'=>['code'=>'payment_declined']],402);
        if ($mode === 'timeout') return Http::failedConnection();
        foreach ($charges as $existing) {
            if ($existing['order_id'] === $body['order_id']) return Http::response($existing,200);
        }
        $id = 'ch_'.bin2hex(random_bytes(12));
        $charge = ['id'=>$id,'order_id'=>$body['order_id'],'amount'=>8900,'currency'=>'USD',
            'reference'=>$body['reference'] ?? null,'status'=>'succeeded','refunded'=>0];
        return Http::response($charges[$id] = $charge,200);
    }
    if ($method === 'GET' && str_starts_with($path,'/v1/charges/')) {
        $id = basename($path);
        $row = $charges[$id] ?? null;
        if (!$row) return Http::response([],404);
        if ($mode === 'wrong_amount') $row['amount']++;
        if ($mode === 'wrong_reference') $row['reference'] = 'MD-WRONG';
        if ($mode === 'verify_offline') return Http::response([],503);
        return Http::response($row,200);
    }
    if ($method === 'POST' && $path === '/v1/refunds') {
        check(is_string($key) && str_starts_with($key,'md-refund-'), 'Missing refund idempotency key');
        check($body['amount'] === 8900 && isset($charges[$body['charge_id']]), 'Incorrect refund request');
        $charges[$body['charge_id']]['status'] = 'refunded';
        $charges[$body['charge_id']]['refunded'] = 8900;
        return Http::response(['status'=>'succeeded'],200);
    }
    throw new RuntimeException('Unexpected request: '.$path);
});
$checkout = $app->make(Checkout::class);
$one = order();
$paid = $checkout->pay($one);
check($paid->status === 'paid' && $paid->paid_at !== null, 'Payment must be independently verified');
check(count($seen)===2 && $seen[1]['method']==='GET', 'Expected charge and verify');
$checkout->pay($one);
check(count($seen)===2, 'Already-paid orders must not call the provider');
echo "PASS verified payment and duplicate submission\n";

$mode='validation'; $two=order();
$failed=$checkout->pay($two);
check($failed->status==='rejected' && $failed->error_code==='reference_required' && $failed->paid_at===null, 'Validation failure must stay unpaid');
$mode='approve'; $fixed=$checkout->pay($two);
check($fixed->status==='paid' && $fixed->attempt_key===$two->attempt_key, 'Corrected retry must retain attempt');
echo "PASS validation rejection and same-key retry\n";

$mode='wrong_amount'; $three=order(); $unconfirmed=$checkout->pay($three);
check($unconfirmed->status==='unconfirmed' && $unconfirmed->paid_at===null && $unconfirmed->charge_id, 'Wrong verified amount must stay unpaid');
$before=count($seen); $mode='approve'; $recovered=$checkout->pay($three);
check($recovered->status==='paid' && count($seen)===$before+1 && $seen[$before]['method']==='GET', 'Recovery must verify existing charge without recreating');
echo "PASS verification mismatch and charge recovery\n";

$mode='wrong_reference'; $four=order();
check($checkout->pay($four)->status==='unconfirmed', 'Reference mismatch must stay unpaid');
$mode='verify_offline'; $five=order(); $waiting=$checkout->pay($five);
check($waiting->status==='unconfirmed' && $waiting->charge_id, 'Verification outage must retain charge ID');
$mode='approve';
check($checkout->pay($five)->status==='paid', 'Verification recovery must succeed');
echo "PASS reference mismatch and verification outage\n";

$mode='timeout'; $six=order(); $uncertain=$checkout->pay($six);
check($uncertain->status==='unconfirmed' && $uncertain->attempt_key===$six->attempt_key, 'Lost response must retain idempotency key');
$mode='approve'; $recovery=$checkout->pay($six);
check($recovery->status==='paid' && $recovery->attempt_key===$six->attempt_key, 'Retry after timeout must retain idempotency key');
echo "PASS timeout recovery\n";

$mode='decline'; $seven=order();
check($checkout->pay($seven,'decline')->status==='declined', 'Decline must stay unpaid');
$mode='approve'; $retry=$checkout->pay($seven);
check($retry->status==='paid' && $retry->attempt_key!==$seven->attempt_key && $retry->outcome==='approve','Declined retry must use new attempt');
echo "PASS explicit decline and new attempt\n";

$claimed=order(); $claimed->update(['status'=>'processing','claim_token'=>(string)Str::uuid()]);
$before=count($seen); check($checkout->pay($claimed)->status==='processing' && count($seen)===$before,'Active claim must block duplicate charge');
echo "PASS active claim protection\n";

$refund=$checkout->refund($paid);
check($refund->status==='refunded' && $refund->refunded_at && $charges[$paid->charge_id]['refunded']===8900, 'Refund must be verified');
$before=count($seen); $checkout->refund($paid);
check(count($seen)===$before, 'Refund must not execute again');
echo "PASS independently verified full refund and duplicate protection\n";
echo "All payment regression checks passed.\n";
