<main class="entry" id="main">
   <div class="square">
     <i style="--clr:#d1a45b;" aria-hidden="true"></i>
     <i style="--clr:#ae223e;" aria-hidden="true"></i>
     <i style="--clr:#fff0c8;" aria-hidden="true"></i>
     <form class="login" data-form="login" method="post" action="/auth/vendor/login" aria-label="تسجيل دخول التاجر">
       @csrf
       <h2>بوابة التجار</h2>
       <div class="inputBx">
         <label class="entry-sr-only" for="vendor-store">المتجر المرتبط بحسابك</label>
         <select id="vendor-store" name="store" required aria-label="المتجر المرتبط بحسابك">
           <option value="account" selected>المتجر المرتبط بحسابك</option>
         </select>
       </div>
       <div class="inputBx">
         <label class="entry-sr-only" for="vendor-merchant">البريد الإلكتروني</label>
         <input id="vendor-merchant" type="email" name="merchant" placeholder="البريد الإلكتروني" autocomplete="username" maxlength="140" required>
       </div>
       <div class="inputBx">
         <label class="entry-sr-only" for="vendor-password">كلمة المرور</label>
         <input id="vendor-password" type="password" name="password" placeholder="كلمة المرور" autocomplete="current-password" maxlength="128" required>
         <button type="button" class="password-toggle" data-act="toggleVendorPassword" aria-label="إظهار كلمة المرور" aria-pressed="false" aria-controls="vendor-password" title="إظهار كلمة المرور">
           <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M2 12s3.6-6.5 10-6.5S22 12 22 12s-3.6 6.5-10 6.5S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 20 20 4"/></svg>
         </button>
       </div>
       <div class="inputBx">
         <input type="submit" value="دخول لوحة المتجر">
       </div>
       <div class="links">
         <a href="../index.html">العودة للرئيسية</a>
       </div>
     </form>
   </div>
   <p class="entry-demo-note">NEXORA ✦ أدخل بيانات حساب التاجر الذي أنشأته إدارة المول.</p>
 </main>
