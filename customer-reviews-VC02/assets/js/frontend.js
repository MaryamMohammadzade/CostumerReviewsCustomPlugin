(function(){

  function onReady(cb){

    if(document.readyState === 'loading') document.addEventListener('DOMContentLoaded', cb); else cb();

  }

  function decodeEntities(encodedString){

    var textarea = document.createElement('textarea');

    textarea.innerHTML = encodedString;

    return textarea.value;

  }



  if(!window.CRP){ window.CRP = {}; }

  window.CRP.init = function(instanceId){

    var root = document.getElementById(instanceId);

    if(!root) return;



    var thumbs = root.querySelectorAll('.crp-thumb');

    var logo = root.querySelector('.customer-logo');

    var nameEl = root.querySelector('.customer-name');

    var positionEl = root.querySelector('.customer-position');

    var contentP = root.querySelector('.main-comment-content p');

    var mainPhoto = root.querySelector('.current-customer-picture');



    function renderFrom(el){

      if(!el) return;

      var name = el.getAttribute('data-name') || '';

      var position = el.getAttribute('data-position') || '';

      var logoUrl = el.getAttribute('data-logo') || '';

      var photo = el.getAttribute('data-photo') || '';

      var content = el.getAttribute('data-content') || '';



      if(logo){ if(logoUrl){ logo.src = logoUrl; logo.style.display=''; } else { logo.removeAttribute('src'); logo.style.display='none'; } }

      if(nameEl) nameEl.textContent = name;

      if(positionEl) positionEl.textContent = position;

      if(mainPhoto){ if(photo){ mainPhoto.src = photo; mainPhoto.style.display=''; } else { mainPhoto.removeAttribute('src'); mainPhoto.style.display='none'; } }

      if(contentP){ contentP.innerHTML = decodeEntities(content); }



      thumbs.forEach(function(t){ t.classList.remove('crp-active'); });

      el.classList.add('crp-active');

    }



    thumbs.forEach(function(t){

      t.addEventListener('click', function(){ renderFrom(t); });

    });



    if(thumbs.length){ renderFrom(thumbs[0]); }

  };



  onReady(function(){ /* noop, init is triggered inline after HTML */ });

})();



