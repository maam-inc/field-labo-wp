import Swiper from 'swiper/bundle';

const randomDelay = (min, max) => min + Math.random() * (max - min);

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
          delay: randomDelay(2000, 6000),
          disableOnInteraction: false,
        },
        on: {
          slideChange(swiper) {
            if (!swiper.initialized) return;

            swiper.params.autoplay.delay = randomDelay(4500, 7500);
          },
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
