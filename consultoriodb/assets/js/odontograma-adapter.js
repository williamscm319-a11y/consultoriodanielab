// Adaptador para integrar la librería Odontograma (Engine) con el formulario de pacientes
(function(){
  var engine = null;
  var canvas = null;
  var input = null;

  function init(){
    canvas = document.getElementById('odontograma-canvas-canvas');
    input = document.getElementById('odontograma-input');
    if(!canvas || !input) return;

    // Esperar a que las clases del motor estén cargadas (Constants, Settings, Renderer)
    var waitForLibs = function(retries){
      retries = typeof retries === 'number' ? retries : 50;
      if (typeof Constants !== 'undefined' && typeof Settings !== 'undefined' && typeof Renderer !== 'undefined') {
        engine = new Engine();
        engine.setCanvas(canvas);
        engine.init();
        afterEngineInit();
      } else if (retries > 0) {
        setTimeout(function(){ waitForLibs(retries - 1); }, 50);
      } else {
        console.error('odontograma adapter: dependencias del engine no cargadas (Constants/Settings/Renderer)');
      }
    };

    var afterEngineInit = function(){
      // mouse events
      canvas.addEventListener('mousedown', function(e){ engine.onMouseClick(e); });
      canvas.addEventListener('mousemove', function(e){ engine.onMouseMove(e); });
      window.addEventListener('keydown', function(e){ engine.onButtonClick(e); });

      // load existing data from hidden input if present (assuming JSON array of damages)
      if(input.value){
        try{
          var parsed = JSON.parse(input.value);
          // If parsed is an array of {tooth,damage,surface,note}
          if(Array.isArray(parsed)){
            var csv = [];
            parsed.forEach(function(d){ csv.push(d.tooth); csv.push(d.damage); csv.push(d.surface||0); csv.push(d.note||""); });
            engine.setDataSource(csv.join(','));
            engine.update();
          }
        }catch(e){ console.log('odontograma adapter: invalid JSON', e); }
      }

      // sync before submit
      var form = canvas.closest('form');
      if(form){
        form.addEventListener('submit', function(){
          var data = engine.getData();
          input.value = JSON.stringify(data);
        });
      }

      // reset button (existing)
      var resetBtn = document.getElementById('odontograma-reset');
      if(resetBtn){ resetBtn.addEventListener('click', function(){ engine.reset(); engine.update(); input.value = JSON.stringify([]); }); }

      // selector adult/child
      var sel = document.getElementById('odontograma-type');
      if(sel){ sel.addEventListener('change', function(){ if(sel.value === 'child') engine.changeView('1'); else engine.changeView('0'); }); }
    };

    waitForLibs(100);

  }

  document.addEventListener('DOMContentLoaded', init);

})();
