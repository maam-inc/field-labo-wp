<?php
  $thumb = get_field('post_main');
  $images = is_array($thumb) && is_array($thumb['main_pc'] ?? null)
    ? $thumb['main_pc']
    : [];

  $image_count = count($images);
?>

<a
  class="projects__gallery-item"
  href="<?php the_permalink(); ?>"
  data-post-id="<?php echo esc_attr(get_the_ID()); ?>"
>
  <div class="c-thumbnail projects__gallery-thumbnail">
    <div class="c-thumbnail__main_img">

      <?php if($image_count > 1): ?>
        <!-- swiper -->
        <div class="swiper projects__gallery-swiper">
          <div class="swiper-wrapper">
            <?php foreach($images as $image): ?>
              <div class="swiper-slide">
                <picture>
                  <source srcset="<?php echo esc_url($image['url']); ?>.webp" type="image/webp">
                  <img
                    src="<?php echo esc_url($image['url']); ?>"
                    alt="<?php echo esc_attr(get_the_title()); ?>"
                  >
                </picture>
              </div>
            <? endforeach; ?>
          </div>
          <div class="c-ctrl__prev swiper-button-prev projects__gallery--prev"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/images/common/icon-prev.svg" alt="prev"/></div>
          <div class="c-ctrl__next swiper-button-next projects__gallery--next"><img src="<?php echo esc_url(get_template_directory_uri()); ?>/assets/images/common/icon-next.svg" alt="next"/></div>
        </div>
      <?php elseif($image_count === 1): ?>
        <!-- 通常 -->
        <?php
          $image = $images[0];
        ?>

        <picture>
          <source srcset="<?php echo esc_url($image['url']); ?>.webp" type="image/webp">
          <img
            src="<?php echo esc_url($image['url']); ?>"
            alt="<?php echo esc_attr(get_the_title()); ?>"
          >
        </picture>
      <?php endif; ?>
    </div>
    <div class="c-thumbnail__text-wrapper">
      <p class="c-thumbnail__title f-inter-B"><?php echo esc_html(get_the_title()); ?></p>
      <p class="c-thumbnail__summary f-noto-M"><?php echo wp_kses_post(field_labo_get_post_summary()); ?></p>
    </div>
  </div>
</a>
