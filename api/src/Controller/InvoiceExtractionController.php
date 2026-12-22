<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\InvoiceExtraction;
use App\Entity\User;
use App\Extraction\Message\ExtractInvoice;
use App\Repository\InvoiceExtractionRepository;
use App\Repository\InvoiceRepository;
use App\Storage\InvoicePdfStorage;
use App\Validator\PdfUpload;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/invoice_extractions')]
final class InvoiceExtractionController extends AbstractController
{
    public function __construct(
        private readonly InvoiceExtractionRepository $extractions,
        private readonly InvoicePdfStorage $storage,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
        private readonly InvoiceRepository $invoices,
    ) {
    }

    #[Route('', methods: ['POST'], name: 'invoice_extraction_create')]
    public function create(Request $request): JsonResponse
    {
        $user = $this->currentUser();
        $file = $request->files->get('file');

        $violations = $this->validator->validate($file, new PdfUpload());
        if (\count($violations) > 0) {
            return $this->json([
                'violations' => [['propertyPath' => 'file', 'message' => $violations[0]->getMessage()]],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $extraction = (new InvoiceExtraction())
            ->setCompany($user->getCompany())
            ->setPdfPath($this->storage->save($file))
            ->setStatus(InvoiceExtraction::PENDING);
        $this->em->persist($extraction);
        $this->em->flush();

        $this->bus->dispatch(new ExtractInvoice((int) $extraction->getId()));

        return $this->json($this->toJson($extraction), Response::HTTP_ACCEPTED);
    }

    #[Route('/{id}', requirements: ['id' => '\d+'], methods: ['GET'], name: 'invoice_extraction_show')]
    public function show(int $id): JsonResponse
    {
        $extraction = $this->extractions->findOneBy(['id' => $id, 'company' => $this->currentUser()->getCompany()])
            ?? throw $this->createNotFoundException('Extraction introuvable.');

        return $this->json($this->toJson($extraction));
    }

    /**
     * Links the extraction to the invoice created from it: the invoice reuses the stored PDF.
     * Works for failed extractions too (manual form with the PDF already attached).
     */
    #[Route('/{id}/attach', requirements: ['id' => '\d+'], methods: ['POST'], name: 'invoice_extraction_attach')]
    public function attach(int $id, Request $request): JsonResponse
    {
        $company = $this->currentUser()->getCompany();

        $extraction = $this->extractions->findOneBy(['id' => $id, 'company' => $company])
            ?? throw $this->createNotFoundException('Extraction introuvable.');

        $invoiceId = $request->toArray()['invoice'] ?? null;
        $invoice = \is_int($invoiceId) ? $this->invoices->findOneBy(['id' => $invoiceId, 'company' => $company]) : null;
        if (null === $invoice) {
            throw $this->createNotFoundException('Facture introuvable.');
        }

        if (null !== $extraction->getInvoice() && $extraction->getInvoice() !== $invoice) {
            return $this->json([
                'violations' => [['propertyPath' => 'invoice', 'message' => 'Cette lecture est déjà rattachée à une autre facture.']],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $extraction->setInvoice($invoice);
        $invoice->setPdfPath((string) $extraction->getPdfPath());
        $this->em->flush();

        return $this->json(['hasPdf' => true]);
    }

    /**
     * @return array<string, mixed>
     */
    private function toJson(InvoiceExtraction $extraction): array
    {
        return [
            'id' => $extraction->getId(),
            'status' => $extraction->getStatus(),
            'result' => $extraction->getResult(),
            'error' => $extraction->getError(),
        ];
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
