<p>سجّل التسوية بعد دفعها نقدًا فعليًا. المبلغ لا يتجاوز الرصيد المتاح، ومرجع الدفع لا يتكرر.</p>
<input type="hidden" name="token" value="{{ $token }}">
<input type="hidden" name="version" value="">
<label class="field">المتجر<select name="store">@foreach ($wallets as $wallet)<option value="{{ $wallet['storeId'] }}" data-version="{{ $wallet['version'] }}" data-balance="{{ $wallet['available'] }}">{{ $wallet['name'] }} · المتاح {{ $wallet['available'] }} $</option>@endforeach</select></label>
<div class="fields"><label class="field">المبلغ المدفوع بالدولار<input name="amount" type="number" min="0.01" step="0.01" required></label><label class="field">اسم المستلم<input name="receiver_name" required minlength="2" maxlength="100"></label></div>
<label class="field">مرجع الدفع النقدي<input name="payment_reference" required pattern="[A-Za-z0-9][A-Za-z0-9._\/\-]{2,79}" maxlength="80" placeholder="CASH-001" dir="ltr"></label>
<label class="field">تأكيد الصرف<select name="confirmed" required><option value="">اختر بعد الدفع الفعلي</option><option value="1">دفعت المبلغ نقدًا للمستلم المذكور</option></select></label>
