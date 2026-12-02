<?php

  /**
  * REST API 用の処理をまとめるファイル。
  *
  * このファイルでは、JavaScript から取得するための記事一覧APIを定義します。
  * 例: /wp-json/field-labo/v1/inspo?page=1
  */


  // -----------------------------------------
  // 共通 - 独自APIのURLをWPに登録する
  // -----------------------------------------
  add_action('rest_api_init', function() {
    // field-labo/v1 => namespace
    // /inspo => route

    register_rest_route('field-labo/v1', '/inspo', [
      'methods' => 'GET',   // データを取得するだけ
      'callback' => 'get_inspo_posts',    // このAPIにアクセスしたときに実行する関数
      'permission_callback' => '__return_true',  // ログインしてないユーザーにも許可する
      'args' => [
        'page' => [
          'sanitize_callback' => 'absint',
          'validate_callback' => function($value) {
            return (int) $value >= 1;
          },
        ],
        'category' => [
          'sanitize_callback' => 'sanitize_text_field',
          'validate_callback' => function($value) {
            $term = term_exists($value, 'categorie');
            return $value === '' || $value === 'all' || ($term !== null && $term !== 0);
          },
        ],
        'sort' => [
          'sanitize_callback' => 'sanitize_key',
          'validate_callback' => function($value) {
            return $value === '' || in_array($value, ['latest', 'random'], true);
          },
        ],
        'exclude' => [
          'sanitize_callback' => 'sanitize_text_field',
          'validate_callback' => function($value) {
            return $value === '' || preg_match('/^\d+(,\d+)*$/', (string) $value) === 1;
          },
        ],
      ],
    ]);

    // モーダル詳細用API
    // 例: /wp-json/field-labo/v1/inspo/123
    register_rest_route('field-labo/v1', '/inspo/(?P<id>\d+)', [
      'methods' => 'GET',
      'callback' => 'get_inspo_post_detail',
      'permission_callback' => '__return_true',
      'args' => [
        'id' => [
          'sanitize_callback' => 'absint',
          'validate_callback' => function($value) {
            return (int) $value >= 1;
          },
        ],
      ],
    ]);

    // アーカイブページ LOAD MORE 用API
    register_rest_route('field-labo/v1', '/archive', [
      'methods' => 'GET',
      'callback' => 'load_archive',
      'permission_callback' => '__return_true',
      'args' => [
        'post_type' => [
          'sanitize_callback' => 'sanitize_key',
          'validate_callback' => function($value) {
            return in_array($value, ['projects', 'blog'], true);
          },
        ],
        'page' => [
          'sanitize_callback' => 'absint',
          'validate_callback' => function($value) {
            return (int) $value >= 1;
          },
        ],
        'per_page' => [
          'sanitize_callback' => 'absint',
          'validate_callback' => function($value) {
            return (int) $value >= 1 && (int) $value <= 20;
          },
        ],
        'exclude' => [
          'sanitize_callback' => 'sanitize_text_field',
          'validate_callback' => function($value) {
            return $value === '' || preg_match('/^\d+(,\d+)*$/', (string) $value) === 1;
          },
        ],
      ],
    ]);

    // FAQページ
    register_rest_route('field-labo/v1', '/faq/(?P<id>\d+)', [
      'methods' => 'GET',
      'callback' => 'get_faq_detail',
      'permission_callback' => '__return_true',
      'args' => [
        'id' => [
          'sanitize_callback' => 'absint',
          'validate_callback' => function($value) {
            return (int) $value >= 1;
          },
        ],
      ],
    ]);
  });

  function field_labo_get_image_data($image) {
    $is_frame = !empty($image['bg']);
    $image = $image['ph'] ?? $image;
    $url = '';
    $width = '';
    $height = '';
    $attachment_id = 0;

    if (is_array($image)) {
      $url = $image['url'] ?? ($image['image'] ?? '');
      $width = $image['width'] ?? '';
      $height = $image['height'] ?? '';
      $attachment_id = (int) ($image['ID'] ?? ($image['id'] ?? 0));
    } elseif (is_numeric($image)) {
      $attachment_id = (int) $image;
      $url = wp_get_attachment_url($attachment_id);
    } elseif (is_string($image)) {
      $url = $image;
    }

    if (!$attachment_id && $url) {
      $attachment_id = attachment_url_to_postid($url);
    }

    if ((!$width || !$height) && $attachment_id) {
      $src = wp_get_attachment_image_src($attachment_id, 'full');
      if ($src) {
        $url = $url ?: $src[0];
        $width = $src[1];
        $height = $src[2];
      }
    }

    if ((!$width || !$height) && $url) {
      $path = wp_parse_url($url, PHP_URL_PATH);
      $file = $path ? ABSPATH . ltrim($path, '/') : '';

      if ($file && file_exists($file)) {
        $size = getimagesize($file);
        if ($size) {
          $width = $size[0];
          $height = $size[1];
        }
      }
    }

    return [
      'url' => $url,
      'width' => $width ? (int) $width : '',
      'height' => $height ? (int) $height : '',
      'is_frame' => $is_frame,
    ];
  }

  // -----------------------------------------
  // TOP 一覧用の記事データを返す
  // -----------------------------------------
  function get_inspo_posts($request) {
    // パラメーターからページを取得。なければ「1」
    $page = max(1, (int) $request->get_param('page'));

    // パラメーターからカテゴリを取得。ソート用。
    $cat = sanitize_text_field((string) $request->get_param('category'));
    $sort = sanitize_text_field((string) $request->get_param('sort'));
    $exclude_ids = array_filter(array_map(
      'absint',
      explode(',', (string) $request->get_param('exclude'))
    ));


    // 取得する記事の条件
    $args = [
      'post_type' => 'inspo',
      'posts_per_page' => 20,
      'paged' => $exclude_ids ? 1 : $page,
      'post_status' => 'publish',
      'orderby' => 'date',
      'order' => 'DESC',
    ];

    if( $sort === 'random' ) {
      $args['orderby'] = 'rand';
      unset($args['order']);
    }

    if($exclude_ids) {
      $args['post__not_in'] = $exclude_ids;
    }

    // カテゴリが指定されていて、allではない場合だけカテゴリで絞り込む
    if( $cat && $cat !== 'all' ) {
      // $args['category_name'] = $cat;
      $args['tax_query'] = [
        [
          'taxonomy' => 'categorie',
          'field' => 'slug',
          'terms' => $cat,
        ]
      ];
    }

    $query = new WP_Query($args);
    $posts = [];

    // WP_Queryで取得した投稿をJSで扱いやすい形に
    while( $query -> have_posts() ) {
      $query -> the_post();

      $images = get_field('images', get_the_ID()) ?: [];
      $image = field_labo_get_image_data($images[0] ?? '');

      $posts[] = [
        'id' => get_the_ID(),
        'title' => get_the_title(),
        'image' => $image['url'],
        'image_width' => $image['width'],
        'image_height' => $image['height'],
        'is_frame' => $image['is_frame'],
      ];
    }

    wp_reset_postdata();

    // このreturnがブラウザではJSONとして受け取れる
    return [
      'posts' => $posts,
      'max_pages' => (int) $query -> max_num_pages,
      'current_page' => $page,
      'has_more' => $exclude_ids ? (int) $query->max_num_pages > 1 : $page < (int) $query->max_num_pages,
      'cat' => $cat ?: 'all',
      'sort' => $sort ?: 'latest',
    ];

  }

  // -----------------------------------------
  // TOP - モーダル詳細用の記事データを返す
  // -----------------------------------------
  function get_inspo_post_detail($request) {
    // URL内の投稿IDを取得
    $post_id = (int) $request['id'];

    // 投稿が存在しない場合は404を返す
    if(!$post_id || get_post_type($post_id) !== 'inspo' || get_post_status($post_id) !== 'publish') {
      return new WP_Error('not_found', 'Post not found', ['status' => 404]);
    }

    // 対象投稿のタームを取得
    $terms = wp_get_object_terms($post_id, 'categorie');
    $categories = [];

    if(!is_wp_error($terms)) {
      $fallback_categories = [];

      foreach($terms as $term) {
        $term_link = get_term_link($term);

        if(is_wp_error($term_link)) {
          continue;
        }

        $category = [
          'id' => $term->term_id,
          'name' => $term->name,
          'slug' => $term->slug,
          'url' => $term_link . '?view=top',
        ];

        $fallback_categories[] = $category;

        if($term->parent != 0) {
          $categories[] = $category;
        }
      }

      if(empty($categories)) {
        $categories = $fallback_categories;
      }
    }

    // ACFの関連記事をJSで扱いやすい形に整える
    $links = [];
    $related_posts = get_field('related', $post_id);

    if($related_posts) {
      foreach($related_posts as $post) {
        $links[] = [
          'title' => get_the_title($post),
          'url' => get_permalink($post),
          'post_type' => get_post_type($post),
        ];
      }
    }

    // if(have_rows('links', $post_id)) {
    //   while(have_rows('links', $post_id)) {
    //     the_row();

    //     $related_post = get_sub_field('post');
    //     $related_post_id = is_object($related_post) ? $related_post->ID : (int) $related_post;

    //     if($related_post_id) {
    //       $links[] = [
    //         'text' => get_sub_field('article'),
    //         'url' => get_permalink($related_post_id),
    //       ];
    //     }
    //   }
    // }

    $gallery = get_field('images', $post_id);
    $images = [];

    if(is_array($gallery)) {
      foreach(array_values(array_filter($gallery)) as $image) {
        $image_data = field_labo_get_image_data($image);

        if($image_data['url']) {
          $images[] = $image_data;
        }
      }
    }

    return [
      'id' => $post_id,
      'title' => get_the_title($post_id),
      'images' => $images,
      'text' => get_field('text', $post_id),
      'categories' => $categories,
      'links' => $links,
    ];
  }


  // -----------------------------------------
  // アーカイブページ用 - LOAD MOREで追加表示するHTMLを返す
  // -----------------------------------------
  function load_archive($request) {
    $post_type = sanitize_key($request->get_param('post_type') ?: 'post');
    $page = max(1, (int) $request->get_param('page'));
    $per_page = min(20, max(1, (int) ($request->get_param('per_page') ?: get_option('posts_per_page'))));
    $exclude_ids = array_filter(array_map(
      'absint',
      explode(',', (string) $request->get_param('exclude'))
    ));

    $allowed_post_types = ['projects', 'blog'];

    if (!in_array($post_type, $allowed_post_types, true)) {
      return new WP_Error('invalid_post_type', 'Invalid post type.', ['status' => 400]);
    }

    $args = [
      'post_type' => $post_type,
      'post_status' => 'publish',
      'paged' => $exclude_ids ? 1 : $page,
      'posts_per_page' => $per_page,
      'orderby' => [
        'date' => 'DESC',
        'ID' => 'DESC',
      ],
    ];

    if ($exclude_ids) {
      $args['post__not_in'] = $exclude_ids;
    }

    $query = new WP_Query($args);

    ob_start();

    if ($query->have_posts()) {
      while ($query->have_posts()) {
        $query->the_post();

        get_template_part('template-parts/card', $post_type);
      }
    }

    wp_reset_postdata();

    $returned_count = (int) $query->post_count;

    return [
      'html' => ob_get_clean(),
      'current_page' => $page,
      'max_page' => (int) $query->max_num_pages,
      'has_more' => $exclude_ids ? $returned_count >= $per_page && (int) $query->max_num_pages > 1 : $page < (int) $query->max_num_pages,
    ];
  }

  // -----------------------------------------
  // FAQ用
  // -----------------------------------------
  function get_faq_detail($request) {
    $post_id = (int) $request['id'];

    if (!$post_id || get_post_type($post_id) !== 'faq' || get_post_status($post_id) !== 'publish') {
      return new WP_Error('not_found', 'FAQ not found', ['status' => 404]);
    }

    ob_start();

    get_template_part('template-parts/modal-faq', null, [
      'post_id' => $post_id,
    ]);

    $html = ob_get_clean();

    return [
      'id' => $post_id,
      'question' => get_field('question', $post_id),
      'answer' => $html,
    ];
  }
?>
