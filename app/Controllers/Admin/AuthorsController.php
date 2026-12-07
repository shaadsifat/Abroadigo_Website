<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

/** Blog authors (PLAN 10.8): the shared sortable list + entity editor. */
final class AuthorsController extends TaxonomyController
{
    protected string $type = 'author';
}
