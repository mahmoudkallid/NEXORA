<form data-form="orderSettings" action="{{ route('dashboard.order-settings.update') }}" method="post">
    @csrf
    @method('PATCH')
    <input type="hidden" name="version" value="{{ $mall->version }}">
    <p>{{ $mall->name }} · الدولار الأمريكي · الدفع عند الاستلام</p>
    <label class="field">رسوم التوصيل بالدولار
        <input type="number" name="delivery_fee" min="0" max="1000000" step="0.01" value="{{ $mall->delivery_fee ?? config('orders.default_delivery_fee') }}" required>
        @error('delivery_fee')<small>{{ $message }}</small>@enderror
    </label>
    <p>الاستلام من المول مجاني. تطبق الرسوم الجديدة على الطلبات الجديدة، وتبقى رسوم الطلبات المحفوظة كما كانت.</p>
    <p role="alert" class="error"></p>
    <div class="actions"><button class="btn primary" type="submit">حفظ الرسوم</button><button class="btn" type="button" data-act="close">إلغاء</button></div>
</form>
