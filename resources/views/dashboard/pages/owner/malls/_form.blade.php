<form id="mallForm" class="form" method="post" action="{{ route('owner.malls.store', [], false) }}" enctype="multipart/form-data">
 @csrf
 @method('PUT')
 <label>اسم المول<input name="name" value="{{ old('name') }}" maxlength="100" required></label>
 <label>المدينة<input name="city" value="{{ old('city') }}" maxlength="100" required></label>
 <label>وصف مختصر<textarea name="description" maxlength="600">{{ old('description') }}</textarea></label>
 <label>الحالة<select name="state"><option value="active">نشط</option><option value="paused">موقوف</option></select></label>
 <!-- <label>غلاف من المشروع<select name="cover">
 @foreach (App\Models\Mall::COVERS as $cover)
  <option value="{{ $cover }}">{{ ['واجهة المول', 'بهو المول', 'دليل المولات', 'هوية المول'][$loop->index] }}</option>
 @endforeach
 </select></label> -->
 <!-- <label>أو ارفع صورة غلاف<input name="file" value="" type="file" accept="image/png,image/jpeg,image/webp"></label> -->
  <label>صورة غلاف المول<input name="file" type="file" accept="image/png,image/jpeg,image/webp"></label>
 <div class="actions"><button class="primary">حفظ</button><button type="button" data-act="close">إلغاء</button></div>
</form>
