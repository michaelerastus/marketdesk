<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class PaymentGateway
{
    private function key(): string
    {
        $key = (string) config('marketdesk.atlas_key');
        if (! preg_match('/^[A-Za-z0-9_-]{32,128}$/D', $key)) {
            throw new RuntimeException('Atlas merchant key is not configured.');
        }
        return $key;
    }

    /** Charge one merchant order. Amount is the integer minor-unit total. */
    public function charge(int $amount, string $currency, string $orderId, string $attemptKey, string $outcome): Response
    {
        $key = $this->key();

        return Http::withoutRedirecting()->timeout(5)->connectTimeout(2)
            ->withToken($key)->acceptJson()
            ->withHeaders(['Idempotency-Key' => $attemptKey, 'X-Atlas-Outcome' => $outcome])
            ->post('https://atlas.truapi.dev/v1/charges', [
                'amount' => $amount,
                'currency' => $currency,
                "reference" => $orderId, 'order_id' => $orderId,
            ]);
    }

    public function verify(string $chargeId): Response
    {
        if (! preg_match('/^ch_[a-f0-9]{24}$/D', $chargeId)) {
            throw new RuntimeException('Invalid charge identifier.');
        }
        return Http::withoutRedirecting()->timeout(5)->connectTimeout(2)->withToken($this->key())->acceptJson()
            ->get('https://atlas.truapi.dev/v1/charges/'.$chargeId);
    }

    public function recent(): Response
    {
        return Http::withoutRedirecting()->timeout(5)->connectTimeout(2)->withToken($this->key())->acceptJson()
            ->get('https://atlas.truapi.dev/v1/charges', ['limit'=>50]);
    }

    public function refund(string $chargeId, int $amount, string $refundKey): Response
    {
        return Http::withoutRedirecting()->timeout(5)->connectTimeout(2)->withToken($this->key())->acceptJson()
            ->withHeaders(['Idempotency-Key'=>$refundKey])
            ->post('https://atlas.truapi.dev/v1/refunds', [
                'charge_id' => $chargeId,
                'amount' => $amount,
            ]);
    }
}
