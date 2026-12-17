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

use Thelia\Core\Event\Delivery\PickupLocationEvent;

/**
 * What a relay point search needs from Thelia besides the event: session, cart, module, journal.
 */
interface PickupSearchEnvironment
{
    /** ISO alpha-2 code of the country given by the caller of the API, if any. */
    public function eventCountryCode(PickupLocationEvent $event): ?string;

    /** ISO alpha-2 code of the delivery address chosen for the order in session, if any. */
    public function deliveryAddressCountryCode(): ?string;

    /** ISO alpha-2 code of the default address of the logged-in customer, if any. */
    public function defaultAddressCountryCode(): ?string;

    /** Weight of the session cart, in kilograms (Thelia unit). */
    public function cartWeightInKilograms(): float;

    public function moduleId(): int;

    public function logError(string $message): void;
}
