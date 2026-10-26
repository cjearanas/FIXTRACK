<?php

namespace App\Services;

use App\Support\Fx;
use Illuminate\Http\UploadedFile;

/** Saves report photos/videos (50MB by default) and profile pictures (5MB) into public/uploads. */
class Uploads
{
    public static function dir(): string
    {
        return public_path('uploads');
    }

    /**
     * Validate then save uploaded files (images/videos only, max 50MB each by default).
     * Returns the saved file info, or [] and fills $errors if anything is invalid.
     *
     * @param array<int, mixed>|null $files
     */
    public static function saveMany($files, array &$errors): array
    {
        if (!is_array($files)) {
            $files = $files ? [$files] : [];
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $valid = [];

        foreach ($files as $f) {
            if (!$f instanceof UploadedFile) {
                continue;
            }
            $orig = $f->getClientOriginalName();
            $err  = $f->getError();
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                $errors[] = '"' . $orig . '" is larger than the server allows. Try a smaller file.';
                continue;
            }
            if ($err !== UPLOAD_ERR_OK || !$f->isValid()) {
                $errors[] = '"' . $orig . '" failed to upload.';
                continue;
            }
            if ((int)$f->getSize() > Fx::uploadMax()) {
                $errors[] = '"' . $orig . '" is larger than ' . Fx::uploadMaxMb() . 'MB.';
                continue;
            }
            $mime = $finfo->file($f->getRealPath());   // checks the real content, not the file name
            if (!isset(Fx::ALLOWED_MIME[$mime])) {
                $errors[] = '"' . $orig . '" is not an image or video.';
                continue;
            }
            $valid[] = ['file' => $f, 'orig' => $orig, 'mime' => $mime];
        }
        if ($errors) {
            return [];
        }

        $saved = [];
        foreach ($valid as $v) {
            $name = bin2hex(random_bytes(12)) . '.' . Fx::ALLOWED_MIME[$v['mime']];
            $v['file']->move(self::dir(), $name);
            $saved[] = [
                'name' => $v['orig'],
                'file' => $name,
                'kind' => str_starts_with($v['mime'], 'image/') ? 'image' : 'video',
            ];
        }
        return $saved;
    }

    /** Remove saved files again (used when an action is refused after the upload) */
    public static function delete(array $saved): void
    {
        foreach ($saved as $s) {
            self::deleteFile($s['file'] ?? null);
        }
    }

    public static function deleteFile(?string $file): void
    {
        if ($file) {
            $path = self::dir() . DIRECTORY_SEPARATOR . basename($file);
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    /** Validate + save a profile picture (images only, max 5MB). Returns the file name or null. */
    public static function saveAvatar($file, array &$errors): ?string
    {
        if (!$file instanceof UploadedFile) {
            $errors[] = 'Please choose a picture.';
            return null;
        }
        $err = $file->getError();
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $errors[] = 'The picture is larger than the server allows.';
            return null;
        }
        if ($err !== UPLOAD_ERR_OK || !$file->isValid()) {
            $errors[] = 'The picture failed to upload.';
            return null;
        }
        if ((int)$file->getSize() > Fx::AVATAR_MAX) {
            $errors[] = 'The picture is larger than 5MB.';
            return null;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (!isset(Fx::AVATAR_MIME[$mime])) {
            $errors[] = 'Only JPG, PNG, WebP or GIF pictures are allowed.';
            return null;
        }
        $name = 'avatar_' . bin2hex(random_bytes(10)) . '.' . Fx::AVATAR_MIME[$mime];
        $file->move(self::dir(), $name);
        return $name;
    }
}