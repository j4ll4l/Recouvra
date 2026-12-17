<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Invoice;
use App\Entity\User;
use App\Repository\InvoiceRepository;
use App\Storage\InvoicePdfStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/invoices/{id}/pdf', requirements: ['id' => '\d+'])]
final class InvoicePdfController extends AbstractController
{
    public function __construct(
        private readonly InvoiceRepository $invoices,
        private readonly InvoicePdfStorage $storage,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route(methods: ['POST'], name: 'invoice_pdf_upload')]
    public function upload(int $id, Request $request): JsonResponse
    {
        $invoice = $this->findOwnInvoice($id);
        $file = $request->files->get('file');

        $violations = $this->validator->validate($file, [
            new Assert\NotNull(message: 'Aucun fichier envoyé.'),
            new Assert\File(
                maxSize: '5M',
                mimeTypes: ['application/pdf'],
                maxSizeMessage: 'Le PDF ne doit pas dépasser 5 Mo.',
                mimeTypesMessage: 'Le fichier doit être un PDF.',
            ),
        ]);

        if (\count($violations) > 0) {
            return $this->json([
                'violations' => [['propertyPath' => 'file', 'message' => $violations[0]->getMessage()]],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->storage->store($invoice, $file);
        $this->em->flush();

        return $this->json(['hasPdf' => true]);
    }

    #[Route(methods: ['GET'], name: 'invoice_pdf_download')]
    public function download(int $id): Response
    {
        $invoice = $this->findOwnInvoice($id);

        if (null === $invoice->getPdfPath()) {
            throw $this->createNotFoundException('Aucun PDF pour cette facture.');
        }

        return new Response($this->storage->read($invoice), Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $invoice->getNumber().'.pdf',
                'facture.pdf',
            ),
        ]);
    }

    /**
     * CompanyExtension does not apply to plain controllers: filter by company here.
     */
    private function findOwnInvoice(int $id): Invoice
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->invoices->findOneBy(['id' => $id, 'company' => $user->getCompany()])
            ?? throw $this->createNotFoundException('Facture introuvable.');
    }
}
