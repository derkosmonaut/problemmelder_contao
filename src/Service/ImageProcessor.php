<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Dbafs;
use Contao\FilesModel;
use Contao\StringUtil;
use Imagine\Filter\Basic\Autorotate;
use Imagine\Image\Box;
use Imagine\Image\ImageInterface;
use Imagine\Image\ImagineInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Uid\Uuid;

/**
 * Verarbeitet hochgeladene Fotos serverseitig – unabhängig davon, ob der Browser
 * schon verkleinert hat: Typ prüfen, drehen, verkleinern, Metadaten entfernen,
 * als JPEG neu speichern. Dadurch landen weder EXIF/GPS-Daten noch eingeschleuster
 * Code auf dem Server.
 */
final class ImageProcessor
{
    public const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    public const MAX_UPLOAD_BYTES = 15 * 1024 * 1024;

    private readonly Filesystem $filesystem;

    public function __construct(
        private readonly ImagineInterface $imagine,
        private readonly ContaoFramework $framework,
        private readonly string $projectDir,
        private readonly string $uploadDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    /**
     * Gibt einen Fehlerschlüssel zurück oder null, wenn die Datei verarbeitet werden kann.
     */
    public function validate(UploadedFile $file): string|null
    {
        if (!$file->isValid()) {
            return 'uploadFailed';
        }

        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            return 'imageTooLarge';
        }

        // getMimeType() prüft den Dateiinhalt (finfo), nicht die Endung
        if (!\in_array($file->getMimeType(), self::ALLOWED_MIME_TYPES, true)) {
            return 'imageType';
        }

        return null;
    }

    /**
     * @return string UUID (binär) des neuen Eintrags in tl_files
     */
    public function process(UploadedFile $file, int $maxSize = 1600): string
    {
        $image = $this->imagine->open($file->getPathname());

        try {
            $image = (new Autorotate())->apply($image);
        } catch (\Throwable) {
            // Ohne lesbare EXIF-Daten einfach nicht drehen
        }

        $size = $image->getSize();

        if ($size->getWidth() > $maxSize || $size->getHeight() > $maxSize) {
            $image = $image->thumbnail(new Box($maxSize, $maxSize), ImageInterface::THUMBNAIL_INSET);
        }

        $image->strip();

        $relativePath = Path::join($this->uploadDir, date('Y'), date('m'), Uuid::v4()->toRfc4122().'.jpg');
        $absolutePath = Path::join($this->projectDir, $relativePath);

        $this->filesystem->mkdir(\dirname($absolutePath));
        $image->save($absolutePath, ['format' => 'jpeg', 'jpeg_quality' => 82]);

        $this->framework->initialize();

        /** @var FilesModel $model */
        $model = $this->framework->getAdapter(Dbafs::class)->addResource($relativePath);

        return $model->uuid;
    }

    /**
     * Löscht Bilder (Datei + tl_files-Eintrag).
     */
    public function delete(string|null $serializedUuids): void
    {
        $this->framework->initialize();

        foreach (StringUtil::deserialize($serializedUuids, true) as $uuid) {
            $file = FilesModel::findByUuid($uuid);

            if (null === $file || !str_starts_with($file->path, $this->uploadDir.'/')) {
                continue;
            }

            $this->filesystem->remove(Path::join($this->projectDir, $file->path));
            $file->delete();
        }
    }
}
