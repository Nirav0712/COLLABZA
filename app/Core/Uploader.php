<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Validated image upload handler with MIME sniffing, dimension check, and randomized filenames.
 */
final class Uploader
{
    /**
     * Validate and store an uploaded image into public/uploads/<subdir>.
     *
     * @param array<string, mixed> $file
     * @param array<string, string> $allowedMimes
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function storeImage(
        array $file,
        string $uploadsBaseDir,
        string $subdir,
        int $maxBytes,
        array $allowedMimes,
        bool $requireHttpUpload = true
    ): array {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No file uploaded.'];
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed with error code ' . $errorCode . '.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid temporary upload path.'];
        }

        if ($requireHttpUpload && !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Rejected non-HTTP uploaded file.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "Image must be smaller than {$maxMb} MB."];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!isset($allowedMimes[$detectedMime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and WEBP images are permitted.'];
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false || ($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1) {
            return ['ok' => false, 'error' => 'Uploaded file is not a valid image.'];
        }

        $safeSubdir = trim(preg_replace('/[^a-z0-9_-]/i', '', $subdir) ?? 'misc', '/');
        $targetDir = rtrim($uploadsBaseDir, '/\\') . DIRECTORY_SEPARATOR . $safeSubdir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'error' => 'Could not prepare upload directory.'];
        }

        $ext = $allowedMimes[$detectedMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $moved = $requireHttpUpload ? move_uploaded_file($tmpPath, $targetPath) : copy($tmpPath, $targetPath);
        if (!$moved) {
            return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
        }

        return [
            'ok' => true,
            'path' => '/uploads/' . $safeSubdir . '/' . $filename,
        ];
    }

    /**
     * Safely delete a previously uploaded public image inside public/uploads/.
     */
    public static function deletePublicImage(?string $relativePath, string $uploadsBaseDir): bool
    {
        if ($relativePath === null || $relativePath === '' || !str_starts_with($relativePath, '/uploads/')) {
            return false;
        }

        $subPath = substr($relativePath, strlen('/uploads/'));
        if ($subPath === '' || str_contains($subPath, '..')) {
            return false;
        }

        $realBase = realpath($uploadsBaseDir);
        $candidate = rtrim($uploadsBaseDir, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subPath);
        $realTarget = realpath($candidate);

        if ($realBase === false || $realTarget === false || !is_file($realTarget)) {
            return false;
        }

        if (!str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR)) {
            return false;
        }

        return @unlink($realTarget);
    }

    /**
     * Validate and store a sensitive private document (KYC / payment receipt / QR) inside storage/.
     *
     * @param array<string, mixed> $file
     * @param array<string, string> $allowedMimes
     * @return array{ok: bool, path?: string, error?: string}
     */
    public static function storePrivateDocument(
        array $file,
        string $storageBaseDir,
        string $subdir,
        int $maxBytes,
        array $allowedMimes,
        bool $requireHttpUpload = true
    ): array {
        $errorCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Please select a document file to upload.'];
        }

        if ($errorCode !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Document upload failed with error code ' . $errorCode . '.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Invalid temporary document path.'];
        }

        if ($requireHttpUpload && !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'Rejected non-HTTP uploaded file.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            return ['ok' => false, 'error' => "Document must be smaller than {$maxMb} MB."];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo !== false ? (string) finfo_file($finfo, $tmpPath) : '';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        if (!isset($allowedMimes[$detectedMime])) {
            return ['ok' => false, 'error' => 'Only JPG, PNG, and PDF documents are permitted.'];
        }

        if (str_starts_with($detectedMime, 'image/')) {
            $imageInfo = @getimagesize($tmpPath);
            if ($imageInfo === false || ($imageInfo[0] ?? 0) < 1 || ($imageInfo[1] ?? 0) < 1) {
                return ['ok' => false, 'error' => 'Uploaded document is not a valid image.'];
            }
        } elseif ($detectedMime === 'application/pdf') {
            $handle = @fopen($tmpPath, 'rb');
            $header = $handle !== false ? fread($handle, 5) : '';
            if ($handle !== false) {
                fclose($handle);
            }
            if ($header !== '%PDF-') {
                return ['ok' => false, 'error' => 'Uploaded file is not a valid PDF document.'];
            }
        }

        $safeSubdir = trim(preg_replace('/[^a-z0-9_-]/i', '', $subdir) ?? 'misc', '/');
        $targetDir = rtrim($storageBaseDir, '/\\') . DIRECTORY_SEPARATOR . $safeSubdir;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'error' => 'Could not prepare private storage directory.'];
        }

        $ext = $allowedMimes[$detectedMime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

        $moved = $requireHttpUpload ? move_uploaded_file($tmpPath, $targetPath) : copy($tmpPath, $targetPath);
        if (!$moved) {
            return ['ok' => false, 'error' => 'Failed to save private document.'];
        }

        return [
            'ok' => true,
            'path' => $safeSubdir . '/' . $filename,
        ];
    }

    /**
     * Resolve a private storage relative path safely inside storage/ without allowing traversal.
     *
     * @return array{path: string, mime: string}|null
     */
    public static function resolvePrivateFile(?string $relativePath, string $storageBaseDir): ?array
    {
        if ($relativePath === null || trim($relativePath) === '' || str_contains($relativePath, '..') || str_contains($relativePath, "\0")) {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        $realBase = realpath($storageBaseDir);
        $candidate = rtrim($storageBaseDir, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $realTarget = realpath($candidate);

        if ($realBase === false || $realTarget === false || !is_file($realTarget)) {
            return null;
        }

        if (!str_starts_with($realTarget, $realBase . DIRECTORY_SEPARATOR)) {
            return null;
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo !== false ? (string) finfo_file($finfo, $realTarget) : 'application/octet-stream';
        if ($finfo !== false) {
            finfo_close($finfo);
        }

        return ['path' => $realTarget, 'mime' => $mime];
    }

    public static function deletePrivateFile(?string $relativePath, string $storageBaseDir): bool
    {
        $resolved = self::resolvePrivateFile($relativePath, $storageBaseDir);
        if ($resolved === null) {
            return false;
        }
        return @unlink($resolved['path']);
    }
}
