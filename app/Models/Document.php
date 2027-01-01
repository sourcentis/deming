<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property bool $file_exists
 * @property int  $link_count
 * @property bool $hash_valid
 */
class Document extends Model
{
    use Auditable, HasFactory;

    /**
     * Types that may be shown in the page, checked against the content of the
     * file, never against the type sent by the browser at upload.
     * SVG is left out: opened on its own it may run scripts.
     */
    public const PREVIEW_TYPES = [
        'image/png',
        'image/jpeg',
        'image/gif',
        'image/webp',
        'application/pdf',
    ];

    public const INTEGRITY_OK = 'ok';

    public const INTEGRITY_MISSING = 'missing';

    public const INTEGRITY_ALTERED = 'altered';

    private const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    /**
     * Bootstrap Icons class by file extension.
     */
    private const ICONS = [
        'pdf' => 'bi-file-earmark-pdf',
        'doc' => 'bi-file-earmark-word',
        'docx' => 'bi-file-earmark-word',
        'odt' => 'bi-file-earmark-word',
        'rtf' => 'bi-file-earmark-word',
        'xls' => 'bi-file-earmark-excel',
        'xlsx' => 'bi-file-earmark-excel',
        'ods' => 'bi-file-earmark-spreadsheet',
        'csv' => 'bi-file-earmark-spreadsheet',
        'ppt' => 'bi-file-earmark-ppt',
        'pptx' => 'bi-file-earmark-ppt',
        'odp' => 'bi-file-earmark-ppt',
        'zip' => 'bi-file-earmark-zip',
        '7z' => 'bi-file-earmark-zip',
        'rar' => 'bi-file-earmark-zip',
        'gz' => 'bi-file-earmark-zip',
        'tgz' => 'bi-file-earmark-zip',
        'tar' => 'bi-file-earmark-zip',
        'txt' => 'bi-file-earmark-text',
        'log' => 'bi-file-earmark-text',
        'md' => 'bi-file-earmark-text',
        'json' => 'bi-file-earmark-code',
        'xml' => 'bi-file-earmark-code',
        'html' => 'bi-file-earmark-code',
        'htm' => 'bi-file-earmark-code',
        'yaml' => 'bi-file-earmark-code',
        'yml' => 'bi-file-earmark-code',
        'mp4' => 'bi-file-earmark-play',
        'mov' => 'bi-file-earmark-play',
        'avi' => 'bi-file-earmark-play',
        'mkv' => 'bi-file-earmark-play',
        'webm' => 'bi-file-earmark-play',
        'mp3' => 'bi-file-earmark-music',
        'wav' => 'bi-file-earmark-music',
        'ogg' => 'bi-file-earmark-music',
        'svg' => 'bi-file-earmark-image',
        'bmp' => 'bi-file-earmark-image',
        'tif' => 'bi-file-earmark-image',
        'tiff' => 'bi-file-earmark-image',
    ];

    private ?string $integrity = null;

    public function measure()
    {
        return $this->belongsTo(Measure::class, 'measure_id');
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->filename, PATHINFO_EXTENSION));
    }

    /**
     * Whether the page shows a thumbnail of the document. The preview route
     * still checks the content of the file.
     */
    public function isImage(): bool
    {
        return in_array($this->extension(), self::IMAGE_EXTENSIONS, true);
    }

    public function isPdf(): bool
    {
        return $this->extension() === 'pdf';
    }

    public function isPreviewable(): bool
    {
        return $this->isImage() || $this->isPdf();
    }

    /**
     * Bootstrap Icons class of the document.
     */
    public function icon(): string
    {
        if ($this->isImage()) {
            return 'bi-file-earmark-image';
        }

        return self::ICONS[$this->extension()] ?? 'bi-file-earmark';
    }

    /**
     * Whether the file of the document is still stored and unchanged since it
     * was sent: INTEGRITY_OK, INTEGRITY_MISSING or INTEGRITY_ALTERED.
     */
    public function integrity(): string
    {
        if ($this->integrity !== null) {
            return $this->integrity;
        }

        $path = storage_path('docs/' . $this->id);

        if (! is_file($path)) {
            return $this->integrity = self::INTEGRITY_MISSING;
        }

        $hash = hash_file('sha256', $path);

        return $this->integrity = ($hash !== false && hash_equals((string) $this->hash, $hash))
            ? self::INTEGRITY_OK
            : self::INTEGRITY_ALTERED;
    }
}
