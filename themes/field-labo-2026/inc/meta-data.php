<?php

// ------------------------------
// タイトルメタ管理用
// ------------------------------

/**
 * meta description用にテキストを整形する
 */
// 要約にするかも
function field_labo_format_description($text, $limit = 120) {
  $text = wp_strip_all_tags((string) $text);
  $text = preg_replace('/\s+/u', ' ', $text);
  $text = trim($text);

  if(mb_strlen($text, 'UTF-8') > $limit) {
    $text = mb_substr($text, 0, $limit, 'UTF-8').'…';
  }

  return $text;
}

/**
 * 本文のテキストパーツからdescription候補のテキストを取得する
 */
function field_labo_block_description($post_id, $limit = 120) {
  if(!function_exists('field_labo_collect_block_text')) {
    return '';
  }

  $post = get_post($post_id);

  if(!$post) {
    return '';
  }

  $texts = field_labo_collect_block_text(parse_blocks($post->post_content));
  $text = wp_strip_all_tags(implode(' ', $texts), true);
  $text = html_entity_decode($text, ENT_QUOTES, get_bloginfo('charset'));
  $text = preg_replace('/\s+/u', ' ', $text);
  $text = trim($text);

  if($text === '') {
    return '';
  }

  if(mb_strlen($text, 'UTF-8') > $limit) {
    return mb_substr($text, 0, $limit, 'UTF-8').'…';
  }

  return $text;
}

/**
 * 現在ページのURLを取得する
 */
function field_labo_current_url() {
  global $wp;

  if(is_singular()) {
    return get_permalink();
  }

  if(is_front_page()) {
    return home_url('/');
  }

  if(is_home()) {
    $page_for_posts = get_option('page_for_posts');
    return $page_for_posts ? get_permalink($page_for_posts) : home_url('/');
  }

  return home_url(add_query_arg([], $wp->request));
}

function field_labo_meta() {
  static $meta;

  if (isset($meta)) {
    return $meta;
  }

  $site_name = get_bloginfo('name');
  $site_description = get_bloginfo('description');
  $default_site_description = '東京、首都圏、多摩地区で個性的なリノベーションの設計デザイン・工事を行うFIELD LABO(フィールドラボ)のホームページです。';
  $archive_meta = [
    'projects' => [
      'title' => 'PROJECTS',
      'description' => 'FIELD LABOのリノベーション事例一覧です。',
    ],
    'blog' => [
      'title' => 'BLOG & NOTE',
      'description' => 'FIELD LABOの記事一覧です。',
    ],
    'faq' => [
      'title' => 'FAQ | ABOUT & CONTACT',
      'description' => 'FIELD LABO のリノベーションについてQ&A形式にまとめました。',
    ],
  ];
  $single_parent_titles = [
    'projects' => 'PROJECTS',
    'blog' => 'BLOG & NOTE',
  ];
  $page_meta = [
    'about-contact' => [
      'title' => 'ABOUT & CONTACT',
      'description' => 'FIELD LABOの紹介ページです。',
    ],
  ];

  $title = '';
  $description = '';
  $page_url = home_url('/');
  $page_type = 'website';
  $ogp_img = '';

  // TOP
  if(is_front_page()) {
    $title = $site_name;
    $description = $default_site_description;
    $page_url = home_url('/');
  }

  // 投稿・固定ページ・カスタム投稿詳細
  elseif(is_singular()) {
    $post_id = get_queried_object_id();
    $post_type = get_post_type($post_id);
    $post_name = get_post_field('post_name', $post_id);

    $title = get_the_title($post_id);

    if(function_exists('get_field')) {
      $post_summary = get_field('post_summary', $post_id);

      if(trim(wp_strip_all_tags((string) $post_summary)) !== '') {
        $description = field_labo_format_description($post_summary, PHP_INT_MAX);
      }
    }

    if($description === '') {
      $description = field_labo_block_description($post_id);
    }

    if(isset($single_parent_titles[$post_type])) {
      $title .= ' | '.$single_parent_titles[$post_type];
    } elseif($post_type === 'page' && isset($page_meta[$post_name])) {
      $title = $page_meta[$post_name]['title'];
      $description = $page_meta[$post_name]['description'];
    }

    $page_type = is_page($post_id) ? 'website' : 'article';
    $page_url = get_permalink($post_id);

    if(function_exists('get_field')) {
      $post_thumb = get_field('post_thumb', $post_id);
      $post_thumb_img = is_array($post_thumb) ? ($post_thumb['img-pc'] ?? '') : '';

      if(is_array($post_thumb_img)) {
        $ogp_img = $post_thumb_img['url'] ?? '';
      } elseif(is_numeric($post_thumb_img)) {
        $ogp_img = wp_get_attachment_image_url((int) $post_thumb_img, 'full') ?: '';
      } else {
        $ogp_img = (string) $post_thumb_img;
      }
    }
  }

  // 投稿タイプアーカイブ
  elseif(is_post_type_archive()) {
    $post_type = get_query_var('post_type');
    $post_type = is_array($post_type) ? reset($post_type) : $post_type;
    $post_type_object = get_post_type_object($post_type);

    if(isset($archive_meta[$post_type])) {
      $title = $archive_meta[$post_type]['title'];
      $description = $archive_meta[$post_type]['description'];
      $page_url = get_post_type_archive_link($post_type);
    } elseif($post_type_object) {
      $title = $post_type_object->labels->name;
      $description = $post_type_object->description ?: $site_description;
      $page_url = get_post_type_archive_link($post_type);
    }
  }

  // カテゴリー・タグ・タクソノミーアーカイブ
  elseif(is_category() || is_tag() || is_tax()) {
    $term = get_queried_object();

    if($term && !is_wp_error($term)) {
      $title = $term->name.'の記事一覧';
      $description = term_description($term->term_id, $term->taxonomy);

      if($description === '') {
        $description = '「'.$term->name.'」の記事一覧ページです。';
      }

      $description = field_labo_format_description($description);
      $page_url = get_term_link($term);
    }
  }

  // 日付アーカイブ
  elseif(is_year()) {
    $title = get_the_time('Y年').'の記事一覧';
    $description = '「'.get_the_time('Y年').'」に投稿された記事の一覧ページです。';
    $page_url = field_labo_current_url();
  }
  elseif(is_month()) {
    $title = get_the_time('Y年n月').'の記事一覧';
    $description = '「'.get_the_time('Y年n月').'」に投稿された記事の一覧ページです。';
    $page_url = field_labo_current_url();
  }
  elseif(is_day()) {
    $title = get_the_time('Y年n月j日').'の記事一覧';
    $description = '「'.get_the_time('Y年n月j日').'」に投稿された記事の一覧ページです。';
    $page_url = field_labo_current_url();
  }

  // 投稿者アーカイブ
  elseif(is_author()) {
    $author_id = get_query_var('author');
    $author_name = get_the_author_meta('display_name', $author_id);

    $title = $author_name.'が投稿した記事一覧';
    $description = '「'.$author_name.'」が書いた記事の一覧ページです。';
    $page_url = get_author_posts_url($author_id);
  }

  // 検索結果
  elseif(is_search()) {
    $search_query = get_search_query();

    $title = '「'.$search_query.'」の検索結果';
    $description = '「'.$search_query.'」の検索結果ページです。';
    $page_url = get_search_link($search_query);
  }

  // 404
  elseif(is_404()) {
    $title = 'ページが見つかりません';
    $description = 'お探しのページは見つかりませんでした。';
    $page_url = home_url('/404');
  }

  // TOP・その他
  else {
    $title = $site_name;
    $description = $site_description ?: $default_site_description;
    $page_url = field_labo_current_url();
  }

  if($description === '') {
    $description = $site_description ?: $default_site_description;
  }

  $post_image = $ogp_img;

  if($ogp_img === '') {
    $ogp_img = get_template_directory_uri().'/assets/images/og.png';
  }

  if($title !== '' && $title !== $site_name) {
    $output_title = $title.' | '.$site_name;
  } else {
    $title = $site_name;
    $output_title = $site_name;
  }

  return $meta = compact('title', 'description', 'output_title', 'page_url', 'page_type', 'ogp_img', 'post_image');
}
