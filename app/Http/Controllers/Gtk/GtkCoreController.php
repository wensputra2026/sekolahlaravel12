<?php

namespace App\Http\Controllers\Gtk;

use App\Http\Controllers\Concerns\ResolvesPortalContext;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkAbsensi;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkAsesmen;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkGuruWali;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkJurnal;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkPerangkatJadwal;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkProfileDashboard;
use App\Http\Controllers\Gtk\Concerns\HandlesGtkRemedial;

class GtkCoreController extends Controller
{
    use ResolvesPortalContext;
    use HandlesGtkProfileDashboard;
    use HandlesGtkAbsensi;
    use HandlesGtkGuruWali;
    use HandlesGtkPerangkatJadwal;
    use HandlesGtkJurnal;
    use HandlesGtkAsesmen;
    use HandlesGtkRemedial;
}
