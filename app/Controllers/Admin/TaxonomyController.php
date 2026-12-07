<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

/** Study levels, fields of study and services: sortable list (PLAN 10.2). Editing is shared in EntityController. */
abstract class TaxonomyController extends EntityController
{
    public function index(Request $request): Response
    {
        $def = $this->def();
        $pivot = ['level' => ['university_levels', 'level_id'], 'field' => ['university_fields', 'field_id']][$this->type] ?? null;
        $img = $def['image_key'];
        $unis = $pivot ? "(SELECT COUNT(*) FROM {$pivot[0]} x WHERE x.{$pivot[1]} = t.id)" : '0';
        $posts = match ($this->type) {
            'post_category' => '(SELECT COUNT(*) FROM posts p WHERE p.category_id = t.id)',
            'author' => '(SELECT COUNT(*) FROM posts p WHERE p.author_id = t.id)',
            'tag' => '(SELECT COUNT(*) FROM post_tags p WHERE p.tag_id = t.id)',
            default => '0',
        };
        $rows = DB::all("SELECT t.*, t.{$def['title_key']} AS name, $unis AS n_unis, $posts AS n_posts,
                                (SELECT COUNT(*) FROM faqs q WHERE q.scope_type = ? AND q.scope_id = t.id) AS n_faqs
                           FROM {$def['table']} t ORDER BY t.sort_order, t.id", [$def['faq_scope']]);
        return $this->admin('taxonomy', ['rows' => $rows, 'def' => $def, 'type' => $this->type, 'imgKey' => $img]);
    }
}
