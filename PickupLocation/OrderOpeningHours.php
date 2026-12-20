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

use MondialRelay\Model\MondialRelayPickupAddressQuery;
use Thelia\Model\OrderQuery;

/**
 * The opening hours of the relay point an order is delivered to.
 */
class OrderOpeningHours
{
    /**
     * @return list<array<string, string>> empty for an order without a stored relay point, whatever its delivery module
     */
    public function forOrder(int $orderId): array
    {
        if (null === $order = OrderQuery::create()->findPk($orderId)) {
            return [];
        }

        $relay = MondialRelayPickupAddressQuery::create()->findOneByOrderAddressId($order->getDeliveryOrderAddressId());
        $relayData = json_decode((string) $relay?->getJsonRelayData(), true);
        $openings = \is_array($relayData) ? ($relayData['openings'] ?? []) : [];

        return \is_array($openings) ? array_values($openings) : [];
    }
}
