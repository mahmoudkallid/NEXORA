/* 111 Login & Sign Up Form — original 3D-flip behavior adapted for Arabic accessibility. */
function flipCard() {
  const card = document.getElementById('authCard');
  const next = !card.classList.contains('flipped');
  if (document.activeElement instanceof HTMLElement) document.activeElement.blur();
  card.classList.toggle('flipped', next);
  const login = card.querySelector('.login-panel');
  const signup = card.querySelector('.signup-panel');
  login.inert = next;
  signup.inert = !next;
  login.setAttribute('aria-hidden', String(next));
  signup.setAttribute('aria-hidden', String(!next));
  if (typeof window.onAuthFlip === 'function') window.onAuthFlip(next);
}
function togglePassword(id, button) {
  const input = document.getElementById(id);
  if (!input) return;
  const show = input.type === 'password';
  input.type = show ? 'text' : 'password';
  button.setAttribute('aria-pressed', String(show));
  button.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
}
