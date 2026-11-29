/* Cader — invulformulier voor de respondent. Geen framework, geen build-stap. */
(() => {
  'use strict';

  const C = window.CADER;
  const v = C.v;
  const a = {
    controle: C.antwoorden.controle || null,
    kader: Object.assign({}, C.antwoorden.kader),
    scope: Object.assign({}, C.antwoorden.scope),
    overig: C.antwoorden.overig || '',
  };

  const $ = (sel, el = document) => el.querySelector(sel);
  const h = (tag, attrs = {}, ...kids) => {
    const el = document.createElement(tag);
    for (const [k, val] of Object.entries(attrs)) {
      if (k === 'class') el.className = val;
      else if (k.startsWith('on')) el.addEventListener(k.slice(2), val);
      else if (val !== false && val != null) el.setAttribute(k, val === true ? '' : val);
    }
    for (const kid of kids.flat()) if (kid != null) el.append(kid);
    return el;
  };

  const gevolg = () => {
    const k = v.controle.keuzes.find((x) => x.id === (a.controle && a.controle.keuze));
    return k ? k.gevolg : null;
  };
  const stopt = () => gevolg() === 'stop_met_toelichting';

  // ---------- Stappen ----------
  // Elke stap: { id, titel, bouw(), open() → aantal onbeantwoord }
  const stappen = [];

  stappen.push({
    id: 'welkom',
    titel: 'Welkom',
    bouw: () => h('section', {},
      h('h1', {}, `Hoi ${C.naam}`),
      h('p', {}, `Fijn dat je meedenkt over: `, h('b', {}, v.titel), '.'),
      v.intro ? h('p', {}, v.intro) : null,
      h('p', {}, 'Bij elk onderdeel kies je of het ', h('b', {}, 'nu'), ' nodig is, ', h('b', {}, 'later'), ' kan, of ', h('b', {}, 'niet'), ' in deze app hoort. Twijfel je? Kies dan Later.'),
      h('p', { class: 'zacht' }, 'Je antwoorden worden steeds vanzelf bewaard. Je kunt stoppen wanneer je wilt en later verder via dezelfde link. Pas als je op Insturen drukt, is het klaar.'),
      h('p', { class: 'privacy' }, `Je antwoorden zijn met jouw naam zichtbaar voor de consultant die deze vragenlijst uitzet. Ze worden alleen gebruikt om te bepalen wat er in de app komt. Jij denkt mee, de beslisser beslist.`),
    ),
    open: () => 0,
  });

  stappen.push({
    id: 'controle',
    titel: 'De omschrijving',
    bouw: () => {
      const keuzeRij = h('div', { class: 'keuze-rij', role: 'group', 'aria-label': v.controle.vraag });
      const toelWrap = h('div', { class: 'veld', style: 'margin-top:1rem' });
      const teken = () => {
        keuzeRij.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(a.controle && a.controle.keuze === b.dataset.id)));
        const k = v.controle.keuzes.find((x) => x.id === (a.controle && a.controle.keuze));
        toelWrap.replaceChildren();
        if (k && k.gevolg !== 'door') {
          const ta = h('textarea', { id: 'toelichting', oninput: (e) => { a.controle.toelichting = e.target.value; bewaarStraks(); tekenNavigatie(); } });
          ta.value = a.controle.toelichting || '';
          toelWrap.append(h('label', { for: 'toelichting' }, k.toelichting), ta);
        }
        tekenNavigatie();
        tekenVoortgang();
      };
      v.controle.keuzes.forEach((k) => keuzeRij.append(h('button', {
        type: 'button', class: 'keuze-knop', 'data-id': k.id,
        onclick: () => { a.controle = { keuze: k.id, toelichting: (a.controle && a.controle.toelichting) || '' }; teken(); bewaarStraks(); },
      }, k.tekst)));
      const sec = h('section', {},
        h('h1', {}, v.controle.vraag),
        h('p', { class: 'zin' }, v.zin),
        keuzeRij, toelWrap);
      teken();
      return sec;
    },
    open: () => {
      if (!a.controle) return 1;
      return gevolg() !== 'door' && !(a.controle.toelichting || '').trim() ? 1 : 0;
    },
  });

  stappen.push({
    id: 'kader',
    titel: 'Over de organisatie',
    alleenAlsDoor: true,
    bouw: () => h('section', {},
      h('h1', {}, 'Over de organisatie'),
      h('p', { class: 'zacht' }, 'Kies bij elke vraag wat het beste past.'),
      v.kader.map((vraag) => h('div', { class: 'vraag', 'data-vraag': vraag.id },
        h('p', {}, vraag.vraag),
        h('div', { class: 'radio-lijst' }, vraag.opties.map((o) => h('label', {},
          h('input', {
            type: 'radio', name: vraag.id, value: o.id, checked: a.kader[vraag.id] === o.id,
            onchange: () => { a.kader[vraag.id] = o.id; bewaarStraks(); tekenVoortgang(); },
          }),
          o.tekst)))))),
    open: () => v.kader.filter((q) => !a.kader[q.id]).length,
  });

  v.categorieen.forEach((cat) => stappen.push({
    id: 'cat-' + cat.id,
    titel: cat.titel,
    alleenAlsDoor: true,
    bouw: () => h('section', {},
      h('h1', {}, cat.titel),
      cat.uitleg ? h('p', {}, cat.uitleg) : null,
      h('div', { class: 'uitleg-keuzes' }, v.keuzes.map((k) => h('div', { class: k.id }, h('b', {}, k.tekst), k.uitleg || ''))),
      cat.opties.map((o) => {
        const knoppen = h('div', { class: 'nln', role: 'group', 'aria-label': o.tekst });
        const teken = () => knoppen.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(a.scope[o.id] === b.dataset.w)));
        v.keuzes.forEach((k) => knoppen.append(h('button', {
          type: 'button', 'data-w': k.id,
          onclick: (e) => { a.scope[o.id] = k.id; teken(); e.target.closest('.optie').classList.remove('open-markering'); bewaarStraks(); tekenVoortgang(); },
        }, k.tekst)));
        teken();
        return h('div', { class: 'optie', 'data-optie': o.id }, h('p', {}, o.tekst), knoppen);
      })),
    open: () => cat.opties.filter((o) => !a.scope[o.id]).length,
  }));

  stappen.push({
    id: 'afronden',
    titel: 'Afronden',
    bouw: () => {
      const sec = h('section', {}, h('h1', {}, stopt() ? 'Bedankt' : 'Afronden'));
      if (stopt()) {
        sec.append(h('p', {}, 'Dank je wel. Omdat de omschrijving voor jou niet klopt, stopt de vragenlijst hier. Stuur je antwoord in, dan kijkt de consultant ernaar.'));
        return sec;
      }
      if (v.slot) {
        const ta = h('textarea', { id: 'overig', oninput: (e) => { a.overig = e.target.value; bewaarStraks(); } });
        ta.value = a.overig;
        sec.append(h('div', { class: 'veld' },
          h('label', { for: 'overig' }, v.slot.vraag, h('span', { class: 'zacht', style: 'font-weight:400' }, ' (optioneel)')),
          v.slot.uitleg ? h('div', { class: 'hint', style: 'margin:0 0 .4rem' }, v.slot.uitleg) : null,
          ta));
      }
      const open = stappen.filter((s) => zichtbaar(s) && s.id !== 'afronden' && s.open() > 0);
      if (open.length) {
        sec.append(h('div', { class: 'melding fout' },
          h('b', {}, 'Nog niet alles is ingevuld:'),
          h('ul', {}, open.map((s) => h('li', {}, h('a', { href: '#', onclick: (e) => { e.preventDefault(); ga(stappen.indexOf(s), true); } }, s.titel), ` — nog ${s.open()} open`)))));
      } else {
        sec.append(h('p', {}, 'Alles is ingevuld. Druk op Insturen om je antwoorden definitief te maken. Daarna kun je niets meer wijzigen.'));
      }
      return sec;
    },
    open: () => 0,
  });

  const zichtbaar = (s) => !(s.alleenAlsDoor && stopt());

  // ---------- Navigatie ----------
  let huidig = 0;
  const stappenEl = $('#stappen');
  const vorige = $('#vorige');
  const volgende = $('#volgende');

  function zichtbareIndexen() {
    return stappen.map((s, i) => (zichtbaar(s) ? i : -1)).filter((i) => i >= 0);
  }

  function ga(i, markeerOpen = false) {
    huidig = i;
    stappenEl.replaceChildren(h('div', { class: 'stap actief' }, stappen[i].bouw()));
    if (markeerOpen) markeer();
    tekenNavigatie();
    tekenVoortgang();
    window.scrollTo({ top: 0, behavior: 'smooth' });
    bewaarNu();
  }

  function markeer() {
    stappenEl.querySelectorAll('.optie').forEach((el) => { if (!a.scope[el.dataset.optie]) el.classList.add('open-markering'); });
  }

  function tekenNavigatie() {
    const lijst = zichtbareIndexen();
    const pos = lijst.indexOf(huidig);
    vorige.style.visibility = pos > 0 ? 'visible' : 'hidden';
    const laatste = pos === lijst.length - 1;
    volgende.textContent = huidig === 0 ? 'Beginnen' : laatste ? 'Insturen' : 'Volgende';
    volgende.classList.toggle('accent', laatste);
    volgende.disabled = huidig === 1 && stappen[1].open() > 0;
  }

  function tekenVoortgang() {
    const nav = $('#voortgang');
    nav.replaceChildren();
    zichtbareIndexen().forEach((i) => {
      if (i === 0) return;
      const s = stappen[i];
      const magHeen = !!a.controle;
      nav.append(h('button', {
        type: 'button', title: s.titel, 'aria-label': s.titel,
        class: (i === huidig ? 'hier ' : '') + (s.open() === 0 && s.id !== 'afronden' && (i !== 1 || a.controle) ? 'klaar' : ''),
        disabled: !magHeen && i > 1,
        onclick: () => ga(i),
      }));
    });
  }

  vorige.addEventListener('click', () => {
    const lijst = zichtbareIndexen();
    ga(lijst[Math.max(0, lijst.indexOf(huidig) - 1)]);
  });
  volgende.addEventListener('click', () => {
    const lijst = zichtbareIndexen();
    const pos = lijst.indexOf(huidig);
    if (pos === lijst.length - 1) return insturen();
    // Op een categoriepagina met open opties: eerst markeren, tweede klik gaat toch door.
    const s = stappen[huidig];
    if (s.id.startsWith('cat-') && s.open() > 0 && !stappenEl.querySelector('.open-markering')) {
      markeer();
      zetStatus(`Nog ${s.open()} open op deze pagina. Klik nogmaals op Volgende om toch door te gaan.`);
      stappenEl.querySelector('.open-markering').scrollIntoView({ behavior: 'smooth', block: 'center' });
      return;
    }
    ga(lijst[pos + 1]);
  });

  // ---------- Opslaan ----------
  let timer = null;
  let bezig = Promise.resolve();
  const zetStatus = (t) => { $('#status').textContent = t; };

  function bewaarStraks() {
    clearTimeout(timer);
    zetStatus('Wijzigingen…');
    timer = setTimeout(bewaarNu, 700);
  }

  function post(url) {
    return fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', [C.csrf.header]: C.csrf.hash },
      body: JSON.stringify({ antwoorden: a }),
      credentials: 'same-origin',
    }).then(async (r) => {
      const data = await r.json().catch(() => ({}));
      if (data.ingestuurd && !data.ok) { location.reload(); }
      if (!r.ok && !data.melding) throw new Error('HTTP ' + r.status);
      return data;
    });
  }

  function bewaarNu() {
    clearTimeout(timer);
    timer = null;
    if (C.voorbeeld) { zetStatus('Voorbeeld: niet opgeslagen'); return bezig; }
    bezig = bezig.then(() => post(C.opslaan))
      .then((d) => zetStatus(d.ok ? `Bewaard om ${d.opgeslagen}` : (d.melding || 'Niet bewaard')))
      .catch(() => zetStatus('Niet bewaard — controleer je verbinding'));
    return bezig;
  }

  async function insturen() {
    if (C.voorbeeld) { zetStatus('Voorbeeld: insturen staat uit'); return; }
    if (!stopt() && !confirm('Je antwoorden insturen? Daarna kun je ze niet meer wijzigen.')) return;
    volgende.disabled = true;
    clearTimeout(timer);
    timer = null;
    try {
      await bezig;
      const d = await post(C.insturen);
      if (d.ok) { location.reload(); return; }
      zetStatus(d.melding || 'Er ontbreekt nog iets.');
      ga(stappen.length - 1);
    } catch {
      zetStatus('Insturen lukte niet — controleer je verbinding en probeer opnieuw');
    } finally {
      volgende.disabled = false;
    }
  }

  window.addEventListener('beforeunload', (e) => {
    if (timer) { bewaarNu(); e.preventDefault(); }
  });

  // ---------- Start: verder waar je was ----------
  let start = 0;
  if (a.controle) {
    const eerste = zichtbareIndexen().find((i) => i > 0 && stappen[i].open() > 0);
    start = eerste !== undefined ? eerste : stappen.length - 1;
  }
  huidig = start;
  stappenEl.replaceChildren(h('div', { class: 'stap actief' }, stappen[start].bouw()));
  tekenNavigatie();
  tekenVoortgang();
  zetStatus(C.voorbeeld ? 'Voorbeeld' : (a.controle ? 'Welkom terug' : ''));
})();
