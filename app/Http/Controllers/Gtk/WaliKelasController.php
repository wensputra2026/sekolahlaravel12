<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Gtk\Concerns\HandlesWaliKelasAbsensi;
use App\Http\Controllers\Gtk\Concerns\HandlesWaliKelasLegerCatatan;
use App\Http\Controllers\Gtk\Concerns\HandlesWaliKelasSiswa;

class WaliKelasController extends Controller
{
    use ResolvesPortalContext;
    use HandlesWaliKelasSiswa;
    use HandlesWaliKelasAbsensi;
    use HandlesWaliKelasLegerCatatan;
}
