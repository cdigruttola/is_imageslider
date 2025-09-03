<?php

declare(strict_types=1);

namespace Oksydan\IsImageslider\Controller;

use Doctrine\ORM\EntityManagerInterface;
use Oksydan\IsImageslider\Cache\TemplateCache;
use Oksydan\IsImageslider\Entity\ImageSlider;
use Oksydan\IsImageslider\Exceptions\DateRangeNotValidException;
use Oksydan\IsImageslider\Filter\ImageSliderFilters;
use Oksydan\IsImageslider\Handler\FileEraser;
use PrestaShop\PrestaShop\Adapter\LegacyContext;
use PrestaShop\PrestaShop\Core\CommandBus\CommandBusInterface;
use PrestaShop\PrestaShop\Core\Context\ShopContext;
use PrestaShop\PrestaShop\Core\Form\Handler;
use PrestaShop\PrestaShop\Core\Form\IdentifiableObject\Builder\FormBuilderInterface;
use PrestaShop\PrestaShop\Core\Form\IdentifiableObject\Handler\FormHandler;
use PrestaShop\PrestaShop\Core\Grid\GridFactory;
use PrestaShop\PrestaShop\Core\Grid\Position\Exception\PositionDataException;
use PrestaShop\PrestaShop\Core\Grid\Position\Exception\PositionUpdateException;
use PrestaShop\PrestaShop\Core\Grid\Position\GridPositionUpdater;
use PrestaShop\PrestaShop\Core\Grid\Position\PositionDefinition;
use PrestaShop\PrestaShop\Core\Grid\Position\PositionUpdateFactory;
use PrestaShopBundle\Controller\Admin\PrestaShopAdminController;
use PrestaShopBundle\Entity\Shop;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

if (!defined('_PS_VERSION_')) {
    exit;
}

class IsImagesliderController extends PrestaShopAdminController
{
    /**
     * @var FileEraser
     */
    private $fileEraser;

    /**
     * @var array
     */
    private $languages;

    /**
     * @var TemplateCache
     */
    private $templateCache;

    public function __construct(FileEraser $fileEraser, $languages, TemplateCache $templateCache)
    {
        $this->fileEraser = $fileEraser;
        $this->languages = $languages;
        $this->templateCache = $templateCache;
    }

    public function index(
        ImageSliderFilters $filters,
        #[Autowire(service: 'oksydan.is_imageslider.grid.image_slider_grid_factory')]
        GridFactory $imageSliderGridFactory,
        #[Autowire(service: 'oksydan.is_imageslider.image_slider_configuration.form_handler')]
        Handler $formHandler,
    ): Response {
        $imageSliderGrid = $imageSliderGridFactory->getGrid($filters);

        $configurationForm = $formHandler->getForm();

        return $this->render('@Modules/is_imageslider/views/templates/admin/index.html.twig', [
            'imageSliderGrid' => $this->presentGrid($imageSliderGrid),
            'configurationForm' => $configurationForm->createView(),
            'help_link' => false,
        ]);
    }

    public function create(
        Request              $request,
        #[Autowire(service: 'oksydan.is_imageslider.form.identifiable_object.builder.image_slider_form_builder')]
        FormBuilderInterface $formBuilder,
        #[Autowire(service: 'oksydan.is_imageslider.form.identifiable_object.handler.image_slider_form_handler')]
        FormHandler          $formHandler,
    ): Response {
        $form = $formBuilder->getForm();
        $form->handleRequest($request);

        try {
            $result = $formHandler->handle($form);

            if (null !== $result->getIdentifiableObjectId()) {
                $this->addFlash(
                    'success',
                    $this->trans('Successful creation.', [], 'Admin.Notifications.Success')
                );

                $this->clearTemplateCache();

                return $this->redirectToRoute('is_imageslider_controller');
            }
        } catch (\Exception $e) {
            $this->addFlash('error', $this->getErrorMessageForException($e, $this->getErrorMessages()));
        }

        return $this->render('@Modules/is_imageslider/views/templates/admin/form.html.twig', [
            'imageSliderForm' => $form->createView(),
            'title' => $this->trans('Image slider', [], 'Modules.Cartrulequantity.Admin'),
            'help_link' => false,
        ]);
    }

    public function edit(
        Request $request,
        int $slideId,
        #[Autowire(service: 'oksydan.is_imageslider.form.identifiable_object.builder.image_slider_form_builder')]
        FormBuilderInterface $formBuilder,
        #[Autowire(service: 'oksydan.is_imageslider.form.identifiable_object.handler.image_slider_form_handler')]
        FormHandler          $formHandler,
    ): Response {
        $form = $formBuilder->getFormFor($slideId);
        $form->handleRequest($request);

        try {
            $result = $formHandler->handleFor($slideId, $form);

            if (null !== $result->getIdentifiableObjectId()) {
                $this->addFlash(
                    'success',
                    $this->trans('Successful edition.', [], 'Admin.Notifications.Success')
                );

                $this->clearTemplateCache();

                return $this->redirectToRoute('is_imageslider_controller');
            }
        } catch (\Exception $e) {
            $this->addFlash('error', $this->getErrorMessageForException($e, $this->getErrorMessages()));
        }

        return $this->render('@Modules/is_imageslider/views/templates/admin/form.html.twig', [
            'imageSliderForm' => $form->createView(),
            'title' => $this->trans('Image slider edition', [], 'Modules.Cartrulequantity.Admin'),
            'help_link' => false,
        ]);
    }

    public function delete(Request $request, int $slideId): Response
    {
        $entityManager = $this->container->get(EntityManagerInterface::class);
        $imageSlide = $entityManager
            ->getRepository(ImageSlider::class)
            ->find($slideId);

        if (!empty($imageSlide)) {
            /** @var ShopContext $multistoreContext */
            $multistoreContext = $this->container->get(ShopContext::class);

            if ($multistoreContext->isAllShopContext()) {
                $imageSlide->clearShops();

                foreach ($this->languages as $language) {
                    $langId = (int) $language['id_lang'];
                    $imageSliderLang = $imageSlide->getImageSliderLangByLangId($langId);

                    if ($imageSliderLang->getImage()) {
                        $this->eraseFile($imageSliderLang->getImage());
                    }

                    if ($imageSliderLang->getImageMobile()) {
                        $this->eraseFile($imageSliderLang->getImageMobile());
                    }
                }

                $entityManager->remove($imageSlide);
            } else {
                $shopList = $entityManager
                    ->getRepository(Shop::class)
                    ->findBy(['id' => \Shop::getContextListShopID()]);

                foreach ($shopList as $shop) {
                    $imageSlide->removeShop($shop);
                    $entityManager->flush();
                }

                if (count($imageSlide->getShops()) === 0) {
                    $entityManager->remove($imageSlide);
                }
            }

            $this->clearTemplateCache();
            $entityManager->flush();
            $this->addFlash(
                'success',
                $this->trans('Successful deletion.', [], 'Admin.Notifications.Success')
            );

            return $this->redirectToRoute('is_imageslider_controller');
        }

        $this->addFlash(
            'error',
            $this->trans('Cannot find slider %d', ['%d' => $slideId], 'Modules.Cartrulequantity.Admin')
        );

        return $this->redirectToRoute('is_imageslider_controller');
    }

    /**
     * @param Request $request
     *
     * @return Response
     */
    public function saveConfiguration(
        Request $request,
        #[Autowire(service: 'oksydan.is_imageslider.image_slider_configuration.form_handler')]
        Handler $formHandler,
    ): Response {
        $redirectResponse = $this->redirectToRoute('is_imageslider_controller');

        $form = $formHandler->getForm();
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $redirectResponse;
        }

        if ($form->isValid()) {
            $data = $form->getData();
            $saveErrors = $formHandler->save($data);

            if (0 === count($saveErrors)) {
                $this->addFlash('success', $this->trans('Successful update.', [], 'Admin.Notifications.Success'));
                $this->clearTemplateCache();

                return $redirectResponse;
            }
        }

        $formErrors = [];

        foreach ($form->getErrors(true) as $error) {
            $formErrors[] = $error->getMessage();
        }

        $this->addFlashErrors($formErrors);

        return $redirectResponse;
    }

    /**
     * @param Request $request
     * @param int $slideId
     *
     * @return Response
     */
    public function toggleStatus(Request $request, int $slideId): Response
    {
        $entityManager = $this->container->get(EntityManagerInterface::class);
        $imageSlide = $entityManager
            ->getRepository(ImageSlider::class)
            ->findOneBy(['id' => $slideId]);

        if (empty($imageSlide)) {
            return $this->json([
                'status' => false,
                'message' => sprintf('Image slide %d doesn\'t exist', $slideId),
            ]);
        }

        try {
            $imageSlide->setActive(!$imageSlide->getActive());
            $entityManager->flush();
            $this->clearTemplateCache();

            $response = [
                'status' => true,
                'message' => $this->trans('The status has been successfully updated.', [], 'Admin.Notifications.Success'),
            ];
        } catch (\Exception $e) {
            $response = [
                'status' => false,
                'message' => sprintf(
                    'There was an error while updating the status of slide %d: %s',
                    $slideId,
                    $e->getMessage()
                ),
            ];
        }

        return $this->json($response);
    }

    public function updatePositionAction(
        Request $request,
        #[Autowire(service: 'oksydan.is_imageslider.grid.position_definition')]
        PositionDefinition $positionDefinition,
    ): Response {
        try {
            $positionsData = [
                'positions' => $request->request->get('positions'),
            ];

            $positionUpdateFactory = $this->container->get(PositionUpdateFactory::class);
            $positionUpdate = $positionUpdateFactory->buildPositionUpdate($positionsData, $positionDefinition);

            $updater = $this->container->get(GridPositionUpdater::class);
            $updater->update($positionUpdate);
            $this->clearTemplateCache();

            $this->addFlash('success', $this->trans('Successful update.', [], 'Admin.Notifications.Success'));
        } catch (PositionDataException|PositionUpdateException $e) {
            $errors = [$e->toArray()];
            $this->addFlashErrors($errors);
        }

        return $this->redirectToRoute('is_imageslider_controller');
    }

    private function eraseFile(string $fileName): bool
    {
        return $this->fileEraser->remove($fileName);
    }

    private function clearTemplateCache()
    {
        $this->templateCache->clearTemplateCache();
    }

    /**
     * Provides translated error messages for exceptions
     *
     * @return array
     */
    private function getErrorMessages(): array
    {
        return [
            DateRangeNotValidException::class => [
                $this->trans(
                    'The selected date range is not valid. Date to must be greater than date from.',
                    [],
                    'Modules.Isimageslider.Exception'
                ),
            ],
        ];
    }

    public static function getSubscribedServices(): array
    {
        return parent::getSubscribedServices() + [
                EntityManagerInterface::class => EntityManagerInterface::class,
                PositionUpdateFactory::class => PositionUpdateFactory::class,
                GridPositionUpdater::class => GridPositionUpdater::class,
            ];
    }
}
