@extends('account.layout')
@section('title', 'Finalizar pedido')
@section('content')
<h1>Finalizar pedido</h1>
<p class="lead" id="checkout-empty" hidden>Seu carrinho está vazio. <a href="/produtos/">Ver peças</a></p>
<form class="account-card" id="checkout-form" method="post" action="{{ route('account.checkout.store') }}" hidden>
    @csrf
    <div id="checkout-lines"></div>

    <label for="phone">Telefone / WhatsApp</label>
    <input id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required>

    <label for="cpf">CPF <small>(opcional)</small></label>
    <input id="cpf" name="cpf" value="{{ old('cpf') }}" inputmode="numeric" placeholder="000.000.000-00">
    @error('cpf')<p class="error">{{ $message }}</p>@enderror

    <label for="cep">CEP</label>
    <input id="cep" name="cep" value="{{ old('cep', auth()->user()->cep) }}" required>

    <label for="address">Endereço completo</label>
    <input id="address" name="address" value="{{ old('address', auth()->user()->address) }}" required>

    <fieldset style="border:0;padding:0;margin:1rem 0 0">
        <legend style="font-size:.84rem;font-weight:500;margin-bottom:.45rem">Pagamento (InfinitePay)</legend>
        <label class="check" style="display:flex;gap:.5rem;align-items:center;margin:.4rem 0">
            <input type="radio" name="payment_method" value="pix" checked>
            <span>Pix <small id="pix-hint"></small></span>
        </label>
        <label class="check" style="display:flex;gap:.5rem;align-items:center;margin:.4rem 0">
            <input type="radio" name="payment_method" value="card">
            <span>Cartão de crédito</span>
        </label>
    </fieldset>
    @error('payment_method')<p class="error">{{ $message }}</p>@enderror
    @error('items')<p class="error">{{ $message }}</p>@enderror

    <input type="hidden" name="shipping_name" id="shipping_name">
    <input type="hidden" name="shipping_cents" id="shipping_cents" value="0">
    <input type="hidden" name="shipping_days" id="shipping_days">
    <p class="lead" id="checkout-total"></p>
    <button class="btn" type="submit">Ir para o pagamento</button>
</form>
<script src="/js/store.js" defer></script>
<script>
    function money(cents) {
        return (cents / 100).toLocaleString("pt-BR", { style: "currency", currency: "BRL" });
    }
    document.addEventListener("azorde:products", function () {
        var store = window.AzordeStore;
        var lines = store.lines();
        var form = document.getElementById("checkout-form");
        if (!lines.length) {
            document.getElementById("checkout-empty").hidden = false;
            return;
        }
        form.hidden = false;
        var box = document.getElementById("checkout-lines");
        lines.forEach(function (line) {
            box.insertAdjacentHTML("beforeend", '<input type="hidden" name="items[' + line.product.id + '][id]" value="' + line.product.id + '"><input type="hidden" name="items[' + line.product.id + '][qty]" value="' + line.qty + '"><p>' + line.qty + '× ' + line.product.name + '</p>');
        });
        var freight = {};
        try { freight = JSON.parse(sessionStorage.getItem("azorde-frete") || "{}"); } catch (e) {}
        if (freight.selected) {
            document.getElementById("shipping_name").value = freight.selected.name || "";
            document.getElementById("shipping_cents").value = freight.selected.price || 0;
            document.getElementById("shipping_days").value = freight.selected.days || "";
            if (freight.cep) document.getElementById("cep").value = freight.cep.replace(/\D/g, "");
        }
        var shipping = freight.selected ? Number(freight.selected.price) || 0 : 0;
        var subtotal = store.total();
        var pixTotal = store.pix(subtotal) + shipping;
        var cardTotal = subtotal + shipping;
        document.getElementById("pix-hint").textContent = "(" + money(pixTotal) + ")";
        function refreshTotal() {
            var method = (form.querySelector('input[name="payment_method"]:checked') || {}).value || "pix";
            var total = method === "pix" ? pixTotal : cardTotal;
            document.getElementById("checkout-total").textContent =
                "Total: " + money(total) + (shipping ? " (já com o frete)" : " (sem frete selecionado)");
        }
        form.querySelectorAll('input[name="payment_method"]').forEach(function (el) {
            el.addEventListener("change", refreshTotal);
        });
        refreshTotal();
    });
</script>
@endsection
