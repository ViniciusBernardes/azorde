<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\CustomerNotice;
use App\Models\Favorite;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Setting;
use App\Services\InfinitePayClient;
use App\Services\PaymentRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class AccountController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();
        if (! $user || $user->is_admin) {
            return response()->json(['user' => null, 'csrf' => csrf_token(), 'favorites' => []]);
        }

        return response()->json([
            'user' => ['name' => $user->name],
            'csrf' => csrf_token(),
            'unread' => $user->notices()->whereNull('read_at')->count(),
            'favorites' => $user->favorites()->pluck('product_id'),
        ]);
    }

    public function home(Request $request)
    {
        $user = $request->user();

        return view('account.home', [
            'orders' => $user->orders()->withCount('items')->latest()->take(4)->get(),
            'unread' => $user->notices()->whereNull('read_at')->count(),
            'favorites' => $user->favorites()->count(),
        ]);
    }

    public function orders(Request $request)
    {
        return view('account.orders', [
            'orders' => $request->user()->orders()->withCount('items')->latest()->get(),
        ]);
    }

    public function show(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $order->load('items', 'events');

        return view('account.order', ['order' => $order]);
    }

    public function destroy(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->canBeRemovedByCustomer(), 403);

        $number = $order->number;

        DB::transaction(function () use ($order) {
            CustomerNotice::query()->where('order_id', $order->id)->delete();
            $order->items()->delete();
            $order->events()->delete();
            $order->delete();
        });

        return redirect()
            ->route('account.orders')
            ->with('status', 'Pedido '.$number.' removido.');
    }

    public function receipt(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->payment_status === 'paid', 404);

        $order->load('items', 'user');

        $whatsapp = preg_replace('/\D+/', '', (string) Setting::getValue('whatsapp')) ?: '';
        if (strlen($whatsapp) >= 10) {
            $whatsapp = preg_replace('/^(\d{2})(\d{2})(\d{4,5})(\d{4})$/', '+$1 ($2) $3-$4', $whatsapp) ?: $whatsapp;
        }

        return view('account.receipt', [
            'order' => $order,
            'studioAddress' => Setting::getValue('address', 'AZORDE Estúdio'),
            'studioEmail' => Setting::getValue('email', 'azorde.estudio@gmail.com'),
            'studioWhatsapp' => $whatsapp,
        ]);
    }

    public function checkoutForm()
    {
        return view('account.checkout');
    }

    public function checkout(Request $request, InfinitePayClient $infinitePay)
    {
        $data = $request->validate([
            'cep' => ['required', 'string'],
            'address' => ['required', 'string', 'max:180'],
            'phone' => ['required', 'string', 'max:20'],
            'cpf' => ['nullable', 'string', 'max:14'],
            'payment_method' => ['required', 'in:pix,card'],
            'shipping_name' => ['nullable', 'string', 'max:40'],
            'shipping_cents' => ['nullable', 'integer', 'min:0'],
            'shipping_days' => ['nullable', 'integer', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        $cpf = preg_replace('/\D+/', '', (string) ($data['cpf'] ?? '')) ?: null;
        if ($cpf !== null && strlen($cpf) !== 11) {
            return back()->withErrors(['cpf' => 'Informe um CPF válido com 11 dígitos.'])->withInput();
        }

        if (! $infinitePay->configured()) {
            return back()->withErrors(['payment_method' => 'Pagamento indisponível. Configure a InfinitePay no painel.'])->withInput();
        }

        $products = Product::query()->where('active', true)->whereIn('id', collect($data['items'])->pluck('id'))->get()->keyBy('id');
        if ($products->isEmpty()) {
            return back()->withErrors(['items' => 'Nenhuma peça válida no carrinho.']);
        }

        $pixPercent = max(0, min(90, (int) Setting::getValue('pix_percent', '5')));

        $order = DB::transaction(function () use ($request, $data, $products, $pixPercent) {
            $subtotal = 0;
            $lines = [];
            foreach ($data['items'] as $item) {
                $product = $products->get((int) $item['id']);
                if (! $product) {
                    continue;
                }
                $qty = (int) $item['qty'];
                $subtotal += $product->price_cents * $qty;
                $lines[] = compact('product', 'qty');
            }

            $shipping = (int) ($data['shipping_cents'] ?? 0);
            // Desconto Pix aplicado na InfinitePay; aqui só para exibição estimada.
            $discount = $data['payment_method'] === 'pix'
                ? (int) round(($subtotal + $shipping) * $pixPercent / 100)
                : 0;

            $order = Order::query()->create([
                'user_id' => $request->user()->id,
                'number' => 'TMP',
                'status' => 'received',
                'subtotal_cents' => $subtotal,
                'shipping_cents' => $shipping,
                'discount_cents' => $discount,
                'shipping_name' => $data['shipping_name'] ?? null,
                'shipping_days' => $data['shipping_days'] ?? null,
                'cep' => preg_replace('/\D/', '', $data['cep']),
                'address' => $data['address'],
                'phone' => $data['phone'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'waiting',
            ]);
            $order->update(['number' => 'AZ-'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT)]);

            foreach ($lines as $line) {
                OrderItem::query()->create([
                    'order_id' => $order->id,
                    'product_id' => $line['product']->id,
                    'name' => $line['product']->name,
                    'image' => $line['product']->imageUrl(),
                    'unit_price_cents' => $line['product']->price_cents,
                    'qty' => $line['qty'],
                ]);
            }

            $message = 'Recebemos o pedido '.$order->number.'. Aguardando pagamento.';
            OrderEvent::query()->create([
                'order_id' => $order->id,
                'status' => 'received',
                'message' => $message,
            ]);
            CustomerNotice::query()->create([
                'user_id' => $order->user_id,
                'order_id' => $order->id,
                'title' => 'Pedido recebido',
                'body' => $message,
            ]);

            $request->user()->forceFill([
                'phone' => $data['phone'],
                'cep' => preg_replace('/\D/', '', $data['cep']),
                'address' => $data['address'],
            ])->save();

            return $order->load('items', 'user');
        });

        $returnUrl = route('account.orders.pay', $order);
        $webhookUrl = url('/api/infinitepay/webhook');

        // InfinitePay recebe o valor cheio; desconto Pix vai em options.discounts.
        $checkoutItems = $order->items->map(fn ($item) => [
            'description' => $item->name,
            'quantity' => $item->qty,
            'price' => $item->unit_price_cents,
        ])->values()->all();

        if ($order->shipping_cents > 0) {
            $checkoutItems[] = [
                'description' => 'Frete '.($order->shipping_name ?: ''),
                'quantity' => 1,
                'price' => $order->shipping_cents,
            ];
        }

        try {
            $checkout = $infinitePay->createCheckout([
                'order_nsu' => $order->number,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
                'phone' => $order->phone,
                'redirect_url' => $returnUrl,
                'webhook_url' => $webhookUrl,
                'payment_method' => $data['payment_method'],
                'pix_percent' => $data['payment_method'] === 'pix' ? $pixPercent : 0,
                'require_address' => false,
                'items' => $checkoutItems,
            ]);

            $order->forceFill([
                'infinitepay_slug' => $checkout['slug'] ?: null,
                'payment_url' => $checkout['checkout_url'],
            ])->save();
        } catch (Throwable $e) {
            $message = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Não foi possível iniciar o pagamento.';

            return redirect()
                ->route('account.orders.pay', $order)
                ->with('status', $message)
                ->with('clear_cart', true);
        }

        return redirect()
            ->route('account.orders.pay', $order)
            ->with('clear_cart', true)
            ->with('payment_url', $checkout['checkout_url']);
    }

    public function pay(Request $request, Order $order, InfinitePayClient $infinitePay, PaymentRecorder $recorder)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $this->maybeConfirmOrderFromReturn($request, $order, $infinitePay, $recorder);
        $order->refresh()->load('items');

        return view('account.pay', ['order' => $order]);
    }

    public function paymentStatus(Request $request, Order $order, InfinitePayClient $infinitePay, PaymentRecorder $recorder)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        $this->maybeConfirmOrderFromReturn($request, $order, $infinitePay, $recorder);
        $order->refresh();

        return response()->json([
            'paymentStatus' => $order->payment_status,
            'paymentStatusLabel' => $order->paymentStatusLabel(),
            'paymentUrl' => $order->payment_url,
            'paidAt' => optional($order->paid_at)?->toIso8601String(),
        ]);
    }

    private function maybeConfirmOrderFromReturn(
        Request $request,
        Order $order,
        InfinitePayClient $infinitePay,
        PaymentRecorder $recorder,
    ): void {
        if ($order->payment_status === 'paid') {
            return;
        }

        $orderNsu = (string) $request->query('order_nsu', $order->number);
        $transactionNsu = (string) $request->query('transaction_nsu', '');
        $slug = (string) $request->query('slug', $order->infinitepay_slug ?? '');

        if ($transactionNsu === '' || $slug === '') {
            return;
        }

        try {
            $check = $infinitePay->paymentCheck($orderNsu, $transactionNsu, $slug);
            if (! ($check['paid'] ?? false)) {
                return;
            }
            $method = ($check['capture_method'] ?? '') === 'credit_card' ? 'card' : 'pix';
            $recorder->markOrderPaid($order, $transactionNsu, $slug, $method);
        } catch (Throwable) {
            // polling continua
        }
    }

    public function favorites(Request $request)
    {
        $items = $request->user()->favorites()->with('product')->latest()->get();

        return view('account.favorites', ['items' => $items]);
    }

    public function toggleFavorite(Request $request, Product $product)
    {
        $existing = Favorite::query()->where('user_id', $request->user()->id)->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
        } else {
            Favorite::query()->create(['user_id' => $request->user()->id, 'product_id' => $product->id]);
        }

        if ($request->expectsJson()) {
            return response()->json(['favorite' => $existing === null]);
        }

        return back();
    }

    public function notices(Request $request)
    {
        $notices = $request->user()->notices()->latest()->get();
        $request->user()->notices()->whereNull('read_at')->update(['read_at' => now()]);

        return view('account.notices', ['notices' => $notices]);
    }

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'cep' => ['nullable', 'string', 'max:9'],
            'address' => ['nullable', 'string', 'max:180'],
        ]);
        $data['cep'] = preg_replace('/\D/', '', (string) ($data['cep'] ?? ''));
        $request->user()->update($data);

        return back()->with('status', 'Dados atualizados.');
    }
}
