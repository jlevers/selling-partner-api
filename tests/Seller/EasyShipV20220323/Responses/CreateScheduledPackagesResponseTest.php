<?php

declare(strict_types=1);

namespace SellingPartnerApi\Tests\Seller\EasyShipV20220323\Responses;

use PHPUnit\Framework\TestCase;
use SellingPartnerApi\Seller\EasyShipV20220323\Responses\CreateScheduledPackagesResponse;

class CreateScheduledPackagesResponseTest extends TestCase
{
    public function test_deserialize_rejected_order_with_complete_error(): void
    {
        $error = $this->deserializeRejectionError([
            'code' => 'InvalidOrderState',
            'message' => 'The order cannot be scheduled.',
            'details' => 'Some details',
        ]);

        $this->assertSame('InvalidOrderState', $error->code);
        $this->assertSame('The order cannot be scheduled.', $error->message);
        $this->assertSame('Some details', $error->details);
    }

    public function test_deserialize_rejected_order_with_error_without_code(): void
    {
        $error = $this->deserializeRejectionError(['message' => 'The order cannot be scheduled.']);

        $this->assertNull($error->code);
        $this->assertSame('The order cannot be scheduled.', $error->message);
        $this->assertNull($error->details);
    }

    public function test_deserialize_rejected_order_with_empty_error(): void
    {
        $error = $this->deserializeRejectionError([]);

        $this->assertNotNull($error);
        $this->assertNull($error->code);
        $this->assertNull($error->message);
        $this->assertNull($error->details);
    }

    private function deserializeRejectionError(array $error): mixed
    {
        $response = CreateScheduledPackagesResponse::deserialize([
            'rejectedOrders' => [
                ['amazonOrderId' => '000-0000000-0000000', 'error' => $error],
            ],
        ]);

        $this->assertCount(1, $response->rejectedOrders);
        $this->assertSame('000-0000000-0000000', $response->rejectedOrders[0]->amazonOrderId);

        return $response->rejectedOrders[0]->error;
    }
}
