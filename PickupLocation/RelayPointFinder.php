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

use MondialRelay\Point\Point;

/**
 * Searches relay points with the Mondial Relay web service (WSI4_PointRelais_Recherche).
 */
interface RelayPointFinder
{
    /**
     * @param array<string, mixed> $request parameters of WSI4_PointRelais_Recherche, without Enseigne and Security
     *
     * @return list<Point>
     *
     * @throws \Throwable when the service cannot be reached or answers an error
     */
    public function find(array $request): array;
}
