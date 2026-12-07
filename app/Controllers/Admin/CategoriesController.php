<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

/** Blog categories (PLAN 10.8): the shared sortable list + entity editor. */
final class CategoriesController extends TaxonomyController
{
    protected string $type = 'post_category';
}
