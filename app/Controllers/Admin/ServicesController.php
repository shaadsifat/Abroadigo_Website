<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

/** Services (PLAN 6.10, 10.2): the shared sortable list + entity editor. */
final class ServicesController extends TaxonomyController
{
    protected string $type = 'service';
}
