<?php

// Yoastの個別設定やテンプレートが空なら、従来の説明文を使う。
add_filter('wpseo_metadesc', function($description) {
  return trim($description) !== '' ? $description : field_labo_meta()['description'];
});

add_filter('wpseo_opengraph_desc', function($description, $presentation) {
  if ($presentation->model->open_graph_description) {
    return $description;
  }

  $meta_description = wpseo_replace_vars($presentation->meta_description, $presentation->source);

  if (trim($meta_description) !== '') {
    return $description;
  }

  return field_labo_meta()['description'];
}, 10, 2);

add_filter('wpseo_opengraph_title', function($title, $presentation) {
  if ($presentation->model->open_graph_title || is_front_page()) {
    return $title;
  }

  // 検索向けタイトルに付けたサイト名は、SNSのタイトルから省く。
  $suffix = ' | ' . get_bloginfo('name');

  return str_ends_with($title, $suffix) ? substr($title, 0, -strlen($suffix)) : $title;
}, 10, 2);

add_filter('wpseo_opengraph_type', function() {
  return is_singular() && !is_page() && !is_front_page() ? 'article' : 'website';
});

add_filter('wpseo_add_opengraph_images', function($images) {
  if (!is_singular()) {
    return $images;
  }

  $post_id = get_queried_object_id();

  if (WPSEO_Meta::get_value('opengraph-image', $post_id) || WPSEO_Meta::get_value('opengraph-image-id', $post_id)) {
    return $images;
  }

  $image = field_labo_meta()['post_image'];

  if ($image !== '') {
    $images->add_image_by_url($image);
  }

  return $images;
});
