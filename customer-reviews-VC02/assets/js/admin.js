(function(){

  function onReady(fn){

    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn();

  }



  onReady(function(){

    var selectBtn = document.getElementById('crp_select_logo');

    var removeBtn = document.getElementById('crp_remove_logo');

    var inputId = document.getElementById('crp_company_logo_id');

    var preview = document.getElementById('crp_company_logo_preview');



    if(!selectBtn || !inputId) return;



    var frame;

    selectBtn.addEventListener('click', function(e){

      e.preventDefault();

      if(frame){ frame.open(); return; }

      frame = wp.media({

        title: 'انتخاب لوگوی شرکت',

        button: { text: 'انتخاب' },

        library: { type: 'image' },

        multiple: false

      });

      frame.on('select', function(){

        var attachment = frame.state().get('selection').first().toJSON();

        inputId.value = attachment.id;

        if(preview){ preview.src = attachment.url; preview.style.display = ''; }

      });

      frame.open();

    });



    if(removeBtn){

      removeBtn.addEventListener('click', function(e){

        e.preventDefault();

        inputId.value = '';

        if(preview){ preview.removeAttribute('src'); preview.style.display = 'none'; }

      });

    }

  });

})();



