<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * A video that comes either from an upload or a pasted link; the admin picks one with a
 * "<field>_source" radio (upload|link). Choosing a link (and giving one) deletes the uploaded
 * file; choosing upload clears the link.
 */
final class MediaInput
{
    public static function apply(Request $request, array &$data, ?Model $model, string $field, string $pathColumn, string $urlColumn, string $disk, string $dir): void
    {
        $oldPath = $model?->{$pathColumn};
        $deleteOld = fn () => $oldPath && Storage::disk($disk)->delete($oldPath);

        if ($request->input("{$field}_source") === 'link') {
            $data[$urlColumn] = $data[$urlColumn] ?? null;
            if ($data[$urlColumn]) {
                $deleteOld();
                $data[$pathColumn] = null;
            }
        } else {
            $data[$urlColumn] = null;
            if ($request->hasFile($field)) {
                $deleteOld();
                $data[$pathColumn] = $request->file($field)->store($dir, $disk);
            } elseif ($request->boolean("remove_{$field}")) {
                $deleteOld();
                $data[$pathColumn] = null;
            }
        }

        unset($data[$field], $data["{$field}_source"]);
    }
}
