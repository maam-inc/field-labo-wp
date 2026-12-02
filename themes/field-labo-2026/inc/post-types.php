<?php

  // Projects / Blog のアーカイブRSSリンクを head に出力しない
  add_filter('feed_links_extra_show_post_type_archive_feed', function($show) {
    if (is_post_type_archive(['projects', 'blog'])) {
      return false;
    }

    return $show;
  });

  add_action('init', function() {
    $rewrite_version = '20260527_post_type_postname_structures_flushed';

    if (get_option('field_labo_rewrite_version') !== $rewrite_version) {
      foreach (['projects', 'blog'] as $post_type) {
        $option_name = $post_type . '_structure';
        $current_structure = get_option($option_name, false);

        if ($current_structure === false || trim($current_structure, '/') === '%post_id%') {
          update_option($option_name, '/%postname%/');
        }
      }

      flush_rewrite_rules(false);
      update_option('field_labo_rewrite_version', $rewrite_version);
    }
  }, 20);

?>
