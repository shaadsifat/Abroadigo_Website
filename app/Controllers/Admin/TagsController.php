<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

/** Blog tags (PLAN 10.8): the shared sortable list + entity editor. */
final class TagsController extends TaxonomyController
{
    protected string $type = 'tag';
}
