<?php

namespace App\Payments;

use App\Models\Order;
use RuntimeException;

class RedsysDriver implements PaymentDriver
{
    public function __construct(private bool $bizum = false) {}

    public function code(): string
    {
        return $this->bizum ? 'bizum' : 'redsys';
    }

    public function configured(): bool
    {
        if ($this->bizum && ! config('shop.redsys.bizum')) {
            return false;
        }

        return filled(config('shop.redsys.secret')) && filled(config('shop.redsys.merchant_code'));
    }

    public function start(Order $order, string $origin): PaymentResult
    {
        $orderId = substr(str_pad(preg_replace('/\D/', '', (string) $order->number) ?? '', 4, '0', STR_PAD_LEFT), 0, 12);
        $params = [
            'DS_MERCHANT_AMOUNT' => (string) (int) round(((float) $order->total) * 100),
            'DS_MERCHANT_ORDER' => $orderId,
            'DS_MERCHANT_MERCHANTCODE' => (string) config('shop.redsys.merchant_code'),
            'DS_MERCHANT_CURRENCY' => '978',
            'DS_MERCHANT_TRANSACTIONTYPE' => '0',
            'DS_MERCHANT_TERMINAL' => (string) config('shop.redsys.terminal', '001'),
            'DS_MERCHANT_MERCHANTURL' => $origin.'/commande/redsys/notification',
            'DS_MERCHANT_URLOK' => $origin.'/commande/confirmation?order='.$order->number.'&paid=1',
            'DS_MERCHANT_URLKO' => $origin.'/commande?annule=1',
            'DS_MERCHANT_PRODUCTDESCRIPTION' => 'Commande '.$order->number,
        ];
        if ($this->bizum) {
            $params['DS_MERCHANT_PAYMETHODS'] = 'z';
        }

        $merchantParameters = base64_encode(json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $signature = base64_encode(hash_hmac('sha256', $merchantParameters, $this->orderKey($orderId), true));

        return new PaymentResult(
            mode: 'form',
            form: [
                'endpoint' => (string) config('shop.redsys.url'),
                'fields' => [
                    'Ds_SignatureVersion' => 'HMAC_SHA256_V1',
                    'Ds_MerchantParameters' => $merchantParameters,
                    'Ds_Signature' => $signature,
                ],
            ],
            reference: $orderId,
        );
    }

    private function orderKey(string $orderId): string
    {
        $secret = base64_decode((string) config('shop.redsys.secret'), true);
        if ($secret === false) {
            throw new RuntimeException('La clé Redsys n\'est pas un Base64 valide.');
        }
        $message = $orderId;
        $pad = (8 - (strlen($message) % 8)) % 8;
        if ($pad > 0) {
            $message .= str_repeat("\0", $pad);
        }
        $cipher = openssl_encrypt($message, 'des-ede3-cbc', $secret, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 8));
        if ($cipher === false) {
            throw new RuntimeException('Signature Redsys impossible.');
        }

        return $cipher;
    }
}
