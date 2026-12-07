<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\ActivityLog;
use App\Core\DB;
use App\Core\Request;
use App\Core\Response;

/** Downloadable attachments (notices, resources — PLAN 10.7): PDF or image, ≤ 10 MB, into public/files/YYYY/MM. */
final class FilesController extends Controller
{
    public const MAX = 10 * 1048576;
    private const TYPES = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    public function upload(Request $request): Response
    {
        $f = $request->files['file'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $msg = in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'This file is larger than the server allows (' . ini_get('upload_max_filesize') . ').' : 'No file was received. Please try again.';
            return Response::json(['error' => $msg], 422);
        }
        if ($f['size'] > self::MAX) {
            return Response::json(['error' => 'The limit is 10 MB. Compress the PDF and try again.'], 422);
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $ext = self::TYPES[$mime] ?? null;
        if (!$ext) {
            return Response::json(['error' => 'Upload a PDF, JPG, PNG or WebP file.'], 422);
        }
        if ($ext === 'pdf' && file_get_contents($f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            return Response::json(['error' => 'This PDF looks damaged. Export it again and retry.'], 422);
        }
        $name = mb_substr(trim(basename(strtr((string) $f['name'], chr(92), '/'))), 0, 200) ?: "file.$ext";
        $stem = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower(pathinfo($name, PATHINFO_FILENAME))), '-') ?: 'file';
        $dir = 'files/' . date('Y/m');
        $abs = public_path($dir);
        if (!is_dir($abs) && !mkdir($abs, 0775, true) && !is_dir($abs)) {
            return Response::json(['error' => 'The upload folder is not writable. Ask your developer.'], 500);
        }
        $file = substr($stem, 0, 60) . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], "$abs/$file")) {
            return Response::json(['error' => 'The file could not be saved. Please try again.'], 500);
        }
        $id = DB::insert('files', ['original_name' => $name, 'path' => "/$dir/$file", 'mime' => $mime, 'bytes' => (int) $f['size']]);
        ActivityLog::log('file.upload', 'file', $id, 'Uploaded ' . $name);
        return Response::json([
            'id' => $id, 'name' => $name, 'image' => $ext !== 'pdf',
            'meta' => strtoupper($ext) . ' · ' . number_format($f['size'] / 1048576, 2) . ' MB',
        ]);
    }
}
