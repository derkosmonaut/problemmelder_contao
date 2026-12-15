<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller;

use Contao\CoreBundle\Controller\AbstractController;
use Contao\FilesModel;
use Contao\StringUtil;
use Derkosmonaut\ProblemmelderBundle\Service\ImageUrlSigner;
use Symfony\Component\Filesystem\Path;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Liefert Fotos aus dem geschützten Upload-Ordner aus.
 * Die Berechtigung wurde bereits beim Rendern der Seite geprüft – die URL ist
 * deshalb signiert und läuft nach einigen Stunden ab (siehe ReportPresenter).
 */
#[AsController]
#[Route('/_problemmelder/image/{uuid}', name: 'problemmelder_image', requirements: ['uuid' => '[0-9a-f-]{36}'], methods: ['GET'])]
final class ImageController extends AbstractController
{
    public function __construct(
        private readonly ImageUrlSigner $signer,
        private readonly string $projectDir,
        private readonly string $uploadDir,
    ) {
    }

    public function __invoke(Request $request, string $uuid): BinaryFileResponse
    {
        if (!$this->signer->verify($uuid, $request->query->getInt('e'), (string) $request->query->get('s', ''))) {
            throw new AccessDeniedHttpException('Invalid or expired signature.');
        }

        $this->initializeContaoFramework();

        $file = FilesModel::findByUuid(StringUtil::uuidToBin($uuid));

        if (null === $file || !str_starts_with($file->path, $this->uploadDir.'/')) {
            throw new NotFoundHttpException();
        }

        $path = Path::join($this->projectDir, $file->path);

        if (!is_file($path)) {
            throw new NotFoundHttpException();
        }

        $response = new BinaryFileResponse($path);
        $response->setPrivate();
        $response->setMaxAge(3600);
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
