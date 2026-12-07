<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class MobileAppService
{
    private const SETTING_KEYS = [
        'mobile_apk_version_code',
        'mobile_apk_version_name',
        'mobile_apk_changelog',
        'mobile_apk_force_update',
        'mobile_apk_file_path',
        'mobile_apk_file_size',
        'mobile_apk_sha256',
        'mobile_apk_updated_at',
        'mobile_apk_min_android',
    ];

    /**
     * Get current mobile APK release metadata.
     */
    public function getReleaseInfo(): array
    {
        $stored = Schema::hasTable('settings')
            ? DB::table('settings')
                ->whereIn('setting_key', self::SETTING_KEYS)
                ->pluck('value', 'setting_key')
                ->toArray()
            : [];

        $relativePath = trim((string) ($stored['mobile_apk_file_path'] ?? ''));
        $absPath = $relativePath !== '' ? public_path(ltrim($relativePath, '/')) : '';
        $hasApk = $absPath !== '' && File::exists($absPath) && is_file($absPath);

        $fileSize = $hasApk ? (int) File::size($absPath) : (int) ($stored['mobile_apk_file_size'] ?? 0);
        $versionCode = max(1, (int) ($stored['mobile_apk_version_code'] ?? 1));
        $versionName = trim((string) ($stored['mobile_apk_version_name'] ?? '1.0.0')) ?: '1.0.0';

        return [
            'version_code' => $versionCode,
            'version_name' => $versionName,
            'changelog' => trim((string) ($stored['mobile_apk_changelog'] ?? 'Rilis perdana aplikasi mobile Portal SMA Negeri Benlutu dengan dukungan Absensi GPS, Pengenalan Wajah, Jadwal, dan Jurnal Mengajar.')),
            'force_update' => ($stored['mobile_apk_force_update'] ?? '0') === '1',
            'file_path' => $hasApk ? $relativePath : '',
            'abs_path' => $hasApk ? $absPath : '',
            'has_apk' => $hasApk,
            'file_size_bytes' => $fileSize,
            'file_size_human' => $fileSize > 0 ? $this->formatBytes($fileSize) : '-',
            'sha256' => (string) ($stored['mobile_apk_sha256'] ?? ''),
            'updated_at' => (string) ($stored['mobile_apk_updated_at'] ?? ''),
            'min_android' => trim((string) ($stored['mobile_apk_min_android'] ?? 'Android 7.0 (Nougat)')) ?: 'Android 7.0 (Nougat)',
            'apk_url' => $hasApk ? url('/download-apk/file') : null,
            'download_page_url' => url('/download-apk'),
        ];
    }

    /**
     * Save APK metadata & optionally replace the uploaded .apk binary.
     */
    public function saveRelease(array $meta, ?UploadedFile $apkFile = null): array
    {
        $current = $this->getReleaseInfo();
        $versionCode = max(1, (int) ($meta['version_code'] ?? $current['version_code']));
        $versionName = preg_replace('/[^0-9A-Za-z.\-_]/', '', (string) ($meta['version_name'] ?? $current['version_name'])) ?: '1.0.0';

        // Auto-detect higher version_code / version_name from uploaded APK filename (e.g. SMAN-Benlutu-v1.4.2-b8.apk)
        // and guarantee a newly uploaded APK never silently keeps an equal/lower version_code.
        if ($apkFile !== null) {
            $origName = (string) $apkFile->getClientOriginalName();
            if (preg_match('/-b(\d+)\.apk$/i', $origName, $bm)) {
                $detectedCode = (int) $bm[1];
                if ($detectedCode > $versionCode) {
                    $versionCode = $detectedCode;
                }
            }
            if ($current['has_apk'] && $versionCode <= (int) $current['version_code']) {
                $versionCode = (int) $current['version_code'] + 1;
            }
        }

        $values = [
            'mobile_apk_version_code' => (string) $versionCode,
            'mobile_apk_version_name' => $versionName,
            'mobile_apk_changelog' => trim((string) ($meta['changelog'] ?? '')),
            'mobile_apk_force_update' => !empty($meta['force_update']) ? '1' : '0',
            'mobile_apk_min_android' => trim((string) ($meta['min_android'] ?? 'Android 7.0 (Nougat)')),
        ];

        if ($apkFile !== null) {
            $dir = public_path('uploads/apk');
            if (!File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            $filename = 'SMAN-Benlutu-v' . $versionName . '-b' . $versionCode . '.apk';
            $apkFile->move($dir, $filename);
            $newAbs = $dir . DIRECTORY_SEPARATOR . $filename;

            // Remove previous APK file if name changed
            if ($current['has_apk'] && $current['abs_path'] !== $newAbs && File::exists($current['abs_path'])) {
                @File::delete($current['abs_path']);
            }

            $values['mobile_apk_file_path'] = 'uploads/apk/' . $filename;
            $values['mobile_apk_file_size'] = (string) File::size($newAbs);
            $values['mobile_apk_sha256'] = hash_file('sha256', $newAbs) ?: '';
            $values['mobile_apk_updated_at'] = now()->format('Y-m-d H:i:s');
        }

        if (Schema::hasTable('settings')) {
            $hasUpdatedAt = Schema::hasColumn('settings', 'updated_at');
            foreach ($values as $key => $val) {
                $payload = ['value' => $val];
                if ($hasUpdatedAt) {
                    $payload['updated_at'] = now();
                }
                DB::table('settings')->updateOrInsert(['setting_key' => $key], $payload);
            }
        }

        return $this->getReleaseInfo();
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return $bytes . ' B';
    }

    /**
     * Inspect the installed Android APK version from the WebView User-Agent (`SMANBenlutuApp/1.4.0`)
     * and compare it against the latest published release so even older APKs immediately show
     * their installed version and an instant in-app update notice.
     */
    public function inspectClientApkStatus(?string $userAgent): array
    {
        $release = $this->getReleaseInfo();
        $ua = (string) $userAgent;
        $installedVersion = null;
        if (preg_match('/SMANBenlutuApp\/([0-9]+(?:\.[0-9]+)*)/i', $ua, $m)) {
            $installedVersion = $m[1];
        }

        $isApk = $installedVersion !== null;
        $latestVersion = (string) ($release['version_name'] ?? '1.0.0');
        $needsUpdate = false;

        if ($isApk && !empty($release['has_apk']) && $latestVersion !== '') {
            $needsUpdate = version_compare($installedVersion, $latestVersion, '<');
        }

        return [
            'is_apk' => $isApk,
            'installed_version' => $installedVersion,
            'latest_version' => $latestVersion,
            'latest_code' => (int) ($release['version_code'] ?? 1),
            'has_apk' => (bool) ($release['has_apk'] ?? false),
            'needs_update' => $needsUpdate,
            'force_update' => (bool) ($release['force_update'] ?? false),
            'file_size_human' => (string) ($release['file_size_human'] ?? '-'),
            'changelog' => (string) ($release['changelog'] ?? ''),
            'apk_url' => (string) ($release['apk_url'] ?? url('/download-apk/file')),
            'download_page_url' => (string) ($release['download_page_url'] ?? url('/download-apk')),
        ];
    }
}
