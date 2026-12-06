<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

/** Study levels and fields of study: sortable list (PLAN 10.2). Editing is shared in EntityController. */
abstract class TaxonomyController extends EntityController
{
    public function index(Request $request): Response
    {
        $def = $this->def();
        $pivot = $this->type === 'level' ? ['university_levels', 'level_id'] : ['university_fields', 'field_id'];
        $img = $def['image_key'];
        $rows = DB::all("SELECT t.*, (SELECT COUNT(*) FROM {$pivot[0]} x WHERE x.{$pivot[1]} = t.id) AS n_unis,
                                (SELECT COUNT(*) FROM faqs q WHERE q.scope_type = ? AND q.scope_id = t.id) AS n_faqs
                           FROM {$def['table']} t ORDER BY t.sort_order, t.id", [$def['faq_scope']]);
        return $this->admin('taxonomy', ['rows' => $rows, 'def' => $def, 'type' => $this->type, 'imgKey' => $img]);
    }
}
