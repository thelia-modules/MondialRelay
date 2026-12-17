<?php
/*************************************************************************************/
/*      Copyright (c) Franck Allimant, CQFDev                                        */
/*      email : thelia@cqfdev.fr                                                     */
/*      web : http://www.cqfdev.fr                                                   */
/*                                                                                   */
/*      For the full copyright and license information, please view the LICENSE      */
/*      file that was distributed with this source code.                             */
/*************************************************************************************/

declare(strict_types=1);

namespace MondialRelay\PickupLocation;

use MondialRelay\MondialRelay;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Thelia\Core\Event\Delivery\PickupLocationEvent;
use Thelia\Core\HttpFoundation\Session\Session;
use Thelia\Log\Tlog;
use Thelia\Model\Cart;
use Thelia\Model\Customer;

/**
 * The search environment of a front-office request: session of the customer, Thelia journal.
 */
final class SessionPickupSearchEnvironment implements PickupSearchEnvironment
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
    }

    public function eventCountryCode(PickupLocationEvent $event): ?string
    {
        return $event->getCountry()?->getIsoalpha2();
    }

    /**
     * Thelia 3.4 keeps the chosen delivery address on the cart (cart_address), not on the order in session:
     * Order::getChoosenDeliveryAddress() reads the cart of the order, which the session order does not have.
     */
    public function deliveryAddressCountryCode(): ?string
    {
        return $this->cart()?->getCartAddressRelatedByAddressDeliveryId()?->getCountry()?->getIsoalpha2();
    }

    public function defaultAddressCountryCode(): ?string
    {
        $customer = $this->session()?->getCustomerUser();
        if (!$customer instanceof Customer) {
            return null;
        }

        return $customer->getDefaultAddress()?->getCountry()?->getIsoalpha2();
    }

    public function cartWeightInKilograms(): float
    {
        return (float) ($this->cart()?->getWeight() ?? 0);
    }

    public function moduleId(): int
    {
        return (int) MondialRelay::getModuleId();
    }

    public function logError(string $message): void
    {
        Tlog::getInstance()->error($message);
    }

    private function cart(): ?Cart
    {
        return $this->session()?->getSessionCart($this->dispatcher);
    }

    private function session(): ?Session
    {
        $session = $this->requestStack->getCurrentRequest()?->getSession();

        return $session instanceof Session ? $session : null;
    }
}
