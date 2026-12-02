<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupController extends Controller
{
    private function backupDir(): string
    {
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function index()
    {
        $dir = $this->backupDir();
        $files = [];
        foreach (glob($dir . '/*.sql') ?: [] as $path) {
            $files[] = [
                'name' => basename($path),
                'size' => round(filesize($path) / 1024, 1) . ' KB',
                'date' => format_tanggal_indo(filemtime($path), true),
                'mtime' => filemtime($path),
            ];
        }
        usort($files, fn ($a, $b) => $b['mtime'] <=> $a['mtime']);

        return view('pages.admin.system.backup', [
            'title' => 'Backup & Restore Database',
            'files' => $files,
            'dbName' => config('database.connections.mysql.database'),
        ]);
    }

    public function create()
    {
        $dbName = config('database.connections.mysql.database');
        $filename = 'backup_' . $dbName . '_' . date('Ymd_His') . '.sql';
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $filename;

        $pdo = DB::connection()->getPdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $fp = fopen($path, 'w');
        fwrite($fp, "-- Backup Database: {$dbName}\n-- Generated: " . now()->toDateTimeString() . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($tables as $table) {
            $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
            $createSql = $createRow['Create Table'] ?? '';
            fwrite($fp, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

            $stmt = $pdo->query("SELECT * FROM `{$table}`");
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $cols = array_map(fn ($c) => "`{$c}`", array_keys($row));
                $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                fwrite($fp, "INSERT INTO `{$table}` (" . implode(',', $cols) . ") VALUES (" . implode(',', $vals) . ");\n");
            }
            fwrite($fp, "\n");
        }

        fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fp);

        return redirect()->route('admin.backup.index')->with('success', "Backup database {$filename} berhasil dibuat.");
    }

    public function download($filename)
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (!file_exists($path)) {
            abort(404);
        }
        return response()->download($path);
    }

    public function destroy($filename)
    {
        $safe = basename($filename);
        $path = $this->backupDir() . DIRECTORY_SEPARATOR . $safe;
        if (file_exists($path)) {
            unlink($path);
        }
        return redirect()->route('admin.backup.index')->with('success', "File backup {$safe} berhasil dihapus.");
    }

    public function restore(Request $request)
    {
        $request->validate([
            'sql_file' => 'required|file|max:51200',
        ]);

        $file = $request->file('sql_file');
        if (strtolower($file->getClientOriginalExtension()) !== 'sql') {
            return redirect()->back()->with('error', 'Format file harus berupa .sql.');
        }

        $sql = file_get_contents($file->getRealPath());
        if (trim($sql) === '') {
            return redirect()->back()->with('error', 'File SQL kosong.');
        }

        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::unprepared($sql);
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            return redirect()->route('admin.backup.index')->with('success', 'Restore database dari file ' . $file->getClientOriginalName() . ' berhasil dilakukan.');
        } catch (\Throwable $e) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            return redirect()->route('admin.backup.index')->with('error', 'Gagal melakukan restore database: ' . $e->getMessage());
        }
    }
}
