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

use MondialRelay\ApiClient;
use MondialRelay\MondialRelay;

require_once __DIR__.'/../vendor/autoload.php';

/**
 * The real web service, configured from the module settings unless given explicitly.
 */
final class SoapRelayPointFinder implements RelayPointFinder
{
    public function __construct(
        private readonly ?string $webServiceUrl = null,
        private readonly ?string $codeEnseigne = null,
        private readonly ?string $privateKey = null,
    ) {
    }

    public function find(array $request): array
    {
        $apiClient = new ApiClient(
            $this->soapClient($this->webServiceUrl ?? MondialRelay::getConfigValue(MondialRelay::WEBSERVICE_URL)),
            $this->codeEnseigne ?? MondialRelay::getConfigValue(MondialRelay::CODE_ENSEIGNE),
            $this->privateKey ?? MondialRelay::getConfigValue(MondialRelay::PRIVATE_KEY)
        );

        return $apiClient->findDeliveryPoints($request);
    }

    /**
     * A WSDL that cannot be loaded raises a SoapFault carrying the libxml message: the PHP warning libxml emits
     * first would only repeat it.
     */
    private function soapClient(string $wsdl): \SoapClient
    {
        $previous = libxml_use_internal_errors(true);

        try {
            return new \SoapClient($wsdl);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
