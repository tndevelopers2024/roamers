/* The "Complete your booking" form.
   complete-booking.php checks every answer. This file sends photos as soon as they are picked,
   puts the server's messages next to the right field, and keeps a draft on the customer's phone. */
(() => {
  'use strict';
  const form = document.getElementById('booking');
  const all = (sel, el = form) => [...el.querySelectorAll(sel)];
  const one = (sel, el = form) => el.querySelector(sel);
  const say = one('#say'), send = one('#send'), sendText = send.textContent;
  const lists = {
    payment: { box: one('#payments'), tpl: document.getElementById('tpl-payment'), add: one('#add-payment'), max: +form.dataset.payments },
    person: { box: one('#people'), tpl: document.getElementById('tpl-person'), add: one('#add-person'), max: +form.dataset.people },
  };
  const WHERE_IS_THE_ID = {
    'UPI': 'In Google Pay, PhonePe or Paytm, open this payment and copy the UPI transaction ID or UTR.',
    'Bank Transfer': 'The UTR or reference number, from your bank app or the bank\'s message.',
    'Card': 'The payment or reference number, from the receipt or the bank\'s message.',
    'Others': 'Any reference number on your receipt or message.',
  };
  const NO_INTERNET = 'We could not reach Roamers. Check your internet and try again. Everything you typed is still here.';

  // ---- values, by the last part of the field name: p[0][email] is "email"
  const inputs = (row, key) => all(`[name$="[${key}]"]`, row);
  const keys = row => [...new Set(all('[name]', row).map(e => e.name.match(/\[(\w+)\]$/)[1]))];
  const get = (row, key) => {
    const [e, ...rest] = inputs(row, key);
    if (e.type === 'radio') return ([e, ...rest].find(r => r.checked) || { value: '' }).value;
    return e.type === 'checkbox' ? e.checked : e.value.trim();
  };
  const set = (row, key, value) => inputs(row, key).forEach(e => {
    if (e.type === 'radio') e.checked = e.value === value;
    else if (e.type === 'checkbox') e.checked = !!value;
    else e.value = value;
  });
  // On a correction the ID number is already with us, so its box may stay empty
  const kept = (row, e) => !!e.dataset.kept && e.dataset.kept === get(row, 'id_type');

  // ---- rows
  let nextRow = 100; // only has to be unique, the server goes by the order on the page
  function addRow(kind) {
    const holder = document.createElement('div');
    holder.innerHTML = lists[kind].tpl.innerHTML.split('__i__').join(nextRow++);
    return lists[kind].box.appendChild(holder.firstElementChild);
  }

  function showPayment(row) {
    const method = get(row, 'method'), cash = method === 'Cash', txn = one('[data-f="txn_id"]', row);
    txn.hidden = one('input', txn).disabled = cash;
    one('.hint', txn).textContent = WHERE_IS_THE_ID[method] || WHERE_IS_THE_ID.UPI;
    one('[data-f="file"] .lbl', row).textContent = cash ? 'Receipt (optional)' : 'Payment screenshot or receipt';
  }

  function showPerson(row, i, people) {
    one('.who', row).textContent = get(row, 'name') || `Traveller ${i + 1}`;
    const whatsapp = one('[data-f="whatsapp"]', row);
    whatsapp.hidden = one('input', whatsapp).disabled = get(row, 'wa_same');
    const number = inputs(row, 'id_number')[0];
    number.inputMode = get(row, 'id_type') === 'Aadhaar Card' ? 'numeric' : 'text';
    number.placeholder = kept(row, number) ? number.dataset.ending : '';
    const copy = one('.copy', row);
    copy.hidden = i === 0;
    one('span', copy).textContent = get(people[0], 'name') || 'traveller 1';

    const left = all('.f:not([hidden]):not([data-optional])', row).filter(f => {
      const els = all('input:not([type=file]), select', f);
      return els[0].type === 'radio' ? !els.some(e => e.checked) : !els.every(e => e.value.trim() || kept(row, e));
    }).length;
    one('.left', row).textContent = left ? `${left} left to fill` : 'Filled in';
    row.classList.toggle('ready', !left);
  }

  function refresh() {
    const people = all('.person'), max = lists.person.max;
    all('.payment').forEach(showPayment);
    people.forEach(showPerson);
    for (const { box, add, max } of Object.values(lists)) add.hidden = box.children.length >= max;
    lists.payment.add.nextElementSibling.hidden = lists.payment.add.hidden;
    one('#count').textContent = max === 1 ? '' : people.length >= max ? `All ${max} travellers added.`
      : `${people.length} of ${max} added. You can submit now and send us the others later.`;
  }

  // ---- messages
  function showError(f, text) {
    one('.err', f).textContent = text;
    one('.err', f).hidden = false;
    f.classList.add('bad');
    all('input, select', f).forEach(e => e.setAttribute('aria-invalid', 'true'));
  }
  function clearError(f) {
    one('.err', f).hidden = true;
    f.classList.remove('bad');
    all('[aria-invalid]', f).forEach(e => e.removeAttribute('aria-invalid'));
  }
  function tell(text, bad = false) {
    say.textContent = text;
    say.classList.toggle('bad', bad);
  }
  function goTo(el, block = 'center') {
    el.scrollIntoView({ block });
    const first = one('input:not([type=hidden]):not(:disabled), select', el);
    if (first) first.focus({ preventScroll: true });
  }

  /** Once the form is sent, the same link shows where the booking stands. Start at its top, not where the button was. */
  function showStatus() {
    history.scrollRestoration = 'manual';
    scrollTo({ top: 0, behavior: 'instant' });
    location.reload();
  }

  // ---- photos and PDFs
  const underway = new Set();

  function showFile(box, state, title, note = '') {
    box.dataset.state = state;
    one('.about b', box).textContent = title;
    one('.about small', box).textContent = note;
  }
  function showAttached(box, title) {
    const has = one('input[type=hidden]', box).value !== '';
    showFile(box, has ? 'done' : 'empty', has ? title : 'Add photo or PDF', has ? 'Tap to replace it' : '');
  }
  function preview(box, blob) {
    const thumb = one('.thumb', box);
    box.icon = box.icon || thumb.innerHTML;
    if (box.url) URL.revokeObjectURL(box.url);
    box.url = blob && blob.type.startsWith('image/') ? URL.createObjectURL(blob) : '';
    if (box.url) {
      const img = new Image();
      img.decoding = 'sync'; // no blank flash while a big photo is drawn
      img.onerror = () => { thumb.innerHTML = box.icon; };
      img.src = box.url;
      thumb.innerHTML = '';
      thumb.append(img);
    } else if (blob && blob.type === 'application/pdf') thumb.textContent = 'PDF';
    else thumb.innerHTML = box.icon;
  }

  /** Phone photos are 3 to 12 MB. A 2400 px copy stays readable and uploads in seconds. It also opens iPhone HEIC photos. */
  async function shrink(file) {
    const plain = /^image\/(jpeg|png|webp)$/.test(file.type);
    if (file.type === 'application/pdf' || (plain && file.size < 600 * 1024)) return file;
    const url = URL.createObjectURL(file), img = new Image();
    try {
      img.src = url;
      await img.decode();
      const scale = Math.min(1, 2400 / Math.max(img.naturalWidth, img.naturalHeight));
      const c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * scale);
      c.height = Math.round(img.naturalHeight * scale);
      const g = c.getContext('2d');
      g.fillStyle = '#fff';
      g.fillRect(0, 0, c.width, c.height);
      g.drawImage(img, 0, 0, c.width, c.height);
      const small = await new Promise(done => c.toBlob(done, 'image/jpeg', 0.85));
      return small && (!plain || small.size < file.size) ? small : file;
    } catch (e) {
      return file; // not a picture this phone can open: the server says what to do
    } finally {
      URL.revokeObjectURL(url);
    }
  }

  const upload = (blob, replace, progress) => new Promise((done, failed) => {
    const x = new XMLHttpRequest(), data = new FormData();
    data.append('do', 'upload');
    data.append('replace', replace);
    data.append('file', blob, 'upload');
    x.open('POST', location.href);
    x.setRequestHeader('Accept', 'application/json');
    x.responseType = 'json';
    x.timeout = 180000;
    x.upload.onprogress = e => progress(Math.round(e.loaded / e.total * 100));
    x.onload = () => done(x.response || {});
    x.onerror = x.ontimeout = failed;
    x.send(data);
  });

  async function attach(box, file) {
    const turn = box.turn = (box.turn || 0) + 1, stored = one('input[type=hidden]', box);
    const progress = n => {
      if (box.turn !== turn) return;
      one('.pick', box).style.setProperty('--sent', n + '%');
      showFile(box, 'busy', n < 100 ? `Sending, ${n}%` : 'Almost done');
    };
    clearError(box);
    progress(0);
    const blob = await shrink(file);
    if (box.turn !== turn) return; // another file was picked meanwhile
    preview(box, blob);
    let answer;
    try {
      answer = blob.size > +form.dataset.maxFile
        ? { error: form.dataset.tooLarge }
        : await upload(blob, stored.value, progress);
    } catch (e) {
      if (box.turn !== turn) return;
      box.retry = () => track(attach(box, file));
      showFile(box, 'fail', 'Not sent', 'Check your internet, then tap to try again');
      return;
    }
    if (box.turn !== turn) return;
    if (answer.closed) return showStatus();
    if (answer.file) {
      stored.value = answer.file;
      showAttached(box, blob.type === 'application/pdf' ? 'PDF added' : 'Photo added');
    } else {
      if (!stored.value) preview(box, null);
      showAttached(box, 'Your earlier file is still added');
      showError(box, answer.error || 'This file could not be added. Try again, or add a screenshot of it.');
    }
    refresh();
    saveDraft();
  }
  function track(job) {
    const ended = job.catch(() => {}).then(() => underway.delete(ended));
    underway.add(ended);
  }

  // ---- draft, kept only on this phone. ID numbers are never stored.
  const draftKey = 'roamers-booking-' + form.dataset.ref;
  let changed = false, timer;

  function saveDraft() {
    clearTimeout(timer);
    if (!changed) return;
    const read = kind => all('.' + kind).map(row =>
      Object.fromEntries(keys(row).filter(k => k !== 'id_number').map(k => [k, get(row, k)])));
    try {
      localStorage.setItem(draftKey, JSON.stringify({ version: form.dataset.version, at: Date.now(), payment: read('payment'), person: read('person') }));
    } catch (e) { /* private browsing or a full phone: the form still works */ }
  }
  function dropDraft() {
    changed = false;
    clearTimeout(timer);
    try { localStorage.removeItem(draftKey); } catch (e) { /* nothing was stored */ }
  }
  function loadDraft() {
    let draft = null;
    try { draft = JSON.parse(localStorage.getItem(draftKey)); } catch (e) { /* no draft */ }
    if (!draft) return;
    // Unsent photos are deleted on the server after 14 days, and a correction starts from what was sent
    if (draft.version !== form.dataset.version || Date.now() - draft.at > 14 * 864e5) return dropDraft();
    for (const kind of Object.keys(lists)) {
      const old = all('.' + kind);
      for (const values of draft[kind]) {
        let row = values.was && old.find(r => get(r, 'was') === values.was);
        if (row) lists[kind].box.append(old.splice(old.indexOf(row), 1)[0]);
        else row = addRow(kind);
        Object.entries(values).forEach(([k, v]) => set(row, k, v));
        all('.file', row).forEach(box => showAttached(box, 'Added earlier'));
      }
      old.forEach(row => row.remove());
    }
    one('#draft').hidden = false;
    changed = true;
  }

  // ---- what the customer does
  form.addEventListener('input', e => {
    if (e.target.type === 'file') return;
    const f = e.target.closest('.f');
    if (f) clearError(f);
    changed = true;
    refresh();
    clearTimeout(timer);
    timer = setTimeout(saveDraft, 400);
  });

  form.addEventListener('change', e => {
    if (e.target.type !== 'file' || !e.target.files.length) return;
    changed = true;
    track(attach(e.target.closest('.file'), e.target.files[0]));
    e.target.value = ''; // so the same file can be picked again
  });

  form.addEventListener('click', e => {
    const box = e.target.closest('.file[data-state="fail"]');
    if (box) {
      e.preventDefault();
      return box.retry();
    }
    const button = e.target.closest('button'), row = e.target.closest('.payment, .person');
    if (!button) return;

    if (button === lists.payment.add) {
      const added = addRow('payment');
      refresh();
      goTo(added);
    } else if (button === lists.person.add) {
      all('.person.ready').forEach(p => { p.open = false; });
      const added = addRow('person');
      refresh();
      goTo(one('[data-f="name"]', added));
    } else if (button.matches('.remove')) {
      const typed = all('input:not([type=radio]):not([type=checkbox])', row).some(i => i.value !== i.defaultValue || (i.type === 'hidden' && i.value));
      if (typed && !confirm('Remove this and everything you filled in for it?')) return;
      row.remove();
    } else if (button.matches('.copy')) {
      const first = one('.person');
      for (const k of ['phone', 'wa_same', 'whatsapp', 'email', 'coming_from', 'address', 'emergency_name', 'emergency_relation', 'emergency_phone']) {
        const value = get(first, k);
        if (value !== '') set(row, k, value);
      }
      all('.bad', row).forEach(clearError);
      button.textContent = 'Copied. Change anything that is different.';
      button.disabled = true;
      button.append(document.createElement('span'));
    } else if (button.closest('#draft')) {
      if (!confirm('Clear everything you typed and start again?')) return;
      dropDraft();
      return location.reload();
    } else return;
    changed = true;
    refresh();
    saveDraft();
  });

  // Enter goes to the next box, as the phone keyboard promises. Only the button submits.
  form.addEventListener('keydown', e => {
    if (e.key !== 'Enter' || !e.target.matches('input') || e.target.type === 'file') return;
    e.preventDefault();
    const boxes = all('input:not([type=hidden]):not(:disabled), select').filter(b => b.offsetParent);
    const next = boxes[boxes.indexOf(e.target) + 1];
    if (next) next.focus();
  });

  addEventListener('online', () => all('.file[data-state="fail"]').forEach(box => box.retry()));
  addEventListener('pagehide', saveDraft);

  let submitting = false;
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (submitting) return;
    submitting = send.disabled = true;
    send.textContent = 'Submitting…';
    if (underway.size) {
      tell('Waiting for your photos to finish sending.');
      while (underway.size) await Promise.all(underway);
    }
    tell('');
    try {
      await submit();
    } catch (e) {
      tell(NO_INTERNET, true);
    }
    submitting = send.disabled = false;
    send.textContent = sendText;
  });

  async function submit() {
    const unsent = one('.file[data-state="fail"]');
    if (unsent) {
      tell('One of your photos was not sent. Tap it to try again, then submit.', true);
      return goTo(unsent);
    }
    const data = new FormData(form);
    data.append('do', 'submit');
    const reply = await fetch(location.href, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
    const text = await reply.text();
    let answer = {};
    try { answer = JSON.parse(text); } catch (e) { if (reply.status === 429) answer.error = text; }

    if (answer.ok || answer.closed) {
      dropDraft();
      showStatus();
      return new Promise(() => {}); // the button stays off until the page changes
    }
    if (!answer.errors) {
      return tell(answer.error || 'Something went wrong on our side. Try again in a minute, or message us on WhatsApp.', true);
    }
    all('.bad').forEach(clearError);
    const rows = { pay: all('.payment'), p: all('.person') };
    for (const [key, message] of Object.entries(answer.errors)) {
      const [list, i, name] = key.split('.');
      const f = one(`[data-f="${name || list}"]`, name ? rows[list][i] : form);
      if (f.matches('.file')) { // the server no longer has it
        one('input[type=hidden]', f).value = '';
        preview(f, null);
        showAttached(f);
      }
      const person = f.closest('details');
      if (person) person.open = true;
      showError(f, message);
    }
    refresh();
    const n = Object.keys(answer.errors).length;
    tell(n === 1 ? 'One answer needs a look. It is marked in red above.' : `${n} answers need a look. They are marked in red above.`, true);
    goTo(one('.bad'));
  }

  loadDraft();
  refresh();
})();
