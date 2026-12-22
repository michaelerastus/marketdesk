<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Checkout
{
    public function __construct(private PaymentGateway $gateway) {}

    public function pay(Order $order, string $requestedOutcome = 'approve'): Order
    {
        if (! in_array($requestedOutcome, ['approve','decline'], true)) {
            throw new \InvalidArgumentException('Invalid outcome.');
        }
        $claim = $this->claim($order, 'processing', ['pending','rejected','declined','unconfirmed'], $requestedOutcome);
        if (! $claim) {
            return $order->fresh();
        }
        try {
            $chargeId = $claim->charge_id;
            $reference = $claim->payment_reference;
            // If a verified response was lost, retain the attempt identity.
            if ($chargeId === null) {
                $response = $this->gateway->charge($claim->amount, $claim->currency, $claim->id, $claim->attempt_key, $claim->outcome);
                $code = $this->errorCode($response);
                $this->event($claim, 'Charge', $response->status(), $response->status() === 200 ? 'Accepted' : 'Rejected', $code);
                if ($response->status() === 402) {
                    return $this->finish($claim, 'declined', 402, $code ?? 'payment_declined');
                }
                if ($response->status() === 422) {
                    return $this->finish($claim, 'rejected', 422, $code ?? 'validation_failed');
                }
                if ($response->status() === 409) {
                    // The provider prevents duplicate paid orders. Only recover
                    // via a matching actual charge and a fresh verification.
                    $recent = $this->gateway->recent();
                    $matches = [];
                    if ($recent->status() === 200 && is_array($recent->json('data'))) {
                        foreach ($recent->json('data') as $row) {
                            if ($this->matches($claim, $row) && $row['status'] === 'succeeded') {
                                $matches[] = $row;
                            }
                        }
                    }
                    if (count($matches) !== 1) {
                        return $this->finish($claim, 'unconfirmed', 409, 'reconciliation_required');
                    }
                    $chargeId = $matches[0]['id'];
                    $reference = $matches[0]['reference'];
                } elseif ($response->status() === 200 && $this->matches($claim, $response->json())) {
                    $chargeId = $response->json('id');
                    $reference = $response->json('reference');
                    $sent = $response->transferStats?->getRequest();
                    if ($sent) {
                        $payload = json_decode((string) $sent->getBody(), true);
                        if (! is_array($payload) || ($payload['reference'] ?? null) !== $reference) {
                            return $this->finish($claim, 'unconfirmed', 200, 'reference_mismatch');
                        }
                    }
                } else {
                    return $this->finish($claim, 'unconfirmed', $response->status(), $code ?? 'charge_unconfirmed');
                }
                // Persist the verified identity before making the second network call.
                if (! Order::whereKey($claim->id)->where('claim_token', $claim->claim_token)->update(['charge_id'=>$chargeId, 'payment_reference'=>$reference])) {
                    return $claim->fresh();
                }
            }

            $verified = $this->gateway->verify($chargeId);
            $valid = $verified->status() === 200 && $verified->json('id') === $chargeId &&
                $this->matches($claim, $verified->json()) && $verified->json('reference') === $reference && $verified->json('status') === 'succeeded' &&
                $verified->json('refunded') === 0;
            $this->event($claim, 'Verify', $verified->status(), $valid ? 'Verified' : 'Unconfirmed', $valid ? null : 'verification_mismatch');
            return $valid
                ? $this->finish($claim, 'paid', 200, null, ['paid_at'=>now()])
                : $this->finish($claim, 'unconfirmed', $verified->status(), 'verification_mismatch');
        } catch (\Exception $exception) {
            // Never expose credentials, raw upstream payloads or exception URLs.
            $this->event($claim, 'Payment', null, 'Unconfirmed', 'provider_unavailable');
            return $this->finish($claim, 'unconfirmed', null, 'provider_unavailable');
        }
    }

    public function refund(Order $order): Order
    {
        $claim = $this->claim($order, 'refunding', ['paid','refund_pending']);
        if (! $claim) {
            return $order->fresh();
        }
        try {
            $verified = $this->gateway->verify((string) $claim->charge_id);
            if ($verified->status() !== 200 || ! $this->matches($claim, $verified->json()) || $verified->json('id') !== $claim->charge_id || $verified->json('reference') !== $claim->payment_reference) {
                return $this->finish($claim, 'refund_pending', $verified->status(), 'verification_mismatch');
            }
            if ($verified->json('status') === 'succeeded' && $verified->json('refunded') === 0) {
                $response = $this->gateway->refund($claim->charge_id, $claim->amount, $claim->refund_key);
                $this->event($claim, 'Refund', $response->status(), $response->status() === 200 ? 'Accepted' : 'Unconfirmed', $this->errorCode($response));
                // Verify independently, including when the first response failed.
                $verified = $this->gateway->verify($claim->charge_id);
            }
            $valid = $verified->status() === 200 && $this->matches($claim, $verified->json()) &&
                $verified->json('id') === $claim->charge_id && $verified->json('reference') === $claim->payment_reference && $verified->json('status') === 'refunded' &&
                $verified->json('refunded') === $claim->amount;
            $this->event($claim, 'Verify refund', $verified->status(), $valid ? 'Verified' : 'Unconfirmed', $valid ? null : 'refund_unconfirmed');
            return $valid
                ? $this->finish($claim, 'refunded', 200, null, ['refunded_at'=>now()])
                : $this->finish($claim, 'refund_pending', $verified->status(), 'refund_unconfirmed');
        } catch (\Exception $exception) {
            $this->event($claim, 'Refund', null, 'Unconfirmed', 'provider_unavailable');
            return $this->finish($claim, 'refund_pending', null, 'provider_unavailable');
        }
    }

    private function claim(Order $order, string $status, array $allowed, string $outcome = 'approve'): ?Order
    {
        return DB::transaction(function () use ($order, $status, $allowed, $outcome) {
            $current = Order::whereKey($order->id)->firstOrFail();
            if (! in_array($current->status, $allowed, true) &&
                ! ($current->status === $status && $current->updated_at->lt(now()->subSeconds(60)))) {
                return null;
            }
            $previous = $current->status;
            if ($status === 'processing' && $previous === 'declined') {
                // An explicit declined payment can start a new attempt.
                $current->attempt_key = 'md-charge-'.Str::uuid();
            }
            if ($status === 'processing' && in_array($previous, ['pending','declined'], true)) {
                $current->outcome = $outcome;
            }
            $current->status = $status;
            $current->claim_token = (string) Str::uuid();
            $current->error_code = null;
            $current->http_status = null;
            $current->save();
            return $current;
        }, 3);
    }

    private function finish(Order $order, string $state, ?int $http, ?string $code, array $extra = []): Order
    {
        Order::whereKey($order->id)->where('claim_token', $order->claim_token)->update([
            'status'=>$state, 'http_status'=>$http, 'error_code'=>$code, 'claim_token'=>null, ...$extra,
        ]);
        return $order->fresh();
    }

    private function matches(Order $order, mixed $data): bool
    {
        return is_array($data) && is_string($data['id'] ?? null) && preg_match('/^ch_[a-f0-9]{24}$/D', $data['id'])
            && ($data['order_id'] ?? null) === $order->id && ($data['amount'] ?? null) === $order->amount
            && ($data['currency'] ?? null) === $order->currency
            && array_key_exists('reference', $data) && in_array($data['reference'], [null, $order->id], true)
            && is_string($data['status'] ?? null) && is_int($data['refunded'] ?? null);
    }

    private function errorCode(Response $response): ?string
    {
        $code = $response->json('error.code');
        return is_string($code) && preg_match('/^[a-z0-9_]{1,64}$/D', $code) ? $code : null;
    }

    private function event(Order $order, string $operation, ?int $http, string $result, ?string $code): void
    {
        $order->events()->create(['operation'=>$operation,'http_status'=>$http,'result'=>$result,'code'=>$code,'created_at'=>now()]);
    }
}
