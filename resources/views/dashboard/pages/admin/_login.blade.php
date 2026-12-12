<main class="panda-login" id="main" aria-label="تسجيل دخول إدارة المول">
 <a class="panda-return" href="../index.html">العودة للرئيسية ←</a>
 <div class="container">
  <form data-form="login" method="post" action="{{ route('auth.login', ['portal' => 'admin'], false) }}" autocomplete="off">
   @csrf
   <label for="username">البريد الإلكتروني:</label>
   <input type="email" id="username" name="username" placeholder="البريد الإلكتروني" autocomplete="username" required><br>
   <label for="password">كلمة المرور:</label>
   <input type="password" id="password" name="password" placeholder="كلمة المرور" autocomplete="current-password" required maxlength="128"><br>
   <button type="submit">دخول الإدارة</button>
   <p class="panda-error" role="alert" hidden></p>
   <p class="panda-warning">أدخل بيانات حساب مدير المول الذي أنشأه المالك.</p>
  </form>
  <div class="ear-l"></div><div class="ear-r"></div>
  <div class="panda-face">
   <div class="blush-l"></div><div class="blush-r"></div>
   <div class="eye-l"><div class="eyeball-l"></div></div>
   <div class="eye-r"><div class="eyeball-r"></div></div>
   <div class="nose"></div><div class="mouth"></div>
  </div>
  <div class="hand-l"></div><div class="hand-r"></div><div class="paw-l"></div><div class="paw-r"></div>
 </div>
</main>
