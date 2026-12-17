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

namespace MondialRelay\EventListeners;

use MondialRelay\BussinessHours\BussinessHours;
use MondialRelay\MondialRelay;
use MondialRelay\PickupLocation\PickupSearchEnvironment;
use MondialRelay\PickupLocation\RelayPointFinder;
use MondialRelay\Point\Point;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Thelia\Api\Resource\DeliveryPickupLocation;
use Thelia\Api\Resource\PickupLocationAddress;
use Thelia\Core\Event\Delivery\PickupLocationEvent;
use Thelia\Core\Event\TheliaEvents;

require_once __DIR__.'/../vendor/autoload.php';

/**
 * Feeds the native Thelia 3 pickup-location API (consumed by the Flexy PickupPointSearch
 * component) with Mondial Relay relay points fetched from the SOAP web service.
 * Replaces the legacy FindRelayEvent / MapManagement controller for the Flexy front.
 */
class PickupLocationListener implements EventSubscriberInterface
{
    /** @var array<int, string> ISO day index (0 = monday) to Mondial Relay business-hours key. */
    private const DAY_KEYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    /** RayonRecherche accepts at most 4 digits (Solution-Web-Service-V5.4.pdf, WSI4_PointRelais_Recherche). */
    private const MAX_RADIUS_KM = 9999;

    public function __construct(
        private readonly PickupSearchEnvironment $searchEnvironment,
        private readonly RelayPointFinder $finder,
    ) {
    }

    public function getPickupLocations(PickupLocationEvent $event): void
    {
        $moduleIds = $event->getModuleIds();
        if (!empty($moduleIds) && !\in_array($this->searchEnvironment->moduleId(), $moduleIds, true)) {
            return;
        }

        try {
            $request = $this->buildRequest($event);
            if (null === $request) {
                // Mondial Relay requires a country: never guess one (a call of the API without a customer).
                $this->searchEnvironment->logError(\sprintf(
                    'Mondial Relay: no country to search relay points in %s %s (no country given, no customer address).',
                    (string) $event->getZipCode(),
                    (string) $event->getCity()
                ));

                return;
            }

            $points = $this->finder->find($request);
        } catch (\Throwable $exception) {
            // Logged, never thrown: the other delivery modules answer the same API call.
            $this->searchEnvironment->logError(\sprintf(
                'Mondial Relay: relay point search failed for %s %s: %s %s',
                (string) $event->getZipCode(),
                (string) $event->getCity(),
                $exception::class,
                $exception->getMessage()
            ));

            return;
        }

        /** @var Point $point */
        foreach ($points as $point) {
            $addresses = $point->address();

            $address = new PickupLocationAddress();
            $address
                ->setId((string) $point->id())
                ->setTitle((string) ($addresses[0] ?? ''))
                ->setAddress1((string) ($addresses[2] ?? $addresses[0] ?? ''))
                ->setAddress2((string) ($addresses[3] ?? ''))
                ->setAddress3('')
                ->setZipCode((string) $point->cp())
                ->setCity((string) $point->city())
                ->setCountryCode((string) $point->country());

            $location = new DeliveryPickupLocation();
            $location
                ->setId((string) $point->id())
                ->setLatitude((float) $point->latitude())
                ->setLongitude((float) $point->longitude())
                ->setTitle((string) ($addresses[0] ?? $point->id()))
                ->setModuleId($this->searchEnvironment->moduleId())
                ->setModuleOptionCode(MondialRelay::getModuleCode())
                ->setAddress($address);

            $this->appendOpeningHours($location, $point);

            $event->appendLocation($location);
        }
    }

    /**
     * The WSI4_PointRelais_Recherche parameters, in the order of the security hash, or null without a country.
     *
     * @return array<string, int|string>|null
     */
    private function buildRequest(PickupLocationEvent $event): ?array
    {
        $countryCode = $this->searchEnvironment->eventCountryCode($event)
            ?? $this->searchEnvironment->deliveryAddressCountryCode()
            ?? $this->searchEnvironment->defaultAddressCountryCode();
        if (null === $countryCode || '' === $countryCode) {
            return null;
        }

        $request = [
            'NumPointRelais' => '',
            'Pays' => strtoupper($countryCode),
            'Ville' => (string) $event->getCity(),
            'CP' => (string) $event->getZipCode(),
        ];

        // The session cart is the reference (kilograms in Thelia, grams for Mondial Relay). Unknown, the weight
        // is left out: it is optional for the service.
        $weightInGrams = (int) round($this->searchEnvironment->cartWeightInKilograms() * 1000);
        if ($weightInGrams > 0) {
            $request['Poids'] = $weightInGrams;
        }

        // Thelia gives metres (20000 by default), Mondial Relay wants kilometres on at most 4 digits, and reads 0
        // as "no filter". Without radius, the service applies its own default (50 km).
        $radius = $event->getRadius();
        if (null !== $radius) {
            $request['RayonRecherche'] = min(self::MAX_RADIUS_KM, max(1, (int) ceil($radius / 1000)));
        }

        return $request;
    }

    private function appendOpeningHours(DeliveryPickupLocation $location, Point $point): void
    {
        foreach ($point->business_hours() as $businessHours) {
            if (!$businessHours instanceof BussinessHours) {
                continue;
            }

            $day = array_search($businessHours->day(), self::DAY_KEYS, true);
            if (false === $day) {
                continue;
            }

            $slots = [];
            if (!empty($businessHours->openingTime1()) && '0000' !== $businessHours->openingTime1()) {
                $slots[] = $this->formatHour($businessHours->openingTime1()).'-'.$this->formatHour($businessHours->closingTime1());
            }
            if (!empty($businessHours->openingTime2()) && '0000' !== $businessHours->openingTime2()) {
                $slots[] = $this->formatHour($businessHours->openingTime2()).'-'.$this->formatHour($businessHours->closingTime2());
            }

            $location->setOpeningHours($day, implode(', ', $slots));
        }
    }

    private function formatHour(string $value): string
    {
        return substr($value, 0, 2).':'.substr($value, 2);
    }

    public static function getSubscribedEvents(): array
    {
        $listenedEvents = [];

        if (class_exists(PickupLocationEvent::class)) {
            $listenedEvents[TheliaEvents::MODULE_DELIVERY_GET_PICKUP_LOCATIONS] = ['getPickupLocations', 128];
        }

        return $listenedEvents;
    }
}
