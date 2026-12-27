import Alpine from 'alpinejs';
import Swiper from 'swiper';
import {Navigation,Pagination,Autoplay,A11y,Keyboard} from 'swiper/modules';
window.Alpine=Alpine;Alpine.start();
document.querySelectorAll('[data-nav-toggle]').forEach(toggle=>{
 const nav=document.getElementById(toggle.getAttribute('aria-controls'));
 if(!nav)return;
 const setOpen=open=>{toggle.setAttribute('aria-expanded',String(open));nav.classList.toggle('open',open);};
 toggle.addEventListener('click',()=>setOpen(toggle.getAttribute('aria-expanded')!=='true'));
 nav.addEventListener('click',event=>{if(event.target.closest('a'))setOpen(false);});
 document.addEventListener('keydown',event=>{if(event.key==='Escape')setOpen(false);});
});
document.querySelectorAll('[data-cms-form]').forEach(form=>{
 form.addEventListener('submit',()=>{
  if(!form.checkValidity())return;
  const submit=form.querySelector('[data-form-submit]');
  const status=form.querySelector('[data-form-submit-status]');
  if(!submit)return;
  submit.disabled=true;
  submit.setAttribute('aria-busy','true');
  submit.textContent='Đang gửi…';
  if(status)status.textContent='Đang gửi biểu mẫu';
 });
});
document.querySelectorAll('[data-cms-slider]').forEach(root=>{
 const container=root.querySelector('.swiper');
 if(!container || container.querySelectorAll('.swiper-slide').length<2)return;
 const reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const auto=root.dataset.autoplay==='1'&&!reduce;
 const instance=new Swiper(container,{modules:[Navigation,Pagination,Autoplay,A11y,Keyboard],speed:reduce?0:600,loop:root.dataset.loop==='1'&&container.querySelectorAll('.swiper-slide').length>4,slidesPerView:Math.min(2,Math.max(1,Number(root.dataset.mobile)||1)),breakpoints:{640:{slidesPerView:Math.min(4,Math.max(1,Number(root.dataset.tablet)||1))},1024:{slidesPerView:Math.min(4,Math.max(1,Number(root.dataset.desktop)||1))}},autoplay:auto?{delay:Math.max(2000,Math.min(15000,Number(root.dataset.delay)||5000)),pauseOnMouseEnter:true,disableOnInteraction:true}:false,navigation:{nextEl:root.querySelector('[data-next]'),prevEl:root.querySelector('[data-prev]')},pagination:{el:root.querySelector('.swiper-pagination'),clickable:true},keyboard:{enabled:true},a11y:{enabled:true}});
 root.querySelector('[data-pause]')?.addEventListener('click',e=>{if(!auto)return;if(instance.autoplay.running){instance.autoplay.stop();e.currentTarget.textContent='Phát';}else{instance.autoplay.start();e.currentTarget.textContent='Tạm dừng';}});
 root.addEventListener('focusin',()=>instance.autoplay?.stop());
});
document.querySelectorAll('[data-product-gallery]').forEach(root=>{
 const container=root.querySelector('[data-gallery-main]');
 if(!container)return;
 const slides=[...container.querySelectorAll('.swiper-slide')];
 const thumbs=[...root.querySelectorAll('[data-gallery-thumb]')];
 const count=root.querySelector('[data-gallery-count]');
 root.querySelectorAll('[data-gallery-image]').forEach(image=>{
  const showFallback=()=>{
   const button=image.closest('[data-gallery-zoom]');
   const fallback=button?.parentElement?.querySelector('[data-gallery-image-fallback]');
   if(button)button.hidden=true;
   if(fallback)fallback.hidden=false;
  };
  image.addEventListener('error',showFallback);
  // Cached/instant failures can happen before the bundled listener is attached.
  if(image.complete&&image.naturalWidth===0)showFallback();
 });
 const main=new Swiper(container,{modules:[A11y,Keyboard],slidesPerView:1,spaceBetween:12,loop:false,speed:window.matchMedia('(prefers-reduced-motion: reduce)').matches?0:250,keyboard:{enabled:true,onlyInViewport:true},a11y:{enabled:true},on:{init:update,slideChange:update}});
 function update(swiper){
  const index=swiper.realIndex??0;
  thumbs.forEach((button,i)=>button.setAttribute('aria-current',String(i===index)));
  if(count)count.textContent=`${index+1} / ${slides.length}`;
 }
 root.querySelector('[data-gallery-prev]')?.addEventListener('click',()=>main.slidePrev());
 root.querySelector('[data-gallery-next]')?.addEventListener('click',()=>main.slideNext());
 thumbs.forEach(button=>button.addEventListener('click',()=>main.slideTo(Number(button.dataset.galleryThumb))));
 const dialog=root.querySelector('[data-gallery-lightbox]');
 const lightboxImage=dialog?.querySelector('[data-gallery-lightbox-image]');
 root.querySelectorAll('[data-gallery-zoom]').forEach(zoom=>zoom.addEventListener('click',()=>{
  const image=zoom.querySelector('img');
  if(!dialog||!lightboxImage||!image)return;
  lightboxImage.src=image.currentSrc||image.src;
  lightboxImage.alt=image.alt;
  dialog.showModal();
 }));
 dialog?.querySelector('[data-gallery-close]')?.addEventListener('click',()=>dialog.close());
 dialog?.addEventListener('click',event=>{if(event.target===dialog)dialog.close();});
});
