import{t as e}from"./app-vendor-dompurify-CUBQgpLp.js";import{i as t,t as n}from"./app-postCrypto-C1YRypVC.js";import{t as r}from"./app-renderBody-ghf13kOc.js";import{c as i}from"./app-i18n-Benrk9OA.js";function a(a,o){let s=a.target.closest(`[data-crypt-payload]`);if(!s)return!1;a.stopPropagation();let c=s.dataset.cryptPayload??``,l=t(c),u=document.createElement(`form`);return u.className=`hz-decrypt-form flex flex-col gap-2 my-1`,u.innerHTML=`
    <span class="text-muted text-xs">🔒 ${e.sanitize(l||i(`editor.decrypt_passphrase`))}</span>
    <div class="flex items-center gap-2">
      <input type="password" placeholder="${i(`editor.decrypt_passphrase`)}" autofocus
        class="hz-decrypt-input flex-1 bg-surface border border-rim rounded px-2 py-1 text-sm text-txt outline-none focus:border-rim-strong" />
      <button type="submit"
        class="px-3 py-1 rounded bg-accent text-accent-fg text-xs font-semibold hover:opacity-90 whitespace-nowrap">
        ${i(`editor.decrypt_btn`)}
      </button>
      <button type="button" class="hz-decrypt-cancel px-2 py-1 rounded text-muted hover:text-txt text-xs">
        ${i(`ui.cancel_btn`)}
      </button>
    </div>
    <span class="hz-decrypt-error text-xs text-danger-txt hidden"></span>
  `,s.replaceWith(u),u.querySelector(`.hz-decrypt-input`)?.focus(),u.querySelector(`.hz-decrypt-cancel`)?.addEventListener(`click`,()=>{u.replaceWith(s)}),u.addEventListener(`submit`,async t=>{t.preventDefault();let a=u.querySelector(`.hz-decrypt-input`)?.value??``,s=u.querySelector(`button[type=submit]`),l=u.querySelector(`.hz-decrypt-error`);if(a){s&&(s.textContent=i(`editor.decrypt_decrypting`),s.disabled=!0);try{let t=await n(c,a);if(o)return o(t);let i=e.sanitize(r(t)),s=document.createElement(`div`);s.innerHTML=i,u.replaceWith(s)}catch(e){l&&(l.textContent=e instanceof Error?e.message:i(`editor.decrypt_failed`),l.classList.remove(`hidden`)),s&&(s.textContent=i(`editor.decrypt_btn`),s.disabled=!1)}}}),!0}export{a as t};