@php($assistantArabic = app()->isLocale('ar'))
<style>
  .studio-assistant-launcher{position:fixed;inset-inline-end:24px;bottom:24px;z-index:1050;width:60px;height:60px;border:0;border-radius:50%;background:#583522;color:#fffcf8;box-shadow:0 8px 26px #34241e33;font-size:26px;cursor:pointer}
  .studio-assistant-launcher:hover{background:#79513b;transform:translateY(-2px)}
  .studio-assistant-panel{position:fixed;inset-inline-end:24px;bottom:96px;z-index:1050;display:flex;flex-direction:column;width:min(380px,calc(100vw - 32px));height:min(560px,calc(100vh - 128px));overflow:hidden;background:#fffcf8;border:1px solid #dfd0bf;border-radius:18px;box-shadow:0 18px 55px #34241e33;color:#34241e;font:14px/1.5 'DM Sans',sans-serif}
  .studio-assistant-panel[hidden]{display:none}
  .studio-assistant-header{display:flex;align-items:center;justify-content:space-between;padding:15px 17px;background:#c9def6;border-bottom:1px solid #dfd0bf}
  .studio-assistant-title{margin:0;color:#583522;font:600 19px/1.2 'Playfair Display',Georgia,serif}
  .studio-assistant-caption{margin:4px 0 0;color:#6e5b4f;font-size:12px}
  .studio-assistant-close{border:0;background:transparent;color:#583522;font-size:25px;line-height:1;cursor:pointer}
  .studio-assistant-messages{display:flex;flex:1;flex-direction:column;gap:10px;overflow:auto;padding:14px}
  .studio-assistant-message{max-width:92%;padding:10px 12px;border-radius:13px;white-space:pre-wrap;overflow-wrap:anywhere}
  .studio-assistant-message--assistant{align-self:flex-start;background:#f0e5d7}
  .studio-assistant-message--user{align-self:flex-end;background:#583522;color:#fffcf8}
  .studio-assistant-chips{display:flex;flex-wrap:wrap;gap:7px;padding:0 14px 12px}
  .studio-assistant-chip{border:1px solid #c9def6;border-radius:16px;padding:6px 9px;background:#f7fbff;color:#583522;font:500 11px/1.35 'DM Sans',sans-serif;cursor:pointer}
  .studio-assistant-chip:hover{background:#e8f2fc;border-color:#583522}
  .studio-assistant-form{display:flex;gap:8px;padding:12px;border-top:1px solid #dfd0bf;background:#fff}
  .studio-assistant-input{min-width:0;flex:1;border:1px solid #d5c6b8;border-radius:20px;padding:9px 13px;color:#34241e;font:inherit}
  .studio-assistant-input:focus{outline:2px solid #c9def6;border-color:#583522}
  .studio-assistant-send{border:0;border-radius:20px;padding:8px 14px;background:#583522;color:#fffcf8;font-weight:700;cursor:pointer}
  .studio-assistant-send:disabled{opacity:.6;cursor:wait}
  @media(max-width:480px){.studio-assistant-launcher{inset-inline-end:16px;bottom:16px}.studio-assistant-panel{inset-inline-end:12px;bottom:88px;width:calc(100vw - 24px);height:min(560px,calc(100vh - 108px))}}
</style>

<button id="studio-assistant-launcher" class="studio-assistant-launcher" type="button" aria-label="{{ $assistantArabic ? 'افتحي مساعد الاستوديو' : 'Open Mini Studio Assistant' }}" aria-expanded="false" aria-controls="studio-assistant-panel">✦</button>
<section id="studio-assistant-panel" class="studio-assistant-panel" dir="{{ $assistantArabic ? 'rtl' : 'ltr' }}" lang="{{ $assistantArabic ? 'ar' : 'en' }}" aria-label="{{ $assistantArabic ? 'مساعد أتيليه فريم' : 'Atelier Frame assistant' }}" hidden>
  <header class="studio-assistant-header">
    <div>
      <h2 class="studio-assistant-title">{{ $assistantArabic ? 'مساعد أتيليه فريم' : 'Mini Studio Assistant' }}</h2>
      <p class="studio-assistant-caption">{{ $assistantArabic ? 'اسألي عن الباقات والحجز والدفع' : 'Ask about packages, booking, and payment' }}</p>
    </div>
    <button id="studio-assistant-close" class="studio-assistant-close" type="button" aria-label="{{ $assistantArabic ? 'إغلاق المحادثة' : 'Close chat' }}">×</button>
  </header>
  <div id="studio-assistant-messages" class="studio-assistant-messages" role="log" aria-live="polite">
    <div class="studio-assistant-message studio-assistant-message--assistant">{{ $assistantArabic ? 'مرحبًا! كيف يمكنني مساعدتك في جلسة التصوير؟' : 'Hello! How can I help with your photography session?' }}</div>
  </div>
  <div class="studio-assistant-chips" aria-label="{{ $assistantArabic ? 'أسئلة مقترحة' : 'Suggested questions' }}">
    @if($assistantArabic)
      <button class="studio-assistant-chip" type="button">ما الباقات المتاحة؟</button>
      <button class="studio-assistant-chip" type="button">كم سعر جلسة ٤ أو ٦ ساعات؟</button>
      <button class="studio-assistant-chip" type="button">من هم المصورون؟</button>
      <button class="studio-assistant-chip" type="button">كيف أحجز وأدفع؟</button>
    @else
      <button class="studio-assistant-chip" type="button">What packages do you offer?</button>
      <button class="studio-assistant-chip" type="button">How much is a 4-hour or 6-hour session?</button>
      <button class="studio-assistant-chip" type="button">Who are your photographers?</button>
      <button class="studio-assistant-chip" type="button">How do I book and pay?</button>
    @endif
  </div>
  <form id="studio-assistant-form" class="studio-assistant-form">
    <input id="studio-assistant-input" class="studio-assistant-input" type="text" maxlength="600" autocomplete="off" required placeholder="{{ $assistantArabic ? 'اكتبي سؤالك هنا…' : 'Type your question…' }}" aria-label="{{ $assistantArabic ? 'اكتبي سؤالك' : 'Type your question' }}">
    <button id="studio-assistant-send" class="studio-assistant-send" type="submit">{{ $assistantArabic ? 'إرسال' : 'Send' }}</button>
  </form>
</section>

<script>
(() => {
  const launcher = document.getElementById('studio-assistant-launcher');
  const panel = document.getElementById('studio-assistant-panel');
  const close = document.getElementById('studio-assistant-close');
  const form = document.getElementById('studio-assistant-form');
  const input = document.getElementById('studio-assistant-input');
  const send = document.getElementById('studio-assistant-send');
  const messages = document.getElementById('studio-assistant-messages');
  const isArabic = @json($assistantArabic);
  const locale = @json($assistantArabic ? 'ar' : 'en');

  const togglePanel = (open) => {
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', String(open));
    if (open) input.focus();
  };
  const addMessage = (text, type) => {
    const message = document.createElement('div');
    message.className = `studio-assistant-message studio-assistant-message--${type}`;
    message.textContent = text;
    messages.appendChild(message);
    messages.scrollTop = messages.scrollHeight;
    return message;
  };

  launcher.addEventListener('click', () => togglePanel(panel.hidden));
  close.addEventListener('click', () => togglePanel(false));
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !panel.hidden) togglePanel(false);
  });
  document.querySelectorAll('.studio-assistant-chip').forEach((chip) => {
    chip.addEventListener('click', () => {
      input.value = chip.textContent.trim();
      form.requestSubmit();
    });
  });
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const question = input.value.trim();
    if (!question) return;
    addMessage(question, 'user');
    input.value = '';
    send.disabled = true;
    const pending = addMessage(isArabic ? 'جارٍ التفكير…' : 'Thinking…', 'assistant');
    try {
      const response = await fetch('/api/assistant/ask', {
        method: 'POST',
        headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
        body: JSON.stringify({question, locale}),
      });
      const data = await response.json();
      if (!response.ok || typeof data.answer !== 'string') throw new Error('Assistant request failed');
      pending.textContent = data.answer;
    } catch (error) {
      pending.textContent = isArabic
        ? 'تعذر إرسال السؤال الآن. يرجى المحاولة مجددًا.'
        : 'I could not send that just now. Please try again.';
    } finally {
      send.disabled = false;
      input.focus();
      messages.scrollTop = messages.scrollHeight;
    }
  });
})();
</script>
