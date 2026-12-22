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

namespace MondialRelay\Hook;

use MondialRelay\PickupLocation\OrderOpeningHours;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Thelia\Core\Event\Hook\HookRenderEvent;
use Thelia\Core\Hook\BaseHook;
use Thelia\Core\Template\Parser\ParserResolver;

/**
 * PDF hooks. They are called for every order, whatever its delivery module.
 *
 * The delivery address hooks are left alone: DeliveryListener writes the relay point on the delivery
 * address of the order, which the documents print by themselves.
 */
class PdfHookManager extends BaseHook
{
    public function __construct(
        private readonly OrderOpeningHours $openingHours,
        ?EventDispatcherInterface $dispatcher = null,
        ?ParserResolver $parserResolver = null,
    ) {
        parent::__construct($dispatcher, $parserResolver);
    }

    public static function getSubscribedHooks(): array
    {
        return [
            'delivery.after-delivery-module' => [['type' => 'pdf', 'method' => 'onAfterDeliveryModule']],
            'invoice.after-delivery-module' => [['type' => 'pdf', 'method' => 'onAfterDeliveryModule']],
        ];
    }

    public function onAfterDeliveryModule(HookRenderEvent $event): void
    {
        $orderId = (int) $event->getArgument('order');
        $openings = $this->openingHours->forOrder($orderId);

        if ([] !== $openings) {
            $event->add($this->render('mondialrelay/opening-hours.html.twig', [
                'openings' => $openings,
                'order_id' => $orderId,
                'module_id' => $event->getArgument('module_id') ?? $event->getArgument('module'),
            ]));
        }
    }
}
