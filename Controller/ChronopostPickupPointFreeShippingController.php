<?php

declare(strict_types=1);

namespace ChronopostPickupPoint\Controller;


use ChronopostPickupPoint\ChronopostPickupPoint;
use ChronopostPickupPoint\Form\ChronopostPickupPointFreeShippingForm;
use ChronopostPickupPoint\Model\ChronopostPickupPointAreaFreeshipping;
use ChronopostPickupPoint\Model\ChronopostPickupPointAreaFreeshippingQuery;
use ChronopostPickupPoint\Model\ChronopostPickupPointDeliveryModeQuery;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Thelia\Controller\Admin\BaseAdminController;
use Thelia\Core\Security\AccessManager;
use Thelia\Core\Security\Resource\AdminResources;
use Thelia\Core\Translation\Translator;
use Thelia\Model\AreaQuery;
use Symfony\Component\Routing\Attribute\Route;

/**
 */
#[Route('/admin/module/chronopost-pickup-point', name: 'chronopost-pickup-point')]
class ChronopostPickupPointFreeShippingController extends BaseAdminController
{
    /**
     * Toggle free shipping for the delivery type being edited.
     *
     * @return mixed|null|Response|static
     */
    #[Route('/freeshipping', name: '_freeshipping', methods: ['POST'])]
    public function toggleFreeShippingActivation()
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('ChronopostPickupPoint'), AccessManager::UPDATE)) {
            return $response;
        }

        $form = $this->createForm(ChronopostPickupPointFreeShippingForm::getName());
        $response = null;

        try {
            $vform = $this->validateForm($form);
            $freeshipping = $vform->get('freeshipping')->getData();
            $deliveryModeId = $vform->get('delivery_mode')->getData();

            $deliveryMode = ChronopostPickupPointDeliveryModeQuery::create()->findOneById($deliveryModeId);
            if (null === $deliveryMode) {
                throw new \InvalidArgumentException(
                    Translator::getInstance()->trans('The delivery mode is not valid', [], ChronopostPickupPoint::DOMAIN_NAME)
                );
            }

            $deliveryMode
                ->setFreeshippingActive($freeshipping)
                ->save();

            $response =new Response('');
        } catch (\Exception $e) {
            $response = new JsonResponse(["error" => $e->getMessage()],500);
        }

        return $response;
    }

    /**
     * @return mixed|Response
     * @throws \Propel\Runtime\Exception\PropelException
     */
    #[Route('/freeshipping_from', name: '_freeshipping_from', methods: ['POST'])]
    public function setFreeShippingFrom(RequestStack $requestStack)
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('ChronopostPickupPoint'), AccessManager::UPDATE)) {
            return $response;
        }

        $request = $requestStack->getCurrentRequest();
        if (null === $request){
            throw new \Exception('Request not found');
        }


        $data = $request->request;
        $deliveryMode = ChronopostPickupPointDeliveryModeQuery::create()->findOneById($data->get('delivery-mode'));
        if (null === $deliveryMode) {
            throw new NotFoundHttpException(
                Translator::getInstance()->trans('The delivery mode is not valid', [], ChronopostPickupPoint::DOMAIN_NAME)
            );
        }

        $requestPrice = $data->get("price");
        $price = is_numeric($requestPrice) && 0 <= (float) $requestPrice ? (float) $requestPrice : null;

        $deliveryMode->setFreeshippingFrom($price)
            ->save();

        return $this->generateRedirectFromRoute(
            "admin.module.configure",
            array(),
            array(
                'current_tab'=>'prices_slices_tab_' . $data->get('delivery-mode'),
                'module_code'=>"ChronopostPickupPoint",
                '_controller' => 'Thelia\\Controller\\Admin\\ModuleController::configureAction',
                'price_error_id' => null,
                'price_error' => null
            )
        );
    }

    /**
     * Set free shipping for a given area of the delivery type being edited.
     *
     * @return mixed|null|Response
     */
    #[Route('/area_freeshipping', name: '_area_freeshipping', methods: ['POST'])]
    public function setAreaFreeShipping(RequestStack $requestStack)
    {
        if (null !== $response = $this->checkAuth(array(AdminResources::MODULE), array('ChronopostPickupPoint'), AccessManager::UPDATE)) {
            return $response;
        }

        try {
            $request = $requestStack->getCurrentRequest();
            if (null === $request){
                throw new \Exception('Request not found');
            }
            $data = $request->request;

            $chronopostAreaId = (int) $data->get('area-id');
            $chronopostDeliveryId = (int) $data->get('delivery-mode');
            $requestCartAmount = $data->get("cart-amount");
            $cartAmount = is_numeric($requestCartAmount) && 0 <= (float) $requestCartAmount ? (string) $requestCartAmount : null;

            $areaQuery = AreaQuery::create()->findOneById($chronopostAreaId);
            if (null === $areaQuery) {
                return null;
            }

            $deliveryModeQuery = ChronopostPickupPointDeliveryModeQuery::create()->findOneById($chronopostDeliveryId);
            if (null === $deliveryModeQuery) {
                return null;
            }

            $chronopostFreeShipping = new ChronopostPickupPointAreaFreeshipping();
            $chronopostFreeShippingQuery = ChronopostPickupPointAreaFreeshippingQuery::create()
                ->filterByAreaId($chronopostAreaId)
                ->filterByDeliveryModeId($chronopostDeliveryId)
                ->findOne();

            if (null === $chronopostFreeShippingQuery) {
                $chronopostFreeShipping
                    ->setAreaId($chronopostAreaId)
                    ->setDeliveryModeId($chronopostDeliveryId)
                    ->setCartAmount($cartAmount)
                    ->save();
            }

            $cartAmountQuery = ChronopostPickupPointAreaFreeshippingQuery::create()
                ->filterByAreaId($chronopostAreaId)
                ->filterByDeliveryModeId($chronopostDeliveryId)
                ->findOneOrCreate()
                ->setCartAmount($cartAmount)
                ->save();
        } catch (\Exception $e) {

        }

        return $this->generateRedirectFromRoute(
            "admin.module.configure",
            array(),
            array(
                'current_tab' => 'prices_slices_tab_' . $data->get('delivery-mode'),
                'module_code' => "ChronopostPickupPoint",
                '_controller' => 'Thelia\\Controller\\Admin\\ModuleController::configureAction',
                'price_error_id' => null,
                'price_error' => null
            )
        );
    }

}
