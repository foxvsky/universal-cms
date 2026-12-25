import Alpine from 'alpinejs';
import Swiper from 'swiper';
import {Navigation,Pagination,Autoplay,A11y,Keyboard} from 'swiper/modules';
window.Alpine=Alpine;Alpine.start();
document.querySelectorAll('[data-cms-slider]').forEach(root=>{
 const container=root.querySelector('.swiper');
 if(!container || container.querySelectorAll('.swiper-slide').length<2)return;
 const reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
 const auto=root.dataset.autoplay==='1'&&!reduce;
 const instance=new Swiper(container,{modules:[Navigation,Pagination,Autoplay,A11y,Keyboard],speed:reduce?0:600,loop:root.dataset.loop==='1'&&container.querySelectorAll('.swiper-slide').length>4,slidesPerView:Math.min(2,Math.max(1,Number(root.dataset.mobile)||1)),breakpoints:{640:{slidesPerView:Math.min(4,Math.max(1,Number(root.dataset.tablet)||1))},1024:{slidesPerView:Math.min(4,Math.max(1,Number(root.dataset.desktop)||1))}},autoplay:auto?{delay:Math.max(2000,Math.min(15000,Number(root.dataset.delay)||5000)),pauseOnMouseEnter:true,disableOnInteraction:true}:false,navigation:{nextEl:root.querySelector('[data-next]'),prevEl:root.querySelector('[data-prev]')},pagination:{el:root.querySelector('.swiper-pagination'),clickable:true},keyboard:{enabled:true},a11y:{enabled:true}});
 root.querySelector('[data-pause]')?.addEventListener('click',e=>{if(!auto)return;if(instance.autoplay.running){instance.autoplay.stop();e.currentTarget.textContent='Phát';}else{instance.autoplay.start();e.currentTarget.textContent='Tạm dừng';}});
 root.addEventListener('focusin',()=>instance.autoplay?.stop());
});
