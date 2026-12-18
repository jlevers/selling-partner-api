<?php

namespace SellingPartnerApi\Vendor\ShipmentsV1;

use Saloon\Http\Response;
use SellingPartnerApi\BaseResource;
use SellingPartnerApi\Vendor\ShipmentsV1\Dto\SubmitShipmentConfirmationsRequest;
use SellingPartnerApi\Vendor\ShipmentsV1\Dto\SubmitShipments as SubmitShipments1;
use SellingPartnerApi\Vendor\ShipmentsV1\Requests\GetShipmentDetails;
use SellingPartnerApi\Vendor\ShipmentsV1\Requests\GetShipmentLabels;
use SellingPartnerApi\Vendor\ShipmentsV1\Requests\SubmitShipmentConfirmations;
use SellingPartnerApi\Vendor\ShipmentsV1\Requests\SubmitShipments;

class Api extends BaseResource
{
    /**
     * @param  SubmitShipmentConfirmationsRequest  $submitShipmentConfirmationsRequest  The request schema for the `SubmitShipmentConfirmations` operation.
     */
    public function submitShipmentConfirmations(
        SubmitShipmentConfirmationsRequest $submitShipmentConfirmationsRequest,
    ): Response {
        $request = new SubmitShipmentConfirmations($submitShipmentConfirmationsRequest);

        return $this->connector->send($request);
    }

    /**
     * @param  ?int  $limit  The limit to the number of records returned. The default value is 50 records.
     * @param  ?string  $sortOrder  Sort in ascending or descending order by purchase order creation date.
     * @param  ?string  $nextToken  Used for pagination when there are more shipments than the specified result size limit.
     * @param  ?\DateTimeInterface  $createdAfter  Filters results to shipments that became available after the specified date-time. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $createdBefore  Filters results to shipments that became available before the specified date-time. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shipmentConfirmedBefore  Filters results to shipments with a confirmation date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shipmentConfirmedAfter  Filters results to shipments with a confirmation date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $packageLabelCreatedBefore  Filters results to shipments with a buyer-created package label date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $packageLabelCreatedAfter  Filters results to shipments with a buyer-created package label date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shippedBefore  Filters results to shipments shipped before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shippedAfter  Filters results to shipments shipped after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $estimatedDeliveryBefore  Filters results to shipments with an estimated delivery date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $estimatedDeliveryAfter  Filters results to shipments with an estimated delivery date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shipmentDeliveryBefore  Filters results to shipments with a shipment delivery date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $shipmentDeliveryAfter  Filters results to shipments with a shipment delivery date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $requestedPickUpBefore  Filters results to shipments with a requested pickup date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $requestedPickUpAfter  Filters results to shipments with a requested pickup date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $scheduledPickUpBefore  Filters results to shipments with a scheduled pickup date before the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?\DateTimeInterface  $scheduledPickUpAfter  Filters results to shipments with a scheduled pickup date after the specified value. Must be in <a href='https://developer-docs.amazon.com/sp-api/docs/iso-8601'>ISO 8601</a> format.
     * @param  ?string  $currentShipmentStatus  Filters results to shipments with the specified shipment status.
     * @param  ?string  $vendorShipmentIdentifier  Filters results to shipments with the specified vendor shipment identifier.
     * @param  ?string  $buyerReferenceNumber  Filters results to shipments with the specified buyer reference identifier.
     * @param  ?string  $buyerWarehouseCode  Filters results to shipments with the specified buyer warehouse code. This value should be same as 'shipToParty.partyId' in the shipment.
     * @param  ?string  $sellerWarehouseCode  Filters results to shipments with the specified vendor warehouse code. This value should be same as 'sellingParty.partyId' in the shipment.
     */
    public function getShipmentDetails(
        ?int $limit = null,
        ?string $sortOrder = null,
        ?string $nextToken = null,
        ?\DateTimeInterface $createdAfter = null,
        ?\DateTimeInterface $createdBefore = null,
        ?\DateTimeInterface $shipmentConfirmedBefore = null,
        ?\DateTimeInterface $shipmentConfirmedAfter = null,
        ?\DateTimeInterface $packageLabelCreatedBefore = null,
        ?\DateTimeInterface $packageLabelCreatedAfter = null,
        ?\DateTimeInterface $shippedBefore = null,
        ?\DateTimeInterface $shippedAfter = null,
        ?\DateTimeInterface $estimatedDeliveryBefore = null,
        ?\DateTimeInterface $estimatedDeliveryAfter = null,
        ?\DateTimeInterface $shipmentDeliveryBefore = null,
        ?\DateTimeInterface $shipmentDeliveryAfter = null,
        ?\DateTimeInterface $requestedPickUpBefore = null,
        ?\DateTimeInterface $requestedPickUpAfter = null,
        ?\DateTimeInterface $scheduledPickUpBefore = null,
        ?\DateTimeInterface $scheduledPickUpAfter = null,
        ?string $currentShipmentStatus = null,
        ?string $vendorShipmentIdentifier = null,
        ?string $buyerReferenceNumber = null,
        ?string $buyerWarehouseCode = null,
        ?string $sellerWarehouseCode = null,
    ): Response {
        $request = new GetShipmentDetails($limit, $sortOrder, $nextToken, $createdAfter, $createdBefore, $shipmentConfirmedBefore, $shipmentConfirmedAfter, $packageLabelCreatedBefore, $packageLabelCreatedAfter, $shippedBefore, $shippedAfter, $estimatedDeliveryBefore, $estimatedDeliveryAfter, $shipmentDeliveryBefore, $shipmentDeliveryAfter, $requestedPickUpBefore, $requestedPickUpAfter, $scheduledPickUpBefore, $scheduledPickUpAfter, $currentShipmentStatus, $vendorShipmentIdentifier, $buyerReferenceNumber, $buyerWarehouseCode, $sellerWarehouseCode);

        return $this->connector->send($request);
    }

    /**
     * @param  SubmitShipments  $submitShipments  The request schema for the `SubmitShipments` operation.
     */
    public function submitShipments(SubmitShipments1 $submitShipments): Response
    {
        $request = new SubmitShipments($submitShipments);

        return $this->connector->send($request);
    }

    /**
     * @param  ?int  $limit  The limit to the number of records returned. Default value is 50 records.
     * @param  ?string  $sortOrder  Sort the list by shipment label creation date in ascending or descending order.
     * @param  ?string  $nextToken  A token that you use to retrieve the next page of results. The response includes `nextToken` when the number of results exceeds the specified `pageSize` value. To get the next page of results, call the operation with this token and include the same arguments as the call that produced the token. To get a complete list, call this operation until `nextToken` is null. Note that this operation can return empty pages.
     * @param  ?\DateTimeInterface  $labelCreatedAfter  Filters results to shipment labels created after the specified value. This field must be in [ISO 8601](https://developer-docs.amazon.com/sp-api/docs/iso-8601) date-time format.
     * @param  ?\DateTimeInterface  $labelCreatedBefore  Filters results to shipment labels created before the specified value. This field must be in [ISO 8601](https://developer-docs.amazon.com/sp-api/docs/iso-8601) date-time format.
     * @param  ?string  $buyerReferenceNumber  Filters results to shipment labels with the specified buyer reference number.
     * @param  ?string  $vendorShipmentIdentifier  Filters results to shipment labels with the specified vendor shipment identifier.
     * @param  ?string  $sellerWarehouseCode  Filters results to shipment labels with the specified vendor warehouse code. This value must be same as the `sellingParty.partyId` in the shipment.
     */
    public function getShipmentLabels(
        ?int $limit = null,
        ?string $sortOrder = null,
        ?string $nextToken = null,
        ?\DateTimeInterface $labelCreatedAfter = null,
        ?\DateTimeInterface $labelCreatedBefore = null,
        ?string $buyerReferenceNumber = null,
        ?string $vendorShipmentIdentifier = null,
        ?string $sellerWarehouseCode = null,
    ): Response {
        $request = new GetShipmentLabels($limit, $sortOrder, $nextToken, $labelCreatedAfter, $labelCreatedBefore, $buyerReferenceNumber, $vendorShipmentIdentifier, $sellerWarehouseCode);

        return $this->connector->send($request);
    }
}
