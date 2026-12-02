<?php

  // 投稿タイプ・タクソノミーの設定をテーマ内の Local JSON で管理
  $acf_types_dir = get_template_directory() . '/acf-json/post-types';

  add_filter('acf/json/load_paths', function($paths) use ($acf_types_dir) {
    $paths[] = $acf_types_dir;
    return $paths;
  });

  add_filter('acf/settings/save_json/type=acf-post-type', function() use ($acf_types_dir) {
    return $acf_types_dir;
  });

  add_filter('acf/settings/save_json/type=acf-taxonomy', function() use ($acf_types_dir) {
    return $acf_types_dir;
  });

  // Yoastなどがプレーンテキストで表示する投稿タイプ名の & を戻す。
  add_filter('acf/post_type/registration_args', function($args, $post_type) {
    if ($post_type['post_type'] === 'blog' && !empty($args['labels'])) {
      $args['labels'] = array_map(fn($label) => str_replace('&amp;', '&', $label), $args['labels']);
    }

    return $args;
  }, 10, 2);

  // ------------------------------
  // ACFパーツのカスタム
  // ------------------------------
  // リンクのみのウィジウィグエディタ作成
  add_filter('acf/fields/wysiwyg/toolbars', function($toolbars) {
    $toolbars['Link Only'] = [];
    $toolbars['Link Only'][1] = ['link','unlink'];

    return $toolbars;
  });

?>
