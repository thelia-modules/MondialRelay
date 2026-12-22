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
 * Email hooks. They are called for every order, whatever its delivery module.
 *
 * The delivery address hooks are left alone: DeliveryListener writes the relay point on the delivery
 * address of the order, which the emails print by themselves.
 */
class EmailHookManager extends BaseHook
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
            'email-html.order-confirmation.after-products' => [['type' => 'email', 'method' => 'onAfterProductsHtml']],
            'email-txt.order-confirmation.after-products' => [['type' => 'email', 'method' => 'onAfterProductsText']],
            'email-html.order-notification.after-products' => [['type' => 'email', 'method' => 'onAfterProductsHtml']],
            'email-txt.order-notification.after-products' => [['type' => 'email', 'method' => 'onAfterProductsText']],
        ];
    }

    public function onAfterProductsText(HookRenderEvent $event): void
    {
        $this->renderOpeningHours($event, 'mondialrelay/opening-hours-text.html.twig');
    }

    public function onAfterProductsHtml(HookRenderEvent $event): void
    {
        $this->renderOpeningHours($event, 'mondialrelay/opening-hours-html.html.twig');
    }

    private function renderOpeningHours(HookRenderEvent $event, string $template): void
    {
        $orderId = (int) $event->getArgument('order');
        $openings = $this->openingHours->forOrder($orderId);

        if ([] !== $openings) {
            $event->add($this->render($template, [
                'openings' => $openings,
                'order_id' => $orderId,
                'module_id' => $event->getArgument('module_id') ?? $event->getArgument('module'),
            ]));
        }
    }
}
