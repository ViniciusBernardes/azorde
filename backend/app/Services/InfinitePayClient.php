<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class InfinitePayClient
{
    public function configured(): bool
    {
        return trim(Setting::getValue('infinitepay_api_key')) !== ''
            || trim(Setting::getValue('infinitepay_handle')) !== '';
    }

    /**
     * @param  array{
     *   order_nsu: string,
     *   items: list<array{description: string, quantity: int, price: int}>,
     *   name?: string,
     *   email?: string,
     *   phone?: string,
     *   redirect_url?: string,
     *   webhook_url?: string,
     *   payment_method?: 'pix'|'card',
     *   pix_percent?: int,
     *   require_address?: bool,
     * }  $payload
     * @return array{checkout_url: string, slug: string, raw: array}
     */
    public function createCheckout(array $payload): array
    {
        $apiKey = trim(Setting::getValue('infinitepay_api_key'));
        $handle = ltrim(trim(Setting::getValue('infinitepay_handle')), '$');

        if ($apiKey === '' && $handle === '') {
            throw new RuntimeException('Configure a InfinitePay em Conteúdo → Pagamento.');
        }

        $method = ($payload['payment_method'] ?? 'pix') === 'card' ? 'card' : 'pix';
        $pixPercent = max(0, min(90, (int) ($payload['pix_percent'] ?? 0)));

        $body = [
            'order_nsu' => (string) $payload['order_nsu'],
            'items' => array_values(array_map(fn (array $item) => [
                'description' => (string) $item['description'],
                'quantity' => (int) $item['quantity'],
                'price' => (int) $item['price'],
            ], $payload['items'])),
        ];

        if ($handle !== '') {
            $body['handle'] = $handle;
        }

        if (! empty($payload['name']) || ! empty($payload['email']) || ! empty($payload['phone'])) {
            $phone = preg_replace('/\D+/', '', (string) ($payload['phone'] ?? '')) ?: '';
            if ($phone !== '' && ! str_starts_with($phone, '55')) {
                $phone = '55'.$phone;
            }

            $body['customer'] = array_filter([
                'name' => $payload['name'] ?? null,
                'email' => $payload['email'] ?? null,
                'phone_number' => $phone !== '' ? '+'.$phone : null,
            ]);
        }

        if ($apiKey !== '') {
            $options = [
                'single_payment' => true,
                'require_delivery_address' => (bool) ($payload['require_address'] ?? false),
                'valid_until' => now()->addDay()->toIso8601String(),
                'payment_methods_enabled' => $method === 'card'
                    ? ['credit_card']
                    : ['credit_card', 'pix'],
            ];

            // InfinitePay exige mínimo R$ 1,00 após desconto.
            $itemsTotal = array_sum(array_map(
                fn (array $item) => (int) $item['quantity'] * (int) $item['price'],
                $payload['items']
            ));
            if ($method === 'pix' && $pixPercent > 0 && $itemsTotal > 0) {
                $afterDiscount = (int) floor($itemsTotal * (100 - $pixPercent) / 100);
                if ($afterDiscount >= 100) {
                    $options['discounts'] = ['pix' => $pixPercent];
                }
            }

            $body['options'] = $options;
        }

        // Webhook local http:// não é alcançável pela InfinitePay — só envia se for https.
        $webhookUrl = (string) ($payload['webhook_url'] ?? '');
        if ($webhookUrl !== '' && str_starts_with($webhookUrl, 'https://')) {
            $body['webhook'] = [
                'url' => $webhookUrl,
                'events' => ['paid', 'settled', 'canceled', 'refunded', 'payment_failed'],
            ];
        } else {
            unset($body['webhook']);
        }

        $redirectUrl = (string) ($payload['redirect_url'] ?? '');
        if ($redirectUrl !== '') {
            $body['redirect_url'] = $redirectUrl;
        }

        $body = $this->filterNulls($body);

        $request = Http::acceptJson()->asJson()->timeout(30);
        if ($apiKey !== '') {
            $request = $request->withHeaders(['X-Api-Key' => $apiKey]);
        }

        $response = $request->post('https://api.checkout.infinitepay.io/links', $body);

        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('Credenciais InfinitePay inválidas ou Checkout Integrado desabilitado.');
        }

        if (! $response->successful()) {
            $json = $response->json();
            $message = is_array($json)
                ? ($json['message'] ?? $json['error'] ?? data_get($json, 'error_messages.0.description') ?? data_get($json, 'errors.0') ?? null)
                : null;
            if (is_array($message)) {
                $message = json_encode($message, JSON_UNESCAPED_UNICODE);
            }
            throw new RuntimeException($message ?: ('Falha ao criar checkout na InfinitePay (HTTP '.$response->status().').'));
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new RuntimeException('Resposta inválida da InfinitePay.');
        }

        $url = (string) ($json['url'] ?? $json['checkout_url'] ?? $json['link'] ?? '');
        if ($url === '') {
            throw new RuntimeException('InfinitePay não retornou o link de pagamento.');
        }

        $slug = (string) ($json['slug'] ?? '');
        if ($slug === '' && preg_match('#/([^/]+)/?$#', parse_url($url, PHP_URL_PATH) ?: '', $m)) {
            $slug = $m[1];
        }

        return [
            'checkout_url' => $url,
            'slug' => $slug,
            'raw' => $json,
        ];
    }

    /**
     * @return array{paid: bool, amount: int|null, paid_amount: int|null, capture_method: string|null, raw: array}
     */
    public function paymentCheck(string $orderNsu, string $transactionNsu, string $slug): array
    {
        $apiKey = trim(Setting::getValue('infinitepay_api_key'));
        $handle = ltrim(trim(Setting::getValue('infinitepay_handle')), '$');

        $body = array_filter([
            'handle' => $handle !== '' ? $handle : null,
            'order_nsu' => $orderNsu,
            'transaction_nsu' => $transactionNsu,
            'slug' => $slug,
        ]);

        $request = Http::acceptJson()->asJson()->timeout(30);
        if ($apiKey !== '') {
            $request = $request->withHeaders(['X-Api-Key' => $apiKey]);
        }

        $response = $request->post('https://api.checkout.infinitepay.io/payment_check', $body);
        $json = $response->json();
        if (! is_array($json)) {
            return ['paid' => false, 'amount' => null, 'paid_amount' => null, 'capture_method' => null, 'raw' => []];
        }

        return [
            'paid' => (bool) ($json['paid'] ?? false),
            'amount' => isset($json['amount']) ? (int) $json['amount'] : null,
            'paid_amount' => isset($json['paid_amount']) ? (int) $json['paid_amount'] : null,
            'capture_method' => isset($json['capture_method']) ? (string) $json['capture_method'] : null,
            'raw' => $json,
        ];
    }

    private function filterNulls(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->filterNulls($value);
                if ($data[$key] === []) {
                    unset($data[$key]);
                }
            } elseif ($value === null || $value === '') {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
