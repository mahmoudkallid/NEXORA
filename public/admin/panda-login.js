/* Panda Login Form source motion, wrapped so it runs only on the admin login screen. */
(() => {
  'use strict';
  let detach = () => {};
  window.mountPandaLogin = function mountPandaLogin() {
    detach();
    let usernameRef = document.getElementById("username");
    let passwordRef = document.getElementById("password");
    let eyeL = document.querySelector(".panda-login .eyeball-l");
    let eyeR = document.querySelector(".panda-login .eyeball-r");
    let handL = document.querySelector(".panda-login .hand-l");
    let handR = document.querySelector(".panda-login .hand-r");
    if (!usernameRef || !passwordRef || !eyeL || !eyeR || !handL || !handR) return;

    let normalEyeStyle = () => {
      eyeL.style.cssText = `
        left:0.6em;
        top: 0.6em;
      `;
      eyeR.style.cssText = `
      right:0.6em;
      top:0.6em;
      `;
    };

    let normalHandStyle = () => {
      handL.style.cssText = `
            height: 2.81em;
            top:8.4em;
            left:7.5em;
            transform: rotate(0deg);
        `;
      handR.style.cssText = `
            height: 2.81em;
            top: 8.4em;
            right: 7.5em;
            transform: rotate(0deg)
        `;
    };
    // Original focus motion: eyes follow username, hands cover eyes for password.
    let onUser = () => {
      eyeL.style.cssText = `
        left: 0.75em;
        top: 1.12em;  
      `;
      eyeR.style.cssText = `
        right: 0.75em;
        top: 1.12em;
      `;
      normalHandStyle();
    };
    let onPassword = () => {
      handL.style.cssText = `
            height: 6.56em;
            top: 3.87em;
            left: 11.75em;
            transform: rotate(-155deg);    
        `;
      handR.style.cssText = `
        height: 6.56em;
        top: 3.87em;
        right: 11.75em;
        transform: rotate(155deg);
      `;
      normalEyeStyle();
    };
    let onOutside = (e) => {
      let clickedElem = e.target;
      if (clickedElem != usernameRef && clickedElem != passwordRef) {
        normalEyeStyle();
        normalHandStyle();
      }
    };
    usernameRef.addEventListener('focus', onUser);
    passwordRef.addEventListener('focus', onPassword);
    document.addEventListener('click', onOutside);
    detach = () => {
      usernameRef.removeEventListener('focus', onUser);
      passwordRef.removeEventListener('focus', onPassword);
      document.removeEventListener('click', onOutside);
    };
  };
  window.unmountPandaLogin = () => detach();
})();
