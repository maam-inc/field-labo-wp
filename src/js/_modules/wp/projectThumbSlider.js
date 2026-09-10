import Swiper from 'swiper/bundle';

export default class ProjectThumbSlider {
  init(target = document) {
    const elements = target.querySelectorAll(
      '.projects__gallery-swiper'
    );

    elements.forEach((element) => {
      // 初期化済みのSwiperは処理しない
      if (element.swiper) return;

      new Swiper(element, {
        loop: true,
        autoplay: {
          delay: 6000,
          disableOnInteraction: false,
        },
        speed: 600,
        effect: 'slide',
        slidesPerView: 1,
        allowTouchMove: false,
        navigation: {
          nextEl: element.querySelector('.projects__gallery--next'),
          prevEl: element.querySelector('.projects__gallery--prev'),
        },
      });
    });
  }
}