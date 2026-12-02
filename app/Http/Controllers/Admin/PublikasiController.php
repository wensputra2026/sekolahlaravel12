<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesPublikasiAgendaPolling;
use App\Http\Controllers\Admin\Concerns\HandlesPublikasiPosts;
use App\Http\Controllers\Admin\Concerns\HandlesPublikasiShowcase;
use App\Http\Controllers\Admin\Concerns\HandlesPublikasiTaxonomy;
use App\Http\Controllers\Controller;

class PublikasiController extends Controller
{
    use HandlesPublikasiPosts;
    use HandlesPublikasiAgendaPolling;
    use HandlesPublikasiTaxonomy;
    use HandlesPublikasiShowcase;
}
