// assets/js/odontograma.js - Odontograma con overlays tipo cuadrado (estilo imagen de referencia)
(function(){
  const ADULT = [
    [18,17,16,15,14,13,12,11],
    [21,22,23,24,25,26,27,28],
    [48,47,46,45,44,43,42,41],
    [31,32,33,34,35,36,37,38]
  ];
  const CHILD = [
    [55,54,53,52,51],
    [61,62,63,64,65],
    [85,84,83,82,81],
    [71,72,73,74,75]
  ];

  // Estados y ciclo
  const STATES = ['healthy','caries','restored','absent','seal'];

  function createTooth(number){
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'tooth-box healthy';
    btn.dataset.tooth = number;
    btn.dataset.state = 'healthy';

    // inner frame (square) and overlays
    const frame = document.createElement('div'); frame.className = 'tooth-frame';
    const overlay = document.createElement('div'); overlay.className = 'tooth-overlay';
    const num = document.createElement('div'); num.className = 'tooth-number'; num.textContent = number;

    btn.appendChild(frame);
    btn.appendChild(overlay);
    btn.appendChild(num);

    // single click selects (visual), double click cycles state, right-click opens context menu
    btn.addEventListener('click', function(e){
      // select visual
      document.querySelectorAll('.tooth-box.selected').forEach(x=>x.classList.remove('selected'));
      btn.classList.add('selected');
    });
    btn.addEventListener('dblclick', function(e){ cycleState(btn); });
    btn.addEventListener('contextmenu', function(e){
      e.preventDefault(); openContextMenu(e.pageX, e.pageY, btn); return false;
    });
    // tooltip title
    btn.title = 'Estado: saludable';
    return btn;
  }

  function cycleState(el){
    const cur = el.dataset.state || 'healthy';
    const idx = STATES.indexOf(cur);
    const next = STATES[(idx + 1) % STATES.length];
    setState(el, next);
    save();
  }

  function setState(el, state){
    el.dataset.state = state;
    STATES.forEach(s => el.classList.remove(s));
    el.classList.add(state);
    const overlay = el.querySelector('.tooth-overlay');
    if(!overlay) return;
    overlay.innerHTML = '';
    overlay.className = 'tooth-overlay';
    // overlays: caries -> red ring, restored -> blue filled circle, absent -> red X, seal -> large blue S
    if(state === 'caries'){
      const ring = document.createElement('span'); ring.className = 'overlay-ring-red'; overlay.appendChild(ring);
    } else if(state === 'restored'){
      const dot = document.createElement('span'); dot.className = 'overlay-dot-blue'; overlay.appendChild(dot);
    } else if(state === 'absent'){
      const x = document.createElement('span'); x.className = 'overlay-x-red'; x.textContent = '✖'; overlay.appendChild(x);
    } else if(state === 'seal'){
      const s = document.createElement('span'); s.className = 'overlay-s-blue'; s.textContent = 'S'; overlay.appendChild(s);
    }
    // actualizar tooltip
    const labels = { healthy:'Saludable', caries:'Caries', restored:'Restaurado', absent:'Ausente', seal:'Sellado' };
    el.title = 'Estado: ' + (labels[state] || state);
  }

  function build(container, map){
    container.innerHTML = '';
    // top row (two arcs as columns)
    const top = document.createElement('div'); top.className = 'odont-arc';
    const left = document.createElement('div'); left.className = 'odont-row';
    map[0].forEach(n => left.appendChild(createTooth(n)));
    const right = document.createElement('div'); right.className = 'odont-row';
    map[1].forEach(n => right.appendChild(createTooth(n)));
    top.appendChild(left); top.appendChild(right);
    container.appendChild(top);

    const sep = document.createElement('div'); sep.className = 'odont-sep'; container.appendChild(sep);

    const bottom = document.createElement('div'); bottom.className = 'odont-arc';
    const bottomLeft = document.createElement('div'); bottomLeft.className = 'odont-row';
    map[2].forEach(n => bottomLeft.appendChild(createTooth(n)));
    const bottomRight = document.createElement('div'); bottomRight.className = 'odont-row';
    map[3].forEach(n => bottomRight.appendChild(createTooth(n)));
    bottom.appendChild(bottomLeft); bottom.appendChild(bottomRight);
    container.appendChild(bottom);

    loadExisting();
    save();
  }

  function save(){
    const container = document.getElementById('odontograma-canvas'); if(!container) return;
    const input = document.getElementById('odontograma-input'); if(!input) return;
    const data = {};
    container.querySelectorAll('.tooth-box').forEach(b => { data[b.dataset.tooth] = b.dataset.state; });
    input.value = JSON.stringify(data);
  }

  function loadExisting(){
    const input = document.getElementById('odontograma-input'); const container = document.getElementById('odontograma-canvas'); if(!input || !container) return;
    if(!input.value) return;
    try{
      const obj = JSON.parse(input.value);
      for(const k in obj){
        const btn = container.querySelector('.tooth-box[data-tooth="'+k+'"]');
        if(btn) setState(btn, obj[k]);
      }
    }catch(e){ /* ignore invalid JSON */ }
  }

  function resetAll(){
    const container = document.getElementById('odontograma-canvas'); if(!container) return;
    container.querySelectorAll('.tooth-box').forEach(b => setState(b,'healthy'));
    save();
  }

  // Context menu implementation (shared)
  let currentMenu = null;
  function openContextMenu(x,y,target){
    closeContextMenu();
    const menu = document.createElement('div'); menu.className = 'odont-context-menu';
    STATES.forEach(s => {
      const it = document.createElement('div'); it.className = 'odont-context-item'; it.textContent = s;
      it.addEventListener('click', function(){ setState(target, s); save(); closeContextMenu(); });
      menu.appendChild(it);
    });
    const clear = document.createElement('div'); clear.className = 'odont-context-item'; clear.textContent = 'Limpiar';
    clear.addEventListener('click', function(){ setState(target,'healthy'); save(); closeContextMenu(); });
    menu.appendChild(clear);
    document.body.appendChild(menu);
    menu.style.left = (x + 4) + 'px'; menu.style.top = (y + 4) + 'px';
    currentMenu = menu;
    // close on outside click
    setTimeout(()=> document.addEventListener('click', outsideClick), 10);
  }
  function closeContextMenu(){ if(currentMenu){ currentMenu.remove(); currentMenu = null; document.removeEventListener('click', outsideClick); } }
  function outsideClick(e){ if(currentMenu && !currentMenu.contains(e.target)) closeContextMenu(); }

  document.addEventListener('DOMContentLoaded', function(){
    const container = document.getElementById('odontograma-canvas'); if(!container) return;
    const sel = document.getElementById('odontograma-type'); const resetBtn = document.getElementById('odontograma-reset');
    function render(){ if(sel && sel.value === 'child') build(container, CHILD); else build(container, ADULT); }
    if(sel) sel.addEventListener('change', render);
    if(resetBtn) resetBtn.addEventListener('click', resetAll);
    render();
  });

})();